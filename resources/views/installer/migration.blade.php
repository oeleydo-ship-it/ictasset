@extends('installer.layout')
@section('title', 'Migration')
@section('step-title', 'Step 4 of 5 — Database Migration & Seeding')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'done')
@section('step4-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-database-fill-gear text-primary" style="font-size: 2.5rem;"></i>
        <h5 class="fw-bold mt-3">Run Database Migrations</h5>
        <p class="text-muted small">Create all system tables, RBAC permissions, SaaS plans/gateways, and storage configuration.</p>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2 small"><i class="bi bi-info-circle me-1"></i>What Happens Next</h6>
            <ul class="small text-muted mb-0" style="padding-left: 1.2rem;">
                <li>Verify or generate <code>APP_KEY</code> encryption key</li>
                <li>Create database tables cleanly</li>
                <li>Seed RBAC roles/permissions and default SaaS plans &amp; gateways</li>
                <li>Attempt storage symlink (or seamlessly rely on the built-in <code>/media</code> PHP delivery route on shared hosting)</li>
            </ul>
        </div>
    </div>

    <div class="alert alert-warning small">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Shared Hosting Notice ({{ $envSummary['panel']['name'] ?? 'Control Panel' }})</div>
        <div>Please do not refresh or close this tab while migrations execute. Execution limit is raised automatically when permitted by PHP.</div>
    </div>

    <form method="POST" action="{{ route('install.migration.run') }}" id="migrationForm">
        @csrf
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="seed_demo" value="1" id="seedDemo">
            <label class="form-check-label small" for="seedDemo">
                <strong>Load sample demo inventory</strong> — adds sample assets, employees, departments, and demo records. Leave unchecked for a clean production database.
            </label>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('install.database') }}" class="btn btn-outline-secondary flex-fill">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <button type="submit" class="btn btn-primary flex-fill" id="migrateBtn">
                <i class="bi bi-play-circle me-1"></i>Run Migrations &amp; Seed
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
