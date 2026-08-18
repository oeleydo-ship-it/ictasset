@extends('layouts.app')
@section('title', 'Billing')
@section('content')
    <h5 class="fw-bold mb-3">Workspace billing</h5>
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h6>Current plan</h6>
                    @if($subscription)
                        <p class="mb-1 fw-semibold">{{ $subscription->plan?->name }}</p>
                        <p class="small text-muted mb-0">{{ ucfirst($subscription->status) }} · {{ $subscription->billing_cycle }}</p>
                    @else
                        <p class="text-muted mb-0">No active subscription.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <h6>Workspace</h6>
                    <p class="mb-0">{{ $workspace->name }} · <span class="badge bg-{{ $workspace->status_badge }}">{{ $workspace->status }}</span></p>
                </div>
            </div>
        </div>
    </div>

    <h6 class="fw-bold">Change plan</h6>
    <div class="row g-3 mb-4">
        @foreach($plans as $plan)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h6>{{ $plan->name }}</h6>
                        <p>{{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }}/mo</p>
                        <form method="POST" action="{{ route('billing.subscribe') }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <select name="billing_cycle" class="form-select form-select-sm mb-2">
                                <option value="monthly">Monthly</option>
                                <option value="yearly">Yearly ({{ $plan->currency }} {{ number_format($plan->price_yearly, 2) }})</option>
                            </select>
                            <input name="coupon_code" class="form-control form-control-sm mb-2" placeholder="Coupon">
                            <select name="gateway" class="form-select form-select-sm mb-2">
                                <option value="manual">Manual / offline</option>
                                @foreach($gateways as $gateway)
                                    <option value="{{ $gateway->slug }}">{{ $gateway->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary btn-sm w-100">Subscribe</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <h6 class="fw-bold">Invoices</h6>
    <div class="card table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Number</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td>{{ $invoice->number }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</td>
                        <td><span class="badge bg-{{ $invoice->status_badge }}">{{ $invoice->status }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-muted text-center py-3">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
