@extends('installer.layout')
@section('title', 'Migration')
@section('step-title', 'Step 4 of 5 — Database Migration')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-database-fill-gear text-primary" style="font-size: 2.5rem;"></i>
        <h5 class="fw-bold mt-3">Run Database Migrations</h5>
        <p class="text-muted small">This will create all the required database tables and seed initial data.</p>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2 small"><i class="bi bi-info-circle me-1"></i>What happens next</h6>
            <ul class="small text-muted mb-0" style="padding-left: 1.2rem;">
                <li>Generate application encryption key</li>
                <li>Create all database tables</li>
                <li>Seed default roles, permissions and teams</li>
                <li>Create storage symbolic link</li>
            </ul>
        </div>
    </div>

    <div class="alert alert-warning small">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Before running migrations on live hosting</div>
        <div>Make sure your database credentials are correct and that `storage` plus `bootstrap/cache` are writable. Shared hosting environments often fail here if permissions or database access are incomplete.</div>
    </div>

    <form method="POST" action="{{ route('install.migration.run') }}" id="migrationForm">
        @csrf
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="seed_demo" value="1" id="seedDemo" checked>
            <label class="form-check-label small" for="seedDemo">
                <strong>Load demo data</strong> — includes existing sample users, assets, departments, employees, and more. Uncheck this for a clean installation without demo users.
            </label>
        </div>
        <div class="alert alert-info small py-2">
            <strong>Note:</strong> If demo data is enabled, the system will insert preloaded sample users in addition to the administrator account you create in the next step.
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('install.database') }}" class="btn btn-outline-secondary flex-fill">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <button type="submit" class="btn btn-primary flex-fill" id="migrateBtn">
                <i class="bi bi-play-circle me-1"></i>Run Migrations & Seed
            </button>
        </div>
    </form>

@push('scripts')
<script>
document.getElementById('migrationForm').addEventListener('submit', function() {
    const btn = document.getElementById('migrateBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Running migrations...';
});
</script>
@endpush

@endsection
