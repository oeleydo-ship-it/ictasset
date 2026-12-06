@extends('layouts.app')
@section('title', 'Role Details')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $role->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Roles</a></li>
                    <li class="breadcrumb-item active">{{ $role->name }}</li>
                </ol>
            </nav>
        </div>
        @if(\App\Models\PlatformSetting::isSingleCompany() || auth()->user()->isPlatformAdmin())
        <div class="d-flex gap-2">
            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        </div>
        @endif
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2"></i>Role Info</div>
                <ul class="list-group list-group-flush" style="font-size:13px;">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Name</span><span class="fw-medium">{{ $role->name }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Slug</span><span class="font-monospace small">{{ $role->slug }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Type</span>
                        @if($role->is_system) <span class="badge bg-warning text-dark">System</span> @else <span class="badge bg-secondary">Custom</span> @endif
                    </li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Users</span><span class="badge bg-primary">{{ $role->users->count() }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Permissions</span><span class="badge bg-info">{{ $role->permissions->count() }}</span></li>
                </ul>
                @if($role->description)
                    <div class="card-body border-top"><small class="text-muted">{{ $role->description }}</small></div>
                @endif
            </div>

            {{-- Users with this role --}}
            <div class="card mt-3">
                <div class="card-header fw-semibold"><i class="bi bi-people me-2"></i>Users ({{ $role->users->count() }})</div>
                <div class="card-body p-0">
                    @if($role->users->count())
                        <ul class="list-group list-group-flush" style="font-size:13px;">
                            @foreach($role->users as $u)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <a href="{{ route('admin.users.show', $u) }}">{{ $u->name }}</a>
                                        <br><small class="text-muted">{{ $u->email }}</small>
                                    </div>
                                    <span class="badge bg-{{ $u->status_badge }}">{{ $u->status_label }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <div class="text-center py-3 text-muted"><small>No users assigned to this role.</small></div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-shield-check me-2"></i>Permissions by Module</div>
                <div class="card-body">
                    @forelse($permissionsByModule as $module => $perms)
                        <div class="mb-3">
                            <h6 class="text-uppercase fw-bold" style="font-size:12px;color:#666;">{{ $module }}</h6>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($perms as $perm)
                                    <span class="badge bg-light text-dark border" style="font-size:11px;">
                                        <i class="bi bi-check-circle text-success me-1"></i>{{ $perm->name }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4 text-muted">No permissions assigned.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

@endsection
