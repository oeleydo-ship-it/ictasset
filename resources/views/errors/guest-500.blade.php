@extends('errors.minimal')
@section('title', 'Server Error')
@section('body')

<div class="text-center" style="max-width: 520px;">
    <div class="mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
             style="width: 100px; height: 100px; background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);">
            <i class="bi bi-exclamation-octagon-fill" style="font-size: 2.8rem; color: var(--danger);"></i>
        </div>
    </div>
    <h2 class="fw-bold mb-2" style="color: var(--dark);">Something Went Wrong</h2>
    <p class="text-muted mb-4">An unexpected error occurred. Please try again later or contact your administrator.</p>
    <div class="mb-4">
        <span class="badge rounded-pill px-3 py-2" style="background-color: #fee2e2; color: var(--danger); font-size: 0.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 500 — Server Error
        </span>
    </div>
    <a href="{{ route('login') }}" class="btn btn-primary px-4"><i class="bi bi-box-arrow-in-right me-1"></i> Go to Home</a>
</div>

@endsection
