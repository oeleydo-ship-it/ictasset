@extends('errors.minimal')
@section('title', 'Unauthorized')
@section('body')

<div class="text-center" style="max-width: 520px;">

    <div class="mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle"
             style="width: 100px; height: 100px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);">
            <i class="bi bi-person-lock" style="font-size: 2.8rem; color: #ff9f1c;"></i>
        </div>
    </div>

    <h2 class="fw-bold mb-2" style="color: #1d3557;">Unauthorized</h2>
    <p class="text-muted mb-1" style="font-size: 1.05rem;">
        You need to be logged in to access this page.
    </p>
    <p class="text-muted mb-4" style="font-size: 0.9rem;">
        Please sign in with your credentials to continue.
    </p>

    <div class="mb-4">
        <span class="badge rounded-pill px-3 py-2" style="background-color: #fef3c7; color: #b45309; font-size: 0.85rem;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> Error 401 — Unauthorized
        </span>
    </div>

    <div class="d-flex justify-content-center gap-2 flex-wrap">
        <a href="{{ route('login') }}" class="btn btn-primary px-4">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </a>
    </div>

</div>

@endsection
