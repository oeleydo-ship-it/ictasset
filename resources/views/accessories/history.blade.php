@extends('layouts.app')
@section('title', 'Accessory History')
@section('content')

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">Stock Movement History — {{ $accessory->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.index') }}">Accessories</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.show', $accessory) }}">{{ $accessory->name }}</a></li>
                    <li class="breadcrumb-item active">History</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('accessories.show', $accessory) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            @php
                $runningTotal = (int) $accessory->available_quantity;
                $movementEffects = [
                    'stock_in' => 1,
                    'return' => 1,
                    'adjustment' => 1,
                    'issue' => -1,
                    'stock_out' => -1,
                    'damage' => -1,
                    'lost' => -1,
                ];
            @endphp
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Movement Type</th>
                            <th>Qty</th>
                            <th>Available Stock</th>
                            <th>Unit</th>
                            <th>Assigned To</th>
                            <th>From Location</th>
                            <th>To Location</th>
                            <th>Performed By</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($movements as $mv)
                            <tr>
                                <td class="text-nowrap">{{ $mv->created_at->format('M d, Y H:i') }}</td>
                                <td>
                                    <span class="badge bg-{{ $mv->movement_color }}">
                                        {{ ucwords(str_replace('_', ' ', $mv->movement_type)) }}
                                    </span>
                                </td>
                                <td class="fw-semibold">{{ $mv->quantity }}</td>
                                <td class="fw-semibold text-nowrap">
                                    @php
                                        $rowTotal = $runningTotal;
                                        $effect = $movementEffects[$mv->movement_type] ?? 0;
                                        $runningTotal -= ($effect * (int) $mv->quantity);
                                    @endphp
                                    {{ $rowTotal }}
                                </td>
                                <td>
                                    @if($mv->accessoryUnit)
                                        <small class="font-monospace">{{ $mv->accessoryUnit->serial_number ?? $mv->accessoryUnit->asset_tag ?? 'Unit #'.$mv->accessory_unit_id }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <small class="text-muted">{{ $mv->assigned_to_label ?? '-' }}</small>
                                </td>
                                <td>{{ $mv->fromLocation?->name ?? '-' }}</td>
                                <td>{{ $mv->toLocation?->name ?? '-' }}</td>
                                <td>{{ $mv->performedBy?->name ?? '-' }}</td>
                                <td><small class="text-muted">{{ $mv->notes ?? '-' }}</small></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>No movement history recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($movements->hasPages())
                <div class="p-3 border-top">{{ $movements->links() }}</div>
            @endif
        </div>
    </div>

@endsection
