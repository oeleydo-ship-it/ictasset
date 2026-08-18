@extends('layouts.superadmin')
@section('title', 'Plans')
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold mb-0">Subscription plans</h5>
        <a href="{{ route('superadmin.plans.create') }}" class="btn btn-primary btn-sm">New plan</a>
    </div>
    <div class="row g-3">
        @forelse($plans as $plan)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <h6 class="fw-bold">{{ $plan->name }}</h6>
                            @if($plan->is_featured)<span class="badge bg-primary">Featured</span>@endif
                        </div>
                        <p class="text-muted small">{{ $plan->description }}</p>
                        <p class="mb-1 fw-semibold">{{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }}/mo</p>
                        <p class="small text-muted">{{ $plan->currency }} {{ number_format($plan->price_yearly, 2) }}/yr · {{ $plan->subscriptions_count }} subs</p>
                        <a href="{{ route('superadmin.plans.edit', $plan) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">No plans yet.</p>
        @endforelse
    </div>
@endsection
