@extends('layouts.superadmin')
@section('title', 'Users')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Users</h5>
        <a href="{{ route('superadmin.users.create') }}" class="btn btn-primary btn-sm">New user</a>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card text-center"><div class="card-body p-3"><div class="fs-4 fw-bold">{{ $summary['total'] }}</div><small>Total</small></div></div></div>
        <div class="col-md-4"><div class="card text-center"><div class="card-body p-3"><div class="fs-4 fw-bold">{{ $summary['platform_admins'] }}</div><small>Superadmins</small></div></div></div>
        <div class="col-md-4"><div class="card text-center"><div class="card-body p-3"><div class="fs-4 fw-bold">{{ $summary['active'] }}</div><small>Active</small></div></div></div>
    </div>
    <form class="card mb-3"><div class="card-body row g-2">
        <div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search"></div>
        <div class="col-md-3">
            <select name="workspace_id" class="form-select form-select-sm">
                <option value="">All workspaces</option>
                @foreach($workspaces as $workspace)
                    <option value="{{ $workspace->id }}" @selected(request('workspace_id') == $workspace->id)>{{ $workspace->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-dark btn-sm">Filter</button></div>
    </div></form>
    <div class="card table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>User</th><th>Workspace</th><th>Role</th><th>SA</th><th></th></tr></thead>
            <tbody>
                @foreach($users as $user)
                    <tr>
                        <td>{{ $user->name }}<div class="small text-muted">{{ $user->email }}</div></td>
                        <td>{{ $user->currentWorkspace?->name ?? '—' }}</td>
                        <td>{{ \App\Models\User::getRoleLabel($user->role) }}</td>
                        <td>@if($user->is_platform_admin)<span class="badge bg-danger">SA</span>@endif</td>
                        <td class="text-end"><a href="{{ route('superadmin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if($users->hasPages())<div class="card-footer">{{ $users->links() }}</div>@endif
    </div>
@endsection
