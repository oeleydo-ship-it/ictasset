@extends('layouts.superadmin')
@section('title', $workspace->name)
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $workspace->name }}</h5>
            <span class="badge bg-{{ $workspace->status_badge }}">{{ ucfirst($workspace->status) }}</span>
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

    <div class="row g-3">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Details</div>
                <div class="card-body">
                    <p class="mb-1"><strong>Company:</strong> {{ $workspace->company_name ?: '—' }}</p>
                    <p class="mb-1"><strong>Email:</strong> {{ $workspace->email ?: '—' }}</p>
                    <p class="mb-1"><strong>Owner:</strong> {{ $workspace->owner?->name }} ({{ $workspace->owner?->email }})</p>
                    <p class="mb-0"><strong>Users:</strong> {{ $workspace->users->count() }}</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header bg-white fw-semibold">Subscriptions</div>
                <div class="card-body">
                    @forelse($workspace->subscriptions as $subscription)
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <div>{{ $subscription->plan?->name }} · {{ $subscription->billing_cycle }}</div>
                            <span class="badge bg-{{ $subscription->status_badge }}">{{ $subscription->status }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No subscriptions.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
