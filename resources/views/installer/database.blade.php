@extends('installer.layout')
@section('title', 'Database')
@section('step-title', 'Step 3 of 5 — Environment & Database Configuration')
@section('step1-class', 'done')
@section('step2-class', 'done')
@section('step3-class', 'active')
@section('content')

    <form method="POST" action="{{ route('install.database.save') }}" id="dbConfigForm">
        @csrf

        <h6 class="fw-semibold mb-3"><i class="bi bi-globe me-1"></i>Application Settings</h6>
        <div class="row g-2 mb-2">
            <div class="col-md-4">
                <label class="form-label small">Application Name <span class="text-danger">*</span></label>
                <input type="text" name="app_name" class="form-control form-control-sm" value="{{ old('app_name', 'ICT Asset Management') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Application URL <span class="text-danger">*</span></label>
                <input type="url" name="app_url" class="form-control form-control-sm" value="{{ old('app_url', $detectedUrl ?? request()->root()) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small">Timezone</label>
                <select name="app_timezone" class="form-select form-select-sm">
                    @foreach(($timezones ?? ['UTC']) as $tz)
                        <option value="{{ $tz }}" @selected(old('app_timezone', 'UTC') === $tz)>{{ $tz }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 mb-3">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="forceHttps" name="force_https" value="1"
                    @checked(old('force_https', $envSummary['https_detected'] ?? false))>
                <label class="form-check-label small" for="forceHttps">Force HTTPS links (recommended behind SSL / Cloudflare)</label>
            </div>
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="trustProxies" name="trust_proxies" value="1"
                    @checked(old('trust_proxies', $envSummary['behind_proxy'] ?? false))>
                <label class="form-check-label small" for="trustProxies">Trust Reverse Proxy Headers (Nginx / Cloudflare / LiteSpeed)</label>
            </div>
        </div>

        <hr class="my-3">

        <h6 class="fw-semibold mb-3"><i class="bi bi-database me-1"></i>Database Connection</h6>

        <div class="mb-3">
            <label class="form-label small">Database Driver <span class="text-danger">*</span></label>
            <select name="db_connection" id="dbDriver" class="form-select form-select-sm" required>
                <option value="mysql" @selected(old('db_connection', 'mysql') === 'mysql')>MySQL</option>
                <option value="mariadb" @selected(old('db_connection') === 'mariadb')>MariaDB (cPanel / Plesk / CloudLinux)</option>
                <option value="pgsql" @selected(old('db_connection') === 'pgsql')>PostgreSQL</option>
                <option value="sqlite" @selected(old('db_connection') === 'sqlite')>SQLite (File-based)</option>
            </select>
        </div>

        <div id="serverFields">
            <div class="row g-2 mb-2">
                <div class="col-md-8">
                    <label class="form-label small">Database Host <span class="text-danger">*</span></label>
                    <input type="text" name="db_host" id="dbHost" class="form-control form-control-sm" value="{{ old('db_host', $defaultDbHost ?? '127.0.0.1') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Port <span class="text-danger">*</span></label>
                    <input type="number" name="db_port" id="dbPort" class="form-control form-control-sm" value="{{ old('db_port', '3306') }}">
                </div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-6">
                    <label class="form-label small">Database Username <span class="text-danger">*</span></label>
                    <input type="text" name="db_username" id="dbUsername" class="form-control form-control-sm" value="{{ old('db_username', 'root') }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label small">Database Password</label>
                    <input type="password" name="db_password" id="dbPassword" class="form-control form-control-sm" value="{{ old('db_password') }}">
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label small">Database Name <span class="text-danger">*</span></label>
            <input type="text" name="db_database" id="dbName" class="form-control form-control-sm" value="{{ old('db_database', 'ictasset') }}" required>
            <div class="form-text" id="sqliteHelp" style="display:none;">For SQLite, enter a filename relative to <code>database/</code> (e.g. <code>database.sqlite</code>).</div>
        </div>

        <div class="mb-3">
            <a class="small text-decoration-none" data-bs-toggle="collapse" href="#advancedDbOptions">
                <i class="bi bi-sliders me-1"></i>Advanced Control Panel Options (Unix Socket &amp; Table Prefix)
            </a>
            <div class="collapse {{ old('db_socket') || old('db_prefix') ? 'show' : '' }} mt-2" id="advancedDbOptions">
                <div class="card card-body bg-light border-0 py-2">
                    <div class="row g-2">
                        <div class="col-md-7">
                            <label class="form-label small">MySQL Unix Socket <span class="text-muted">(Optional)</span></label>
                            <input type="text" name="db_socket" id="dbSocket" class="form-control form-control-sm"
                                value="{{ old('db_socket') }}" placeholder="/var/lib/mysql/mysql.sock">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small">Table Prefix <span class="text-muted">(Shared DB)</span></label>
                            <input type="text" name="db_prefix" id="dbPrefix" class="form-control form-control-sm"
                                value="{{ old('db_prefix') }}" placeholder="e.g. ict_">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="dbTestResult" class="alert d-none py-2 px-3 small mb-3"></div>

        <div class="card bg-light border-0 mb-3">
            <div class="card-body py-2">
                <h6 class="fw-semibold mb-1 small"><i class="bi bi-lightbulb me-1"></i>{{ $envSummary['panel']['name'] ?? 'Hosting' }} Tips</h6>
                <p class="small text-muted mb-1" style="font-size: 12px;">{{ $envSummary['panel']['db_hint'] ?? '' }}</p>
                <p class="small text-muted mb-0" style="font-size: 12px;">{{ $envSummary['panel']['docroot_hint'] ?? '' }}</p>
            </div>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('install.requirements') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
            <button type="button" id="testConnBtn" class="btn btn-outline-primary">
                <i class="bi bi-plug me-1"></i>Test Connection
            </button>
            <button type="submit" class="btn btn-primary flex-fill">
                <i class="bi bi-database-check me-1"></i>Save &amp; Continue
            </button>
        </div>
    </form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const driverSel = document.getElementById('dbDriver');
    const serverFields = document.getElementById('serverFields');
    const sqliteHelp = document.getElementById('sqliteHelp');
    const portField = document.getElementById('dbPort');
    const dbName = document.getElementById('dbName');
    const testBtn = document.getElementById('testConnBtn');
    const resultBox = document.getElementById('dbTestResult');

    function syncDriverFields() {
        const driver = driverSel.value;
        if (driver === 'sqlite') {
            serverFields.style.display = 'none';
            sqliteHelp.style.display = 'block';
            if (dbName.value === 'ictasset') {
                dbName.value = 'database.sqlite';
            }
        } else {
            serverFields.style.display = 'block';
            sqliteHelp.style.display = 'none';
            portField.value = driver === 'pgsql' ? '5432' : '3306';
            if (dbName.value === 'database.sqlite') {
                dbName.value = 'ictasset';
            }
        }
    }

    driverSel.addEventListener('change', syncDriverFields);
    syncDriverFields();

    testBtn.addEventListener('click', function () {
        testBtn.disabled = true;
        resultBox.className = 'alert alert-info py-2 px-3 small mb-3';
        resultBox.textContent = 'Testing database connection and privileges...';

        const payload = {
            db_connection: driverSel.value,
            db_host: document.getElementById('dbHost').value,
            db_port: portField.value,
            db_socket: document.getElementById('dbSocket').value,
            db_prefix: document.getElementById('dbPrefix').value,
            db_database: dbName.value,
            db_username: document.getElementById('dbUsername').value,
            db_password: document.getElementById('dbPassword').value
        };

        fetch('{{ route('install.database.test') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json().then(data => ({ status: r.status, data })))
        .then(({ status, data }) => {
            if (status >= 200 && status < 300 && data.ok) {
                resultBox.className = 'alert alert-success py-2 px-3 small mb-3';
                resultBox.innerHTML = '<strong>Connected!</strong> ' + (data.version || '') + ' · Existing tables: ' + (data.existing_tables ?? 0) + ' · Create/Drop privileges: Verified.';
            } else {
                resultBox.className = 'alert alert-danger py-2 px-3 small mb-3';
                resultBox.textContent = data.message || 'Connection failed. Check host, database prefix, and user grants.';
            }
        })
        .catch(() => {
            resultBox.className = 'alert alert-danger py-2 px-3 small mb-3';
            resultBox.textContent = 'Could not reach the connection test endpoint.';
        })
        .finally(() => {
            testBtn.disabled = false;
        });
    });
});
</script>
@endpush

@endsection
