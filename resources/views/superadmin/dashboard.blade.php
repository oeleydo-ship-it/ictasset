@extends('layouts.superadmin')
@section('title', 'Superadmin')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Platform overview</h5>
        <p class="text-muted mb-0">Workspaces, users, subscriptions, and revenue at a glance.</p>
    </div>

    @php $cur = $currency ?? 'USD'; @endphp
    <div class="row g-3 mb-4">
        @foreach([
            ['Workspaces', $stats['workspaces'], 'primary'],
            ['Active', $stats['active_workspaces'], 'success'],
            ['Trials (Expiring 7d: '.($stats['expiring_trials'] ?? 0).')', $stats['trial_workspaces'], 'info'],
            ['Users', $stats['users'], 'dark'],
            ['Monthly MRR', $cur.' '.number_format((float) $stats['mrr'], 2), 'warning'],
            ['Paid invoices', $cur.' '.number_format((float) $stats['paid_invoices'], 2), 'success'],
        ] as [$label, $value, $color])
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card text-center h-100">
                    <div class="card-body p-3">
                        <div class="fw-bold fs-5 text-{{ $color }}">{{ $value }}</div>
                        <small class="text-muted">{{ $label }}</small>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Recent workspaces</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Name</th><th>Owner</th><th>Plan</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($recentWorkspaces as $workspace)
                                <tr>
                                    <td><a href="{{ route('superadmin.workspaces.show', $workspace) }}">{{ $workspace->name }}</a></td>
                                    <td>{{ $workspace->owner?->name ?? '—' }}</td>
                                    <td>{{ $workspace->activePlan()?->name ?? '—' }}</td>
                                    <td><span class="badge bg-{{ $workspace->status_badge }}">{{ ucfirst($workspace->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted text-center py-3">No workspaces yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Recent invoices</div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Number</th><th>Workspace</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($recentInvoices as $invoice)
                                <tr>
                                    <td><a href="{{ route('superadmin.invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                    <td>{{ $invoice->workspace?->name }}</td>
                                    <td>{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                    <td><span class="badge bg-{{ $invoice->status_badge }}">{{ ucfirst($invoice->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-muted text-center py-3">No invoices yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
