@extends('layouts.app')
@section('title', 'Employees')
@section('content')

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Employees</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Employees</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('employees.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Employee</a>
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
                <div class="fw-bold fs-4 text-warning">{{ $summary['on_leave'] }}</div>
                <small class="text-muted">On Leave</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-secondary">{{ $summary['inactive'] }}</div>
                <small class="text-muted">Inactive / Left</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('employees.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                           placeholder="Search name, code, email, title..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(\App\Models\Employee::STATUSES as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="location_id" class="form-select form-select-sm">
                        <option value="">All Locations</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ request('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="team_id" class="form-select form-select-sm">
                        <option value="">All Teams</option>
                        @foreach($teams as $t)
                            <option value="{{ $t->id }}" {{ request('team_id') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="has_login" class="form-select form-select-sm">
                        <option value="">Login</option>
                        <option value="1" {{ request('has_login') === '1' ? 'selected' : '' }}>Has Login</option>
                        <option value="0" {{ request('has_login') === '0' ? 'selected' : '' }}>No Login</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-people me-2"></i>Employees ({{ $employees->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Job Title</th>
                        <th>Department</th>
                        <th>Location</th>
                        <th>Status</th>
                        <th class="text-center">Login</th>
                        <th class="text-center">Assets</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        <tr>
                            <td><code class="text-nowrap">{{ $emp->employee_code }}</code></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div style="width:36px;height:36px;background:linear-gradient(135deg,#4361ee,#6c83f5);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:600;flex-shrink:0;overflow:hidden;">
                                        @if($emp->photo)
                                            <img src="{{ Storage::disk('public')->url($emp->photo) }}" style="width:36px;height:36px;object-fit:cover;" alt="{{ $emp->display_name }}">
                                        @else
                                            {{ strtoupper(substr($emp->display_name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('employees.show', $emp) }}" class="fw-semibold text-decoration-none">{{ $emp->display_name }}</a>
                                        @if($emp->email)
                                            <br><small class="text-muted">{{ $emp->email }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td><small>{{ $emp->job_title_display }}</small></td>
                            <td><small>{{ $emp->department?->name ?? '—' }}</small></td>
                            <td>
                                <small class="text-muted" title="{{ $emp->full_location_label }}">
                                    {{ Str::limit($emp->full_location_label, 40) }}
                                </small>
                            </td>
                            <td><span class="badge bg-{{ $emp->status_badge }}">{{ $emp->status_label }}</span></td>
                            <td class="text-center">
                                @if($emp->user)
                                    <span class="badge bg-success" title="{{ $emp->user->email }}"><i class="bi bi-check-circle me-1"></i>Yes</span>
                                @else
                                    <span class="badge bg-secondary">None</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-{{ $emp->active_assignments_count > 0 ? 'primary' : 'light text-dark border' }}">{{ $emp->active_assignments_count }}</span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('employees.show', $emp) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                    <a href="{{ route('employees.edit', $emp) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form method="POST" action="{{ route('employees.destroy', $emp) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this employee?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-3 d-block mb-2"></i>No employees found.
                                @if(request()->hasAny(['search','department_id','location_id','status','team_id','manager_id','has_login']))
                                    <a href="{{ route('employees.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($employees->hasPages())
            <div class="p-3 border-top">{{ $employees->links() }}</div>
        @endif
    </div>

@endsection