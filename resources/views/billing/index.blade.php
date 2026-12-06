@extends('layouts.app')
@section('title', 'Billing & Plan Quotas')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Workspace Billing &amp; Plan Quotas</h5>
            <p class="text-muted small mb-0">Manage your subscription, monitor workspace resource quotas, and download invoices.</p>
        </div>
        @if($subscription && $workspace->status !== 'cancelled')
            <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('Cancel your active workspace subscription?');">
                @csrf
                <button type="submit" class="btn btn-outline-danger btn-sm">Cancel Subscription</button>
            </form>
        @endif
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="text-muted text-uppercase small mb-1">Current Plan</h6>
                            <h5 class="fw-bold mb-0">{{ $subscription?->plan?->name ?? 'No Active Plan' }}</h5>
                        </div>
                        <span class="badge bg-{{ $workspace->status_badge }}">{{ ucfirst($workspace->status) }}</span>
                    </div>

                    @if($subscription)
                        <p class="small text-muted mb-2">
                            Status: <span class="badge bg-{{ $subscription->status_badge }}">{{ ucfirst($subscription->status) }}</span>
                            · Cycle: <strong>{{ ucfirst($subscription->billing_cycle) }}</strong>
                        </p>
                        @if($workspace->status === 'trial' && $workspace->trial_ends_at)
                            <p class="small mb-1"><i class="bi bi-hourglass-split me-1 text-info"></i>Trial ends: <strong>{{ $workspace->trial_ends_at->format('M d, Y H:i') }}</strong></p>
                        @endif
                        @if($subscription->ends_at && !($subscription->plan?->is_free))
                            <p class="small mb-1"><i class="bi bi-calendar-check me-1 text-primary"></i>Period ends: <strong>{{ $subscription->ends_at->format('M d, Y') }}</strong></p>
                        @endif
                        @if($graceEndsAt && $subscription->status === 'past_due')
                            <p class="small text-danger mb-0"><i class="bi bi-exclamation-triangle me-1"></i>Grace period ends: <strong>{{ $graceEndsAt->format('M d, Y') }}</strong></p>
                        @endif
                    @else
                        <p class="text-muted mb-0">Choose a plan below to activate your workspace subscription.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase small mb-3">Resource Quotas — {{ $workspace->name }}</h6>
                    <div class="row g-3">
                        @foreach(($usage['resources'] ?? []) as $key => $res)
                            <div class="col-sm-6 col-md-4">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span>{{ $res['label'] }}</span>
                                    <span class="fw-semibold {{ $res['is_over_limit'] ? 'text-danger' : '' }}">
                                        {{ $res['used'] }}{{ $res['unit'] ? ' '.$res['unit'] : '' }} / {{ $res['limit'] !== null ? $res['limit'].($res['unit'] ? ' '.$res['unit'] : '') : 'Unlimited' }}
                                    </span>
                                </div>
                                @if($res['limit'] !== null)
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar {{ $res['percent'] >= 90 ? 'bg-danger' : ($res['percent'] >= 75 ? 'bg-warning' : 'bg-primary') }}" style="width: {{ $res['percent'] }}%"></div>
                                    </div>
                                @else
                                    <div class="small text-success">Unlimited</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if(isset($offlineGateway) && $offlineGateway->instructions)
        <div class="alert alert-info mb-4">
            <h6 class="fw-bold mb-1"><i class="bi bi-bank me-1"></i>Offline / Bank Transfer Instructions</h6>
            <div class="small mb-0">{{ $offlineGateway->instructions }}</div>
        </div>
    @endif

    <h6 class="fw-bold mb-3">Available Plans</h6>
    <div class="row g-3 mb-4">
        @foreach($plans as $plan)
            @php
                $isCurrent = $subscription && (int) $subscription->plan_id === (int) $plan->id && in_array($subscription->status, ['trialing', 'active', 'past_due'], true);
                $conflicts = $downgradeWarnings[$plan->id] ?? [];
            @endphp
            <div class="col-md-4">
                <div class="card h-100 {{ $isCurrent ? 'border-primary shadow-sm' : '' }}">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold mb-0">{{ $plan->name }}</h6>
                            @if($isCurrent)
                                <span class="badge bg-primary">Current Plan</span>
                            @elseif($plan->is_featured)
                                <span class="badge bg-info text-dark">Popular</span>
                            @endif
                        </div>
                        <p class="small text-muted mb-2">{{ $plan->description }}</p>
                        <div class="fs-5 fw-bold mb-2">
                            {{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }}<span class="fs-6 fw-normal text-muted">/mo</span>
                        </div>
                        <ul class="list-unstyled small mb-3 flex-grow-1">
                            <li><i class="bi bi-check2 text-success me-1"></i>{{ $plan->max_users ?? 'Unlimited' }} users · {{ $plan->max_assets ?? 'Unlimited' }} assets</li>
                            <li><i class="bi bi-check2 text-success me-1"></i>{{ $plan->max_employees ?? 'Unlimited' }} employees · {{ $plan->max_storage_mb ? $plan->max_storage_mb.' MB' : 'Unlimited' }} storage</li>
                            @foreach($plan->features ?? [] as $featureLine)
                                <li><i class="bi bi-check2 text-success me-1"></i>{{ $featureLine }}</li>
                            @endforeach
                        </ul>
                        @if($conflicts !== [])
                            <div class="alert alert-warning py-1 px-2 small mb-2">
                                Over limit for downgrade: {{ implode(', ', $conflicts) }}
                            </div>
                        @endif
                        <form method="POST" action="{{ route('billing.subscribe') }}" class="mt-auto billing-plan-form" data-plan-id="{{ $plan->id }}">
                            @csrf
                            <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                            <select name="billing_cycle" class="form-select form-select-sm mb-2">
                                <option value="monthly">Monthly ({{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }})</option>
                                <option value="yearly">Yearly ({{ $plan->currency }} {{ number_format($plan->price_yearly, 2) }})</option>
                            </select>
                            <div class="input-group input-group-sm mb-2">
                                <input name="coupon_code" class="form-control coupon-input" placeholder="Coupon code">
                                <button type="button" class="btn btn-outline-secondary btn-preview-coupon">Apply</button>
                            </div>
                            <div class="coupon-feedback small mb-2 d-none"></div>
                            <select name="gateway" class="form-select form-select-sm mb-2">
                                <option value="manual">Manual / Request Approval</option>
                                @foreach($gateways as $gateway)
                                    <option value="{{ $gateway->slug }}">{{ $gateway->name }}</option>
                                @endforeach
                            </select>
                            <button class="btn {{ $isCurrent ? 'btn-outline-primary' : 'btn-primary' }} btn-sm w-100" {{ $conflicts !== [] ? 'disabled' : '' }}>
                                {{ $isCurrent ? 'Renew / Change Cycle' : 'Subscribe / Switch' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Plan Feature Access</div>
        <div class="card-body">
            <div class="row g-2">
                @foreach($features as $key => $meta)
                    <div class="col-md-4 col-sm-6">
                        <div class="d-flex align-items-center justify-content-between border rounded px-2 py-2 small">
                            <span>
                                <i class="bi {{ $meta['enabled'] ? 'bi-check-circle-fill text-success' : 'bi-lock-fill text-muted' }} me-1"></i>
                                {{ $meta['label'] }}
                            </span>
                            @if($meta['source'] === 'override')
                                <span class="badge text-bg-light border text-secondary">Override</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <h6 class="fw-bold">Invoices</h6>
    <div class="card table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Number</th>
                    <th>Plan</th>
                    <th>Date</th>
                    <th>Discount</th>
                    <th>Total</th>
                    <th>Gateway</th>
                    <th>Status</th>
                    <th class="text-end">PDF</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="fw-semibold">{{ $invoice->number }}</td>
                        <td>{{ $invoice->plan?->name ?? '—' }}</td>
                        <td class="small text-muted">{{ $invoice->created_at?->format('M d, Y') }}</td>
                        <td>{{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</td>
                        <td class="fw-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                        <td>{{ ucfirst($invoice->gateway ?: 'manual') }}</td>
                        <td><span class="badge bg-{{ $invoice->status_badge }}">{{ ucfirst($invoice->status) }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('billing.invoices.pdf', $invoice) }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-file-earmark-pdf me-1"></i>PDF
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-muted text-center py-3">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.btn-preview-coupon').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const form = btn.closest('form');
                    const code = form.querySelector('.coupon-input').value.trim();
                    const cycle = form.querySelector('select[name="billing_cycle"]').value;
                    const planId = form.dataset.planId;
                    const feedback = form.querySelector('.coupon-feedback');
                    if (!code) {
                        feedback.className = 'coupon-feedback small mb-2 text-danger';
                        feedback.textContent = 'Enter a coupon code first.';
                        return;
                    }
                    fetch('{{ route('billing.coupon-preview') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({ coupon_code: code, plan_id: planId, billing_cycle: cycle })
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.valid) {
                            feedback.className = 'coupon-feedback small mb-2 text-success';
                            feedback.textContent = data.message + ' New total: ' + data.currency + ' ' + data.total;
                        } else {
                            feedback.className = 'coupon-feedback small mb-2 text-danger';
                            feedback.textContent = data.message || 'Invalid coupon.';
                        }
                    })
                    .catch(() => {
                        feedback.className = 'coupon-feedback small mb-2 text-danger';
                        feedback.textContent = 'Could not verify coupon.';
                    });
                });
            });
        });
    </script>
@endsection
