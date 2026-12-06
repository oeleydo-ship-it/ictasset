@extends('layouts.app')
@section('title', 'Maintenance Records')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Maintenance Records</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Maintenance</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('maintenance.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('maintenance.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('maintenance.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()?->hasPermission('maintenance.create'))
                <a href="{{ route('maintenance.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Record</a>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div><small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $summary['active'] }}</div><small class="text-muted">Active</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['completed'] }}</div><small class="text-muted">Completed</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-danger">{{ $summary['overdue'] }}</div><small class="text-muted">Overdue</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-dark">${{ number_format($summary['total_cost'], 0) }}</div><small class="text-muted">Total Cost</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('maintenance.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search title or asset..." value="{{ request('search') }}">
                </div>
                <div class="col-md">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(\App\Models\MaintenanceRecord::STATUSES as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(\App\Models\MaintenanceRecord::TYPES as $t)
                            <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="priority" class="form-select form-select-sm">
                        <option value="">All Priority</option>
                        @foreach(\App\Models\MaintenanceRecord::PRIORITIES as $p)
                            <option value="{{ $p }}" {{ request('priority') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="overdue" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="1" {{ request('overdue') === '1' ? 'selected' : '' }}>Overdue Only</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-tools me-2"></i>Maintenance ({{ $records->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Priority</th>
                        <th>Provider / Tech</th>
                        <th>Cost</th>
                        <th>Start</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($records as $r)
                        <tr class="{{ $r->is_overdue ? 'table-danger' : '' }}">
                            <td>
                                @if($r->asset && !$r->asset->trashed())
                                    <a href="{{ route('assets.show', $r->asset) }}" class="fw-medium text-decoration-none">{{ $r->asset->name }}</a>
                                @else
                                    <span class="fw-medium text-muted">{{ $r->asset?->name ?? 'Deleted Asset' }}</span>
                                @endif
                                <br><small class="text-muted font-monospace">{{ $r->asset?->asset_code ?? '-' }}</small>
                            </td>
                            <td><small>{{ $r->title ?? '-' }}</small></td>
                            <td><small>{{ $r->type_label }}</small></td>
                            <td><span class="badge bg-{{ $r->priority_badge }}">{{ ucfirst($r->priority ?? 'medium') }}</span></td>
                            <td>
                                <small>{{ $r->service_provider ?? '-' }}</small>
                                @if($r->technician)<br><small class="text-muted">{{ $r->technician }}</small>@endif
                            </td>
                            <td><small>${{ number_format($r->cost, 2) }}</small></td>
                            <td class="text-nowrap"><small>{{ $r->start_date->format('M d, Y') }}</small></td>
                            <td class="text-nowrap">
                                @if($r->due_date)
                                    <small class="{{ $r->is_overdue ? 'text-danger fw-bold' : '' }}">
                                        {{ $r->due_date->format('M d, Y') }}
                                        @if($r->is_overdue)<i class="bi bi-exclamation-triangle-fill ms-1"></i>@endif
                                    </small>
                                @else
                                    <small class="text-muted">-</small>
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $r->status_badge }}">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('maintenance.show', $r) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                @if(auth()->user()?->hasPermission('maintenance.edit'))
                                    <a href="{{ route('maintenance.edit', $r) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                @endif
                                @if(in_array($r->status, ['scheduled','pending','ongoing','on_hold']) && auth()->user()?->hasPermission('maintenance.complete'))
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#completeModal{{ $r->id }}" title="Complete"><i class="bi bi-check-lg"></i></button>
                                @endif
                                @if(auth()->user()?->hasPermission('maintenance.delete'))
                                    <form method="POST" action="{{ route('maintenance.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete this record?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-tools fs-3 d-block mb-2"></i>No maintenance records found.
                            @if(request()->hasAny(['search','status','type','priority','overdue']))
                                <a href="{{ route('maintenance.index') }}" class="ms-1">Clear filters</a>
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($records->hasPages())
            <div class="p-3 border-top">{{ $records->links() }}</div>
        @endif
    </div>

    {{-- Complete Modals --}}
    @foreach($records as $r)
        @if(in_array($r->status, ['scheduled','pending','ongoing','on_hold']))
            <div class="modal fade" id="completeModal{{ $r->id }}" tabindex="-1">
                <div class="modal-dialog"><div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Complete Maintenance</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="{{ route('maintenance.complete', $r) }}">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                <strong>{{ $r->asset?->asset_code ?? '-' }}</strong> — {{ $r->asset?->name ?? 'Deleted Asset' }}<br>
                                <small>{{ $r->type_label }} · Started {{ $r->start_date->format('M d, Y') }}</small>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Completion Date</label>
                                    <input type="date" name="completion_date" class="form-control" value="{{ date('Y-m-d') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Final Cost</label>
                                    <input type="number" name="cost" class="form-control" value="{{ $r->cost }}" step="0.01" min="0">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Downtime (hours)</label>
                                    <input type="number" name="downtime_hours" class="form-control" value="{{ $r->downtime_hours }}" step="0.5" min="0">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Result</label>
                                    <textarea name="result" class="form-control" rows="2" placeholder="What was done, outcome..."></textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Parts Replaced</label>
                                    <textarea name="parts_replaced" class="form-control" rows="2" placeholder="List any parts replaced..."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Mark Complete</button>
                        </div>
                    </form>
                </div></div>
            </div>
        @endif
    @endforeach

@endsection