@extends('layouts.superadmin')
@section('title', 'Edit user')
@section('content')
    <h5 class="fw-bold mb-3">Edit {{ $user->name }}</h5>
    <form method="POST" action="{{ route('superadmin.users.update', $user) }}" class="card">
        @csrf @method('PUT')
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
            <div class="col-md-6">
                <label class="form-label">Workspace</label>
                <select name="workspace_id" class="form-select">
                    <option value="">None</option>
                    @foreach($workspaces as $workspace)
                        <option value="{{ $workspace->id }}" @selected(old('workspace_id', $user->current_workspace_id) == $workspace->id)>{{ $workspace->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">App role</label>
                <select name="role" class="form-select">
                    @foreach(\App\Models\User::getRoles() as $role)
                        <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ \App\Models\User::getRoleLabel($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['active','inactive','suspended'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $user->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_platform_admin" value="1" id="sa" @checked($user->is_platform_admin)>
                    <label class="form-check-label" for="sa">Platform superadmin</label>
                </div>
            </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
    </form>
@endsection
