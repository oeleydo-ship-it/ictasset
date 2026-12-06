@extends('layouts.app')
@section('title', 'Administration')
@section('content')

    <div class="mb-3">
        <h5 class="fw-bold mb-1">Administration</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Administration</li>
            </ol>
        </nav>
    </div>

    <div class="row g-3">
        {{-- Users --}}
        <div class="col-md-4">
            <a href="{{ route('admin.users.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#4361ee,#6c83f5);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-people"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Users</h6>
                        <small class="text-muted">Create, edit, activate, deactivate, and manage user accounts</small>
                    </div>
                </div>
            </a>
        </div>

        {{-- Roles & Permissions --}}
        <div class="col-md-4">
            <a href="{{ route('admin.roles.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#ff9f1c,#f77f00);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Roles & Permissions</h6>
                        <small class="text-muted">Create roles, assign permissions, manage fine-grained RBAC</small>
                    </div>
                </div>
            </a>
        </div>

        {{-- Teams --}}
        <div class="col-md-4">
            <a href="{{ route('admin.teams.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#2ec4b6,#20a39e);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Teams</h6>
                        <small class="text-muted">Manage teams, assign members, set leaders and departments</small>
                    </div>
                </div>
            </a>
        </div>

        {{-- Profile --}}
        <div class="col-md-4">
            <a href="{{ route('profile.show') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#4895ef,#4cc9f0);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-person-circle"></i>
                        </div>
                        <h6 class="fw-bold text-dark">My Profile</h6>
                        <small class="text-muted">View and edit your profile, change password, upload avatar</small>
                    </div>
                </div>
            </a>
        </div>

        {{-- General Settings --}}
        <div class="col-md-4">
            <a href="{{ route('settings.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#6c757d,#495057);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-gear"></i>
                        </div>
                        <h6 class="fw-bold text-dark">General Settings</h6>
                        <small class="text-muted">System configuration, branding, and custom fields</small>
                    </div>
                </div>
            </a>
        </div>

        {{-- Audit Logs --}}
        <div class="col-md-4">
            <a href="{{ route('audit-logs.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#e63946,#d62828);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-clipboard-data"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Audit Logs</h6>
                        <small class="text-muted">View system audit trail and activity history</small>
                    </div>
                </div>
            </a>
        </div>

        @if(\App\Models\PlatformSetting::isSaas())
        {{-- Billing --}}
        <div class="col-md-4">
            <a href="{{ route('billing.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#2a9d8f,#21867a);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-credit-card"></i>
                        </div>
                        <h6 class="fw-bold text-dark">Billing & Subscription</h6>
                        <small class="text-muted">Manage workspace plan, usage limits, and invoices</small>
                    </div>
                </div>
            </a>
        </div>
        @endif

        @if(\App\Models\PlatformSetting::isSingleCompany() || auth()->user()->isPlatformAdmin())
        {{-- System Updates --}}
        <div class="col-md-4">
            <a href="{{ route('admin.updates.index') }}" class="text-decoration-none">
                <div class="card h-100">
                    <div class="card-body text-center py-4">
                        <div style="width:56px;height:56px;background:linear-gradient(135deg,#3a0ca3,#7209b7);border-radius:14px;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-size:24px;" class="mb-3">
                            <i class="bi bi-cloud-arrow-down"></i>
                        </div>
                        <h6 class="fw-bold text-dark">System Updates</h6>
                        <small class="text-muted">Check for updates, manage signed releases, and rollbacks</small>
                    </div>
                </div>
            </a>
        </div>
        @endif
    </div>

@endsection
