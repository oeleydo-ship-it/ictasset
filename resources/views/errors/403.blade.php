@extends('layouts.app')
@section('title', 'Access Denied')
@section('content')

<div class="d-flex align-items-center justify-content-center" style="min-height: calc(100vh - 180px);">
    <div class="text-center" style="max-width: 520px;">

        {{-- Shield Icon --}}
        <div class="mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                 style="width: 100px; height: 100px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);">
                <i class="bi bi-shield-lock-fill" style="font-size: 2.8rem; color: var(--danger, #e63946);"></i>
            </div>
        </div>

        {{-- Title --}}
        <h2 class="fw-bold mb-2" style="color: var(--dark, #1d3557);">Access Denied</h2>
        <p class="text-muted mb-1" style="font-size: 1.05rem;">
            You do not have permission to access this page or module.
        </p>
        <p class="text-muted mb-4" style="font-size: 0.9rem;">
            If you believe you should have access, please contact your system administrator.
        </p>

        {{-- Error Code Badge --}}
        <div class="mb-4">
            <span class="badge rounded-pill px-3 py-2" style="background-color: #fee2e2; color: var(--danger, #e63946); font-size: 0.85rem;">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 403 — Forbidden
            </span>
        </div>

        {{-- Action Buttons --}}
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">
                <i class="bi bi-arrow-left me-1"></i> Go Back
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary px-4">
                <i class="bi bi-house-door me-1"></i> Return to Dashboard
            </a>
        </div>

        {{-- Additional Help --}}
        <div class="mt-4 pt-3 border-top">
            <p class="text-muted small mb-0">
                <i class="bi bi-info-circle me-1"></i>
                Your current role may not include the required permissions for this section.
                An administrator can adjust your access from the
                <strong>Roles &amp; Permissions</strong> settings.
            </p>
        </div>

    </div>
</div>

@endsection
