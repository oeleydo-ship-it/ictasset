@extends('layouts.app')
@section('title', 'Approved Requests')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Approved Requests</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('item-requests.index') }}">Requests</a></li>
                    <li class="breadcrumb-item active">Approved</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('item-requests.fulfillment') }}" class="btn btn-outline-info btn-sm">
            <i class="bi bi-box-seam me-1"></i>Fulfillment Queue
        </a>
    </div>

    @include('requests.partials.filters', ['filterAction' => route('item-requests.approved'), 'hideStatus' => true])

    @include('requests.partials.request-table', ['showRequester' => true])

@endsection
