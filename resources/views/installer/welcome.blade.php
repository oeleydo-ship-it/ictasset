@extends('installer.layout')
@section('title', 'Welcome')
@section('step-title', 'Step 1 of 5 — Welcome')
@section('step1-class', 'active')
@section('content')

    <div class="text-center mb-4">
        <i class="bi bi-box-seam-fill text-primary" style="font-size: 3rem;"></i>
        <h4 class="fw-bold mt-3">Welcome to the Installer</h4>
        <p class="text-muted">This wizard will guide you through the installation process.<br>Make sure you have your database credentials ready.</p>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-info-circle me-1"></i>Before you begin</h6>
            <ul class="small text-muted mb-0" style="padding-left: 1.2rem;">
                <li>PHP 8.2+ with required extensions</li>
                <li>MySQL 8.0+ / MariaDB 10.6+ or SQLite 3</li>
                <li>Writable <code>storage/</code> and <code>bootstrap/cache/</code> directories</li>
                <li>A database already created (for MySQL/PostgreSQL)</li>
            </ul>
        </div>
    </div>

    <div class="card bg-light border-0 mb-4">
        <div class="card-body py-3">
            <h6 class="fw-semibold mb-2"><i class="bi bi-hdd-rack me-1"></i>Hosting Compatibility</h6>
            <div class="row g-2">
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <small>CloudPanel</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <small>cPanel / WHM</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <small>Plesk</small>
                    </div>
                </div>
                <div class="col-6">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <small>VPS / Dedicated</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <a href="{{ route('install.requirements') }}" class="btn btn-primary w-100">
        <i class="bi bi-arrow-right me-1"></i>Start Installation
    </a>

@endsection
