@extends('layouts.app')
@section('title', 'Assignment Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Assignment Report</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports</a></li>
                    <li class="breadcrumb-item active">Assignments</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'assignments'])</div>
    </div>
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Code</th>
                        <th>Employee</th>
                        <th>Assigned By</th>
                        <th>Assigned Date</th>
                        <th>Returned</th>
                        <th>Notes</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assignments as $a)
                        <tr>
                            <td>{{ $a->asset->name }}</td>
                            <td><code>{{ $a->asset->asset_code }}</code></td>
                            <td>{{ $a->employee->name }}</td>
                            <td>{{ $a->assignedByUser->name }}</td>
                            <td>{{ $a->assigned_date->format('M d, Y') }}</td>
                            <td>{{ $a->returned_date?->format('M d, Y') ?? '-' }}</td>
                            <td>
                                @if($a->notes)<span title="{{ $a->notes }}">{{ Str::limit($a->notes, 30) }}</span>@else - @endif
                                @if($a->return_notes)<br><small class="text-success"><i class="bi bi-reply me-1"></i>{{ Str::limit($a->return_notes, 30) }}</small>@endif
                            </td>
                            <td><span class="badge bg-{{ $a->status_badge }}">{{ ucfirst($a->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2">Total: {{ $assignments->count() }} | Generated: {{ now()->format('M d, Y H:i') }}</p>
@endsection