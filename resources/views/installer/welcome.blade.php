@extends('installer.layout')
@section('title', 'Welcome')
@section('step-title', 'Step 1 of 5 — Welcome & Environment Detection')
@section('step1-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-box-seam-fill text-primary" style="font-size: 3rem;"></i>
        <h4 class="fw-bold mt-3">Welcome to the Installer</h4>
        <p class="text-muted">This wizard configures your application for single-company or multi-tenant SaaS hosting on cPanel, Plesk, DirectAdmin, CloudPanel, and VPS servers.</p>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-cpu me-1 text-primary"></i>Detected Server Environment</h6>
            <div class="row g-2 small">
                <div class="col-sm-6">
                    <span class="text-muted d-block">Control Panel</span>
                    <strong>{{ $envSummary['panel']['name'] ?? 'VPS / Local' }}</strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Web Server / PHP</span>
                    <strong>{{ $envSummary['web_server'] ?? 'Unknown' }} · PHP {{ $envSummary['php_version'] ?? PHP_VERSION }}</strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">Document Root Mode</span>
                    @if($envSummary['serving_from_public'] ?? true)
                        <span class="badge bg-success">Serving from public/ (Recommended)</span>
                    @else
                        <span class="badge bg-warning text-dark">Root Fallback Active (.htaccess)</span>
                    @endif
                </div>
                <div class="col-sm-6">
                    <span class="text-muted d-block">HTTPS / Reverse Proxy</span>
                    <strong>{{ ($envSummary['https_detected'] ?? false) ? 'HTTPS Active' : 'HTTP' }}{{ ($envSummary['behind_proxy'] ?? false) ? ' (Behind Proxy)' : '' }}</strong>
                </div>
            </div>
            @if(!($envSummary['serving_from_public'] ?? true))
                <div class="alert alert-warning py-2 px-3 small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Requests are currently routed through the root fallback entrypoint. For best security in production, point your domain document root to <code>public/</code>.
                </div>
            @endif
        </div>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-hdd-rack me-1"></i>Control Panel Compatibility</h6>
            <div class="row g-2">
                @foreach(['cPanel / WHM', 'Plesk', 'DirectAdmin', 'CloudPanel', 'CyberPanel / LiteSpeed', 'aaPanel', 'HestiaCP', 'VPS / Dedicated'] as $panelName)
                    <div class="col-6 col-md-4">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-check-circle-fill text-success me-2"></i>
                            <small>{{ $panelName }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i>Before You Begin</h6>
            <ul class="small text-muted mb-0" style="padding-left: 1.2rem;">
                <li>Have your database host, database name, username, and password ready (for MySQL/MariaDB/PostgreSQL).</li>
                <li>Ensure PHP 8.2+ is selected in your hosting panel's PHP Selector.</li>
                <li>Writable <code>storage/</code>, <code>bootstrap/cache/</code>, and root <code>.env</code> path.</li>
            </ul>
        </div>
    </div>

    <a href="{{ route('install.requirements') }}" class="btn btn-primary w-100">
        <i class="bi bi-arrow-right me-1"></i>Check Server Requirements
    </a>

@endsection
