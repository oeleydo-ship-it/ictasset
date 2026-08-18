@extends('layouts.app')
@section('title', 'Page Not Found')
@section('content')

<div class="d-flex align-items-center justify-content-center" style="min-height: calc(100vh - 180px);">
    <div class="text-center" style="max-width: 520px;">

        <div class="mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
                 style="width: 100px; height: 100px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);">
                <i class="bi bi-search" style="font-size: 2.8rem; color: var(--info, #4895ef);"></i>
            </div>
        </div>

        <h2 class="fw-bold mb-2" style="color: var(--dark, #1d3557);">Page Not Found</h2>
        <p class="text-muted mb-1" style="font-size: 1.05rem;">
            The page you are looking for doesn't exist or has been moved.
        </p>
        <p class="text-muted mb-4" style="font-size: 0.9rem;">
            Please check the URL or navigate using the sidebar menu.
        </p>

        <div class="mb-4">
            <span class="badge rounded-pill px-3 py-2" style="background-color: #dbeafe; color: #1e40af; font-size: 0.85rem;">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 404 — Not Found
            </span>
        </div>

        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <a href="javascript:history.back()" class="btn btn-outline-secondary px-4">
                <i class="bi bi-arrow-left me-1"></i> Go Back
            </a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary px-4">
                <i class="bi bi-house-door me-1"></i> Return to Dashboard
            </a>
        </div>

    </div>
</div>

@endsection
