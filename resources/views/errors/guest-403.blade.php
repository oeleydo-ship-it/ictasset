@extends('errors.minimal')
@section('title', 'Access Denied')
@section('body')

<div class="text-center" style="max-width: 520px;">
    <div class="mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
             style="width: 100px; height: 100px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);">
            <i class="bi bi-shield-lock-fill" style="font-size: 2.8rem; color: var(--danger);"></i>
        </div>
    </div>
    <h2 class="fw-bold mb-2" style="color: var(--dark);">Access Denied</h2>
    <p class="text-muted mb-4">You do not have permission to access this page. Please sign in or contact your administrator.</p>
    <div class="mb-4">
        <span class="badge rounded-pill px-3 py-2" style="background-color: #fee2e2; color: var(--danger); font-size: 0.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 403 — Forbidden
        </span>
    </div>
    <a href="{{ route('login') }}" class="btn btn-primary px-4"><i class="bi bi-box-arrow-in-right me-1"></i> Sign In</a>
</div>

@endsection
