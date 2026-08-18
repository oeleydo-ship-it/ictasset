@extends('errors.minimal')
@section('title', 'Page Not Found')
@section('body')

<div class="text-center" style="max-width: 520px;">
    <div class="mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
             style="width: 100px; height: 100px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);">
            <i class="bi bi-search" style="font-size: 2.8rem; color: #4895ef;"></i>
        </div>
    </div>
    <h2 class="fw-bold mb-2" style="color: var(--dark);">Page Not Found</h2>
    <p class="text-muted mb-4">The page you are looking for doesn't exist or has been moved.</p>
    <div class="mb-4">
        <span class="badge rounded-pill px-3 py-2" style="background-color: #dbeafe; color: #1e40af; font-size: 0.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 404 — Not Found
        </span>
    </div>
    <a href="{{ route('login') }}" class="btn btn-primary px-4"><i class="bi bi-box-arrow-in-right me-1"></i> Sign In</a>
</div>

@endsection
