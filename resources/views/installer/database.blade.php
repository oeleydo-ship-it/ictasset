@extends('installer.layout')
@section('title', 'Database')
@section('step-title', 'Step 3 of 5 — Database Configuration')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'active')
@section('content')

    <form method="POST" action="{{ route('install.database.save') }}">
        @csrf

        <h6 class="fw-semibold mb-3"><i class="bi bi-globe me-1"></i>Application Settings</h6>
        <div class="row g-2 mb-3">
            <div class="col-md-6">
                <label class="form-label small">Application Name <span class="text-danger">*</span></label>
                <input type="text" name="app_name" class="form-control form-control-sm" value="{{ old('app_name', 'ICT Asset Management') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label small">Application URL <span class="text-danger">*</span></label>
                <input type="url" name="app_url" class="form-control form-control-sm" value="{{ old('app_url', request()->root()) }}" required>
            </div>
        </div>

        <hr class="my-3">

        <h6 class="fw-semibold mb-3"><i class="bi bi-database me-1"></i>Database Connection</h6>

        <div class="mb-3">
            <label class="form-label small">Database Driver <span class="text-danger">*</span></label>
            <select name="db_connection" id="dbDriver" class="form-select form-select-sm" required>
                <option value="mysql" {{ old('db_connection') === 'mysql' ? 'selected' : '' }}>MySQL / MariaDB</option>
                <option value="pgsql" {{ old('db_connection') === 'pgsql' ? 'selected' : '' }}>PostgreSQL</option>
                <option value="sqlite" {{ old('db_connection') === 'sqlite' ? 'selected' : '' }}>SQLite</option>
            </select>
        </div>

        <div id="serverFields">
            <div class="row g-2 mb-2">
                <div class="col-md-8">
                    <label class="form-label small">Database Host <span class="text-danger">*</span></label>
                    <input type="text" name="db_host" class="form-control form-control-sm" value="{{ old('db_host', '127.0.0.1') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Port <span class="text-danger">*</span></label>
                    <input type="number" name="db_port" id="dbPort" class="form-control form-control-sm" value="{{ old('db_port', '3306') }}">
                </div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <label class="form-label small">Database Username <span class="text-danger">*</span></label>
                    <input type="text" name="db_username" class="form-control form-control-sm" value="{{ old('db_username', 'root') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small">Database Password</label>
                    <input type="password" name="db_password" class="form-control form-control-sm" value="{{ old('db_password') }}">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small">Database Name <span class="text-danger">*</span></label>
            <input type="text" name="db_database" id="dbName" class="form-control form-control-sm" value="{{ old('db_database', 'ictasset') }}" required>
            <div class="form-text" id="sqliteHelp" style="display:none;">For SQLite, enter the file path relative to database/ directory (e.g. database.sqlite)</div>
        </div>

        <div class="card bg-light border-0 mb-3">
            <div class="card-body py-2">
                <h6 class="fw-semibold mb-1 small"><i class="bi bi-lightbulb me-1"></i>Hosting Tips</h6>
                <ul class="small text-muted mb-0" style="padding-left: 1.2rem; font-size: 12px;">
                    <li><strong>cPanel:</strong> Create the database via MySQL Databases. Username format is usually <code>cpuser_dbuser</code>.</li>
                    <li><strong>CloudPanel:</strong> Database is auto-created when you add a site. Find credentials in the site's Database tab.</li>
                    <li><strong>VPS:</strong> Create the database manually via MySQL CLI or phpMyAdmin.</li>
                </ul>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('install.requirements') }}" class="btn btn-outline-secondary flex-fill">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <button type="submit" class="btn btn-primary flex-fill">
                <i class="bi bi-database-check me-1"></i>Test & Save
            </button>
        </div>
    </form>

@push('scripts')
<script>
document.getElementById('dbDriver').addEventListener('change', function() {
    const driver = this.value;
    const serverFields = document.getElementById('serverFields');
    const sqliteHelp = document.getElementById('sqliteHelp');
    const portField = document.getElementById('dbPort');
    const dbName = document.getElementById('dbName');

    if (driver === 'sqlite') {
        serverFields.style.display = 'none';
        sqliteHelp.style.display = 'block';
        dbName.value = 'database.sqlite';
    } else {
        serverFields.style.display = 'block';
        sqliteHelp.style.display = 'none';
        portField.value = driver === 'pgsql' ? '5432' : '3306';
        if (dbName.value === 'database.sqlite') dbName.value = 'ictasset';
    }
});
// Trigger on load
document.getElementById('dbDriver').dispatchEvent(new Event('change'));
</script>
@endpush

@endsection
