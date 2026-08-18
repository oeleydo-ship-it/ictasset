@extends('layouts.superadmin')
@section('title', 'New user')
@section('content')
    <h5 class="fw-bold mb-3">Create user</h5>
    <form method="POST" action="{{ route('superadmin.users.store') }}" class="card">
        @csrf
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name') }}" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email') }}" required></div>
            <div class="col-md-6"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
            <div class="col-md-6">
                <label class="form-label">Workspace</label>
                <select name="workspace_id" class="form-select">
                    <option value="">None</option>
                    @foreach($workspaces as $workspace)
                        <option value="{{ $workspace->id }}">{{ $workspace->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">App role</label>
                <select name="role" class="form-select">
                    @foreach(\App\Models\User::getRoles() as $role)
                        <option value="{{ $role }}">{{ \App\Models\User::getRoleLabel($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['active','inactive','suspended'] as $status)
                        <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_platform_admin" value="1" id="sa">
                    <label class="form-check-label" for="sa">Platform superadmin</label>
                </div>
            </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Create</button></div>
    </form>
@endsection
