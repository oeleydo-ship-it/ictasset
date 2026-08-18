@extends('layouts.app')
@section('title', 'Accessory Issue History')
@section('content')

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">Issue History — {{ $accessory->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.index') }}">Accessories</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.show', $accessory) }}">{{ $accessory->name }}</a></li>
                    <li class="breadcrumb-item active">Issue History</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('accessories.show', $accessory) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Issued To</th>
                            <th>Qty</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Issued By</th>
                            <th>Return By</th>
                            <th>Returned By</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($issues as $issue)
                            @php
                                $issuedTo = match($issue->issued_to_type) {
                                    'employee'   => \App\Models\Employee::find($issue->issued_to_id)?->name ?? 'Unknown',
                                    'department' => \App\Models\Department::find($issue->issued_to_id)?->name ?? 'Unknown',
                                    'location'   => \App\Models\Location::find($issue->issued_to_id)?->full_location ?? 'Unknown',
                                    default      => '-',
                                };
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $issue->issued_at->format('M d, Y H:i') }}</td>
                                <td>
                                    <small class="text-muted text-uppercase d-block" style="font-size:10px;">{{ $issue->issued_to_type }}</small>
                                    <span>{{ $issuedTo }}</span>
                                    @if($issue->tracking_type === 'serialized' && $issue->accessoryUnit)
                                        <div><small class="text-muted">Serial:</small> <span class="font-monospace small">{{ $issue->accessoryUnit->serial_number ?? $issue->accessoryUnit->asset_tag ?? 'Unit #' . $issue->accessory_unit_id }}</span></div>
                                    @endif
                                </td>
                                <td>
                                    @if($issue->issue_type === 'returnable' && ($issue->returned_quantity ?? 0) > 0)
                                        <div><strong>{{ $issue->remaining_quantity }}</strong> remaining</div>
                                        <small class="text-muted">of {{ $issue->quantity }} issued · {{ $issue->returned_quantity }} returned</small>
                                    @else
                                        <span class="fw-semibold">{{ $issue->quantity }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($issue->issue_type === 'returnable')
                                        <span class="badge bg-primary">Returnable</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Consumed</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $issue->status_color }}">{{ ucwords(str_replace('_', ' ', $issue->status)) }}</span>
                                </td>
                                <td>{{ $issue->issuedByUser?->name ?? '-' }}</td>
                                <td class="text-nowrap">{{ $issue->expected_return_date?->format('M d, Y') ?? '-' }}</td>
                                <td>{{ $issue->returnedByUser?->name ?? '-' }}</td>
                                <td><small class="text-muted">{{ $issue->remarks ?? '-' }}</small></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>No issue history recorded.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($issues->hasPages())
                <div class="p-3 border-top">{{ $issues->links() }}</div>
            @endif
        </div>
    </div>

@endsection
