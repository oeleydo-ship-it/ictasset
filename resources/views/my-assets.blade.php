@extends('layouts.app')
@section('title', 'My Assets')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">My Assigned Assets</h5>
        <p class="text-muted mb-0">Assets currently assigned to your account</p>
    </div>

    @if($assignments->count())
        <div class="row g-3">
            @foreach($assignments as $a)
                <div class="col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <div class="rounded bg-light p-2"><i class="bi bi-laptop fs-4 text-primary"></i></div>
                                <div>
                                    <h6 class="mb-0 fw-bold">{{ $a->asset?->name ?? 'Deleted Asset' }}</h6>
                                    <small class="text-muted"><code>{{ $a->asset?->asset_code ?? '-' }}</code></small>
                                </div>
                            </div>
                            <div class="mb-2"><small class="text-muted">Category:</small> {{ $a->asset?->category?->name ?? '-' }}
                            </div>
                            <div class="mb-2"><small class="text-muted">Assigned:</small> {{ $a->assigned_date->format('M d, Y') }}
                            </div>
                            <div><small class="text-muted">Status:</small> <span
                                    class="badge bg-{{ $a->status_badge }}">{{ ucfirst($a->status) }}</span></div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-inbox text-muted fs-1 d-block mb-2"></i>
                <p class="text-muted mb-0">No assets are currently assigned to you.</p>
            </div>
        </div>
    @endif
@endsection