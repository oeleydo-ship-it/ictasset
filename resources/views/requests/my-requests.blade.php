@extends('layouts.app')
@section('title', 'My Requests')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">My Requests</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">My Requests</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()->hasPermission('requests.create'))
            <a href="{{ route('item-requests.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>New Request
            </a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div><small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-warning">{{ $summary['open'] }}</div><small class="text-muted">Open</small>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['approved'] }}</div><small class="text-muted">Approved</small>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $summary['fulfilled'] }}</div><small class="text-muted">Fulfilled</small>
            </div></div>
        </div>
    </div>

    @include('requests.partials.filters', ['filterAction' => route('item-requests.my-requests')])

    @include('requests.partials.request-table', ['showRequester' => false])

@endsection
