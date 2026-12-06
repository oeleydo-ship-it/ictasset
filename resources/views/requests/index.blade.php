@extends('layouts.app')
@section('title', 'All Requests')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">All Requests</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Requests</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->hasAnyPermission(['requests.view_all', 'requests.approve']))
                <a href="{{ route('item-requests.pending') }}" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-hourglass-split me-1"></i>Pending ({{ $summary['pending_approvals'] }})
                </a>
            @endif
            @if(auth()->user()->hasAnyPermission(['requests.view_all', 'requests.fulfill']))
                <a href="{{ route('item-requests.fulfillment') }}" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-box-seam me-1"></i>Fulfillment Queue
                </a>
            @endif
            @if(auth()->user()->hasPermission('requests.create'))
                <a href="{{ route('item-requests.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>New Request
                </a>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total_open'] }}</div><small class="text-muted">Open</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-warning">{{ $summary['pending_approvals'] }}</div><small class="text-muted">Pending</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['approved'] }}</div><small class="text-muted">Approved</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $summary['fulfilled_month'] }}</div><small class="text-muted">Fulfilled (Month)</small>
            </div></div>
        </div>
        <div class="col-6 col-lg">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-danger">{{ $summary['urgent'] }}</div><small class="text-muted">Urgent</small>
            </div></div>
        </div>
    </div>

    @include('requests.partials.filters', ['filterAction' => route('item-requests.index')])

    @include('requests.partials.request-table', ['showRequester' => true])

@endsection
