@extends('layouts.app')
@section('title', 'Roles & Permissions')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Roles & Permissions</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.settings') }}">Administration</a></li>
                    <li class="breadcrumb-item active">Roles</li>
                </ol>
            </nav>
        </div>
        @if(\App\Models\PlatformSetting::isSingleCompany() || auth()->user()->isPlatformAdmin())
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Role</a>
        @endif
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-shield-lock me-2"></i>Roles ({{ $roles->count() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th>Description</th>
                        <th>Users</th>
                        <th>Permissions</th>
                        <th>Type</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $role)
                        <tr>
                            <td>
                                <a href="{{ route('admin.roles.show', $role) }}" class="text-decoration-none fw-medium">{{ $role->name }}</a>
                                <br><small class="text-muted font-monospace">{{ $role->slug }}</small>
                            </td>
                            <td><small class="text-muted">{{ Str::limit($role->description, 60) }}</small></td>
                            <td><span class="badge bg-primary">{{ $role->users_count }}</span></td>
                            <td><span class="badge bg-info">{{ $role->permissions_count }}</span></td>
                            <td>
                                @if($role->is_system)
                                    <span class="badge bg-warning text-dark">System</span>
                                @else
                                    <span class="badge bg-secondary">Custom</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                @if(\App\Models\PlatformSetting::isSingleCompany() || auth()->user()->isPlatformAdmin())
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                @if(!$role->is_system)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline" onsubmit="return confirm('Delete this role?')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

@endsection
