@extends('installer.layout')
@section('title', 'Admin Account & Deployment Mode')
@section('step-title', 'Step 5 of 5 — Administrator & Deployment Mode')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'done')
@section('step5-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-person-fill-gear text-primary" style="font-size: 2.5rem;"></i>
        <h5 class="fw-bold mt-3">Administrator &amp; Platform Mode</h5>
        <p class="text-muted small">Create your Super Admin login and choose Single-Company or Multi-Tenant SaaS mode.</p>
    </div>

    <form method="POST" action="{{ route('install.admin.create') }}">
        @csrf

        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label small">Deployment Mode <span class="text-danger">*</span></label>
                <select name="deployment_mode" id="deploymentMode" class="form-select form-select-sm">
                    <option value="single" @selected(old('deployment_mode', 'single') === 'single')>Single Company (Internal IT Asset Manager)</option>
                    <option value="saas" @selected(old('deployment_mode') === 'saas')>Multi-Tenant SaaS Platform (Workspaces + Billing)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Default Workspace / Company Name</label>
                <input type="text" name="workspace_name" class="form-control form-control-sm" value="{{ old('workspace_name', 'Default Workspace') }}">
            </div>
        </div>

        <div id="saasOptions" class="card bg-light border-0 mb-3" style="display:none;">
            <div class="card-body py-2 px-3">
                <div class="small fw-semibold mb-1">SaaS Public Options</div>
                <div class="d-flex flex-wrap gap-3">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="landingEnabled" name="landing_enabled" value="1" @checked(old('landing_enabled', true))>
                        <label class="form-check-label small" for="landingEnabled">Enable public SaaS landing page</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="regEnabled" name="registration_enabled" value="1" @checked(old('registration_enabled', true))>
                        <label class="form-check-label small" for="regEnabled">Allow self-service tenant registration</label>
                    </div>
                </div>
            </div>
        </div>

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
                <i class="bi bi-check-lg me-1"></i>Create &amp; Finish
            </button>
        </div>
    </form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('deploymentMode');
    const saasOptions = document.getElementById('saasOptions');
    function toggleSaas() {
        saasOptions.style.display = modeSelect.value === 'saas' ? 'block' : 'none';
    }
    modeSelect.addEventListener('change', toggleSaas);
    toggleSaas();
});
</script>
@endpush

@endsection
