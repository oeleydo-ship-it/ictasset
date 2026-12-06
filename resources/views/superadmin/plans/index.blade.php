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
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <h6 class="fw-bold mb-0">{{ $plan->name }}</h6>
                            <div class="d-flex gap-1">
                                @if($plan->is_featured)<span class="badge bg-primary">Featured</span>@endif
                                <span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                            </div>
                        </div>
                        <p class="text-muted small mb-2">{{ $plan->description }}</p>
                        <p class="mb-1 fw-semibold">{{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }}/mo · {{ $plan->currency }} {{ number_format($plan->price_yearly, 2) }}/yr</p>
                        <p class="small text-muted mb-2">
                            Trial: {{ $plan->trial_days }}d · Grace: {{ $plan->grace_period_days ?? 7 }}d · {{ $plan->subscriptions_count }} subs
                        </p>
                        <div class="small text-muted mb-3 flex-grow-1">
                            Users: <strong>{{ $plan->max_users ?? '∞' }}</strong> ·
                            Assets: <strong>{{ $plan->max_assets ?? '∞' }}</strong> ·
                            Employees: <strong>{{ $plan->max_employees ?? '∞' }}</strong> ·
                            Storage: <strong>{{ $plan->max_storage_mb ? $plan->max_storage_mb.' MB' : '∞' }}</strong>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('superadmin.plans.edit', $plan) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                            @if($plan->subscriptions_count === 0)
                                <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}" onsubmit="return confirm('Delete this plan?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <p class="text-muted">No plans yet.</p>
        @endforelse
    </div>
@endsection
