@extends('layouts.superadmin')
@section('title', 'New workspace')
@section('content')
    <h5 class="fw-bold mb-3">Create workspace</h5>
    <form method="POST" action="{{ route('superadmin.workspaces.store') }}" class="card">
        @csrf
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Workspace name</label>
                <input name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Company name</label>
                <input name="company_name" class="form-control" value="{{ old('company_name') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Workspace email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['trial','active','suspended','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', 'trial') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Plan</label>
                <select name="plan_id" class="form-select">
                    <option value="">None</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12"><hr><h6>Owner account</h6></div>
            <div class="col-md-4">
                <label class="form-label">Owner name</label>
                <input name="owner_name" class="form-control" value="{{ old('owner_name') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Owner email</label>
                <input type="email" name="owner_email" class="form-control" value="{{ old('owner_email') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Password</label>
                <input type="password" name="owner_password" class="form-control" required>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('superadmin.workspaces.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">Create</button>
        </div>
    </form>
@endsection
