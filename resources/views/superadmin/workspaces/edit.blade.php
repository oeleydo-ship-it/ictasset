@extends('layouts.superadmin')
@section('title', 'Edit workspace')
@section('content')
    <h5 class="fw-bold mb-3">Edit {{ $workspace->name }}</h5>
    <form method="POST" action="{{ route('superadmin.workspaces.update', $workspace) }}" class="card">
        @csrf @method('PUT')
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input name="name" class="form-control" value="{{ old('name', $workspace->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Company</label>
                <input name="company_name" class="form-control" value="{{ old('company_name', $workspace->company_name) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $workspace->email) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone', $workspace->phone) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['trial','active','suspended','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $workspace->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Timezone</label>
                <input name="timezone" class="form-control" value="{{ old('timezone', $workspace->timezone) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <input name="country" class="form-control" value="{{ old('country', $workspace->country) }}">
            </div>
            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="3">{{ old('notes', $workspace->notes) }}</textarea>
            </div>
        </div>
        <div class="card-footer text-end">
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
@endsection
