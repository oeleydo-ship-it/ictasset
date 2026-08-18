@extends('layouts.app')
@section('title', 'Department Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h5 class="fw-bold mb-1">Department Report</h5></div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'departments'])</div>
    </div>
    <div class="row g-3">
        @foreach($departments as $dept)
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h6 class="fw-semibold"><i class="bi bi-building me-2 text-primary"></i>{{ $dept->name }}</h6>
                        <p class="text-muted mb-2">Total Assets: <strong>{{ $dept->assets_count }}</strong></p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection