@extends('layouts.superadmin')
@section('title', $workspace->name)
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $workspace->name }}</h5>
            <span class="badge bg-{{ $workspace->status_badge }}">{{ ucfirst($workspace->status) }}</span>
            @if($workspace->trial_ends_at && $workspace->status === 'trial')
                <small class="text-muted ms-2">Trial ends {{ $workspace->trial_ends_at->format('M d, Y') }}</small>
            @endif
        </div>
        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('superadmin.workspaces.impersonate', $workspace) }}">
                @csrf
                <button class="btn btn-primary btn-sm"><i class="bi bi-eye me-1"></i>Open as owner</button>
            </form>
            <a href="{{ route('superadmin.workspaces.edit', $workspace) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
            <form method="POST" action="{{ route('superadmin.workspaces.status', $workspace) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="status" value="{{ $workspace->status === 'suspended' ? 'active' : 'suspended' }}">
                <button class="btn btn-sm {{ $workspace->status === 'suspended' ? 'btn-success' : 'btn-outline-danger' }}">
                    {{ $workspace->status === 'suspended' ? 'Activate' : 'Suspend' }}
                </button>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Details</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Company:</strong> {{ $workspace->company_name ?: '—' }}</p>
                    <p class="mb-1"><strong>Email:</strong> {{ $workspace->email ?: '—' }}</p>
                    <p class="mb-1"><strong>Owner:</strong> {{ $workspace->owner?->name }} ({{ $workspace->owner?->email }})</p>
                    <p class="mb-1"><strong>Current Plan:</strong> {{ $workspace->activePlan()?->name ?? 'None' }}</p>
                    <p class="mb-0"><strong>Users:</strong> {{ $workspace->users->count() }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Subscriptions</div>
                <div class="card-body">
                    @forelse($workspace->subscriptions as $subscription)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <div>
                                {{ $subscription->plan?->name }} · {{ $subscription->billing_cycle }}
                                @if($subscription->ends_at)
                                    <small class="text-muted d-block">Ends {{ $subscription->ends_at->format('M d, Y') }}</small>
                                @endif
                            </div>
                            <span class="badge bg-{{ $subscription->status_badge }}">{{ $subscription->status }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No subscriptions.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Quota Usage &amp; Overrides</div>
        <div class="card-body">
            <div class="row g-3">
                @foreach(($usage['resources'] ?? []) as $res)
                    <div class="col-md-4 col-sm-6">
                        <div class="d-flex justify-content-between small mb-1">
                            <span>{{ $res['label'] }}</span>
                            <span class="fw-semibold">{{ $res['used'] }}{{ $res['unit'] ? ' '.$res['unit'] : '' }} / {{ $res['limit'] !== null ? $res['limit'].($res['unit'] ? ' '.$res['unit'] : '') : 'Unlimited' }}</span>
                        </div>
                        @if($res['limit'] !== null)
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar {{ $res['percent'] >= 90 ? 'bg-danger' : 'bg-primary' }}" style="width: {{ $res['percent'] }}%"></div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header bg-white fw-semibold">Effective Feature Access</div>
        <div class="card-body">
            <div class="row g-2">
                @foreach(($features ?? []) as $meta)
                    <div class="col-md-4 col-sm-6">
                        <div class="d-flex justify-content-between align-items-center border rounded px-2 py-2 small">
                            <span>
                                <i class="bi {{ $meta['enabled'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} me-1"></i>
                                {{ $meta['label'] }}
                            </span>
                            <span class="badge text-bg-light border text-secondary">{{ ucfirst($meta['source']) }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header bg-white fw-semibold">Invoices</div>
        <div class="table-responsive">
            <table class="table mb-0 align-middle">
                <thead><tr><th>Number</th><th>Plan</th><th>Total</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    @forelse($workspace->invoices as $invoice)
                        <tr>
                            <td><a href="{{ route('superadmin.invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                            <td>{{ $invoice->plan?->name ?? '—' }}</td>
                            <td>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                            <td><span class="badge bg-{{ $invoice->status_badge }}">{{ $invoice->status }}</span></td>
                            <td class="small text-muted">{{ $invoice->created_at?->format('M d, Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('superadmin.invoices.show', $invoice) }}" class="btn btn-sm btn-outline-secondary">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No invoices for this workspace.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
