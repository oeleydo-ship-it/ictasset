@extends('layouts.app')
@section('title', 'User Management')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">User Management</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.settings') }}">Administration</a></li>
                    <li class="breadcrumb-item active">Users</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.users.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New User</a>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div><small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['active'] }}</div><small class="text-muted">Active</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-secondary">{{ $summary['inactive'] }}</div><small class="text-muted">Inactive</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-danger">{{ $summary['suspended'] }}</div><small class="text-muted">Suspended</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name, email..." value="{{ request('search') }}">
                </div>
                <div class="col-md">
                    <select name="role" class="form-select form-select-sm">
                        <option value="">All Roles</option>
                        @foreach(\App\Models\User::getRoles() as $r)
                            <option value="{{ $r }}" {{ request('role') === $r ? 'selected' : '' }}>{{ \App\Models\User::getRoleLabel($r) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(['active','inactive','suspended'] as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="department_id" class="form-select form-select-sm">
                        <option value="">All Departments</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Users Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-people me-2"></i>Users ({{ $users->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Role</th>
                        <th>RBAC Roles</th>
                        <th>Department</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar" style="width:32px;height:32px;font-size:12px;background:linear-gradient(135deg,#4361ee,#6c83f5);border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:600;flex-shrink:0;">
                                        @if($u->avatar)
                                            <img src="{{ Storage::disk('public')->url($u->avatar) }}" class="rounded-circle" style="width:32px;height:32px;object-fit:cover;">
                                        @else
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.users.show', $u) }}" class="text-decoration-none fw-medium">{{ $u->name }}</a>
                                        <br><small class="text-muted">{{ $u->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-{{ $u->role_badge }}">{{ \App\Models\User::getRoleLabel($u->role) }}</span></td>
                            <td>
                                @foreach($u->roles as $role)
                                    <span class="badge bg-outline-primary border border-primary text-primary" style="font-size:10px;">{{ $role->name }}</span>
                                @endforeach
                                @if($u->roles->isEmpty()) <small class="text-muted">—</small> @endif
                            </td>
                            <td><small>{{ $u->department?->name ?? '—' }}</small></td>
                            <td><span class="badge bg-{{ $u->status_badge }}">{{ $u->status_label }}</span></td>
                            <td><small class="text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</small></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.users.show', $u) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-3 d-block mb-2"></i>No users found.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())
            <div class="p-3 border-top">{{ $users->links() }}</div>
        @endif
    </div>

@endsection
