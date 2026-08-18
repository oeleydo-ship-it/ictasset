@extends('layouts.app')
@section('title', 'Assignment History')
@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">Assignment History — {{ $asset->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.index') }}">Assets</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.show', $asset) }}">{{ $asset->name }}</a></li>
                    <li class="breadcrumb-item active">Assignments</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('assets.show', $asset) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    <div class="table-container">
        <div class="table-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Assignments ({{ $assignments->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Assigned To</th>
                        <th>Type</th>
                        <th>Assigned By</th>
                        <th>Assigned</th>
                        <th>Expected Return</th>
                        <th>Returned</th>
                        <th>Condition</th>
                        <th>Notes</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>
                                <span class="small text-dark">{!! $assignment->assigned_to_label !!}</span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $assignment->type_badge }}">{{ ucfirst($assignment->assignment_type) }}</span>
                            </td>
                            <td><small>{{ $assignment->assignedByUser?->name ?? '-' }}</small></td>
                            <td class="text-nowrap">{{ $assignment->assigned_date?->format('M d, Y') ?? '-' }}</td>
                            <td class="text-nowrap">
                                @if($assignment->expected_return_date)
                                    <span class="{{ $assignment->is_overdue ? 'text-danger fw-bold' : '' }}">{{ $assignment->expected_return_date->format('M d, Y') }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $assignment->returned_date?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                @if($assignment->condition_on_return)
                                    <small>{{ ucfirst($assignment->condition_on_return) }}</small>
                                @elseif($assignment->condition_on_issue)
                                    <small>{{ ucfirst($assignment->condition_on_issue) }}</small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if($assignment->notes)
                                    <div><small>{{ $assignment->notes }}</small></div>
                                @endif
                                @if($assignment->return_notes)
                                    <div><small class="text-success"><i class="bi bi-reply me-1"></i>{{ $assignment->return_notes }}</small></div>
                                @endif
                                @if(!$assignment->notes && !$assignment->return_notes)
                                    <small>-</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $assignment->status_badge }}">{{ $assignment->status_label }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>No assignments found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assignments->hasPages())
            <div class="p-3 border-top">{{ $assignments->links() }}</div>
        @endif
    </div>
@endsection
