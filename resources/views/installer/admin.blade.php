@extends('installer.layout')
@section('title', 'Admin Account')
@section('step-title', 'Step 5 of 5 — Create Admin Account')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'done')
@section('step5-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-person-fill-gear text-primary" style="font-size: 2.5rem;"></i>
        <h5 class="fw-bold mt-3">Create Administrator</h5>
        <p class="text-muted small">Set up the first administrator account to manage the system. This account will also be assigned as the Super Admin.</p>
    </div>

    <div class="alert alert-info small py-2">
        <strong>Important:</strong> The account you create here will be your primary Super Admin login after installation is completed.
    </div>

    <form method="POST" action="{{ route('install.admin.create') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label small">Full Name <span class="text-danger">*</span></label>
            <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" placeholder="System Administrator" required>
        </div>

        <div class="mb-3">
            <label class="form-label small">Email Address <span class="text-danger">*</span></label>
            <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" placeholder="admin@example.com" required>
        </div>

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label small">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="form-control form-control-sm" minlength="8" required>
                <div class="form-text">Minimum 8 characters</div>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Confirm Password <span class="text-danger">*</span></label>
                <input type="password" name="password_confirmation" class="form-control form-control-sm" minlength="8" required>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('install.migration') }}" class="btn btn-outline-secondary flex-fill">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <button type="submit" class="btn btn-success flex-fill">
                <i class="bi bi-check-lg me-1"></i>Create & Finish
            </button>
        </div>
    </form>

@endsection
