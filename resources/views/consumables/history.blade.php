@extends('layouts.app')
@section('title', 'Consumable History')
@section('content')

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">Transaction History — {{ $consumable->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('consumables.index') }}">Consumables</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('consumables.show', $consumable) }}">{{ $consumable->name }}</a></li>
                    <li class="breadcrumb-item active">History</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('consumables.show', $consumable) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            @php
                $runningTotal = (int) $consumable->available_quantity;
            @endphp
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Available Stock</th>
                            <th>Issued To</th>
                            <th>Notes</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $tx)
                            <tr>
                                <td class="text-nowrap">{{ $tx->created_at->format('M d, Y H:i') }}</td>
                                <td>
                                    @if($tx->type === 'in')
                                        <span class="badge bg-success"><i class="bi bi-arrow-down-left me-1"></i>Stock In</span>
                                    @elseif($tx->type === 'adjustment')
                                        <span class="badge bg-dark"><i class="bi bi-sliders me-1"></i>Adjustment</span>
                                    @else
                                        <span class="badge bg-warning"><i class="bi bi-arrow-up-right me-1"></i>Stock Out</span>
                                    @endif
                                </td>
                                <td class="fw-bold">
                                    @if($tx->type === 'adjustment')
                                        {{ ($tx->quantity >= 0 ? '+' : '').(int) $tx->quantity }}
                                    @else
                                        {{ abs((int) $tx->quantity) }}
                                    @endif
                                </td>
                                <td class="fw-bold text-nowrap">
                                    @php
                                        $rowTotal = $runningTotal;
                                        if ($tx->type === 'adjustment') {
                                            $runningTotal -= (int) $tx->quantity;
                                        } elseif ($tx->type === 'in') {
                                            $runningTotal -= (int) $tx->quantity;
                                        } else {
                                            $runningTotal += (int) $tx->quantity;
                                        }
                                    @endphp
                                    {{ $rowTotal }}
                                </td>
                                <td>
                                    @if($tx->employee_id)
                                        <i class="bi bi-person me-1"></i>{{ $tx->employee?->name ?? 'Deleted Employee' }}
                                    @elseif($tx->department_id)
                                        <i class="bi bi-building me-1"></i>{{ $tx->department?->name ?? 'Deleted Department' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $tx->notes ?? '-' }}</small></td>
                                <td>{{ $tx->createdByUser?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>No transactions found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($transactions->hasPages())
                <div class="p-3 border-top">{{ $transactions->links() }}</div>
            @endif
        </div>
    </div>

@endsection
