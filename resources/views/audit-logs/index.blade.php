@extends('layouts.app')
@section('title', 'Audit Logs')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Audit Logs</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Audit Logs</li>
            </ol>
        </nav>
    </div>
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-clipboard-data me-2"></i>Activity Logs ({{ $logs->total() }})</h5>
            <form class="search-box" method="GET"><i class="bi bi-search"></i><input type="text" name="search"
                    class="form-control" placeholder="Search..." value="{{ request('search') }}"></form>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Model</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('M d, Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                            <td><span class="badge bg-info">{{ $log->action }}</span></td>
                            <td><small class="text-muted">{{ class_basename($log->model_type ?? '') }}</small></td>
                            <td>{{ Str::limit($log->description, 60) }}</td>
                            <td><small class="text-muted">{{ $log->ip_address ?? '-' }}</small></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No logs found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $logs->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection