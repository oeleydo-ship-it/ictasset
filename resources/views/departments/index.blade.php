@extends('layouts.app')
@section('title', 'Departments')
@section('content')

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Departments</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Departments</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('departments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Department</a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div>
                <small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['active'] }}</div>
                <small class="text-muted">Active</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-secondary">{{ $summary['inactive'] }}</div>
                <small class="text-muted">Inactive</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-dark">{{ $summary['archived'] }}</div>
                <small class="text-muted">Archived</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('departments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search name, code, email..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(\App\Models\Department::STATUSES as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="location_id" class="form-select form-select-sm">
                        <option value="">All Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->selection_label ?? $loc->full_location ?? $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="manager_id" class="form-select form-select-sm">
                        <option value="">All Managers</option>
                        @foreach($managers as $mgr)
                            <option value="{{ $mgr->id }}" {{ request('manager_id') == $mgr->id ? 'selected' : '' }}>{{ $mgr->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('departments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-building me-2"></i>Departments ({{ $departments->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name / Code</th>
                        <th>Manager</th>
                        <th>Location</th>
                        <th>Contact</th>
                        <th>Employees</th>
                        <th>Assets</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $dept)
                        <tr>
                            <td>
                                <a href="{{ route('departments.show', $dept) }}" class="fw-semibold text-decoration-none">{{ $dept->name }}</a>
                                @if($dept->code)
                                    <br><small class="text-muted font-monospace">{{ $dept->code }}</small>
                                @endif
                            </td>
                            <td><small>{{ $dept->manager?->name ?? '-' }}</small></td>
                            <td><small>{{ $dept->location?->full_location ?? $dept->location?->name ?? '-' }}</small></td>
                            <td>
                                @if($dept->phone || $dept->email)
                                    @if($dept->phone)<small class="d-block">{{ $dept->phone }}</small>@endif
                                    @if($dept->email)<small class="text-muted">{{ $dept->email }}</small>@endif
                                @else
                                    <small class="text-muted">-</small>
                                @endif
                            </td>
                            <td><span class="badge bg-info">{{ $dept->employees_count }}</span></td>
                            <td><span class="badge bg-primary">{{ $dept->assets_count }}</span></td>
                            <td><span class="badge bg-{{ $dept->status_badge }}">{{ $dept->status_label }}</span></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('departments.show', $dept) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('departments.edit', $dept) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('departments.destroy', $dept) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this department?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-building fs-3 d-block mb-2"></i>No departments found.
                                @if(request()->hasAny(['search','status','location_id','manager_id']))
                                    <a href="{{ route('departments.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($departments->hasPages())
            <div class="p-3 border-top">{{ $departments->links() }}</div>
        @endif
    </div>

@endsection