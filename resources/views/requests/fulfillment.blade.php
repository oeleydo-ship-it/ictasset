@extends('layouts.app')
@section('title', 'Fulfillment Queue')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Fulfillment Queue</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('item-requests.index') }}">Requests</a></li>
                    <li class="breadcrumb-item active">Fulfillment</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('item-requests.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>All Requests
        </a>
    </div>

    @include('requests.partials.filters', ['filterAction' => route('item-requests.fulfillment'), 'hideStatus' => true])

    @include('requests.partials.request-table', ['showRequester' => true])

@endsection
