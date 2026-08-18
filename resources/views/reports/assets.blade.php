@extends('layouts.app')
@section('title', 'Asset Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Asset Report</h5>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'assets'])</div>
    </div>
    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Status</th>
                        <th>Condition</th>
                        <th>Cost</th>
                        <th>Location</th>
                        <th>Department</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($assets as $a)
                        <tr>
                            <td><code>{{ $a->asset_code }}</code></td>
                            <td>{{ $a->name }}</td>
                            <td>{{ $a->category?->name ?? '-' }}</td>
                            <td>{{ $a->brand?->name ?? '-' }}</td>
                            <td><span class="badge bg-{{ $a->status_badge }}">{{ ucfirst($a->status) }}</span></td>
                            <td><span class="badge bg-{{ $a->condition_badge }}">{{ ucfirst($a->condition) }}</span></td>
                            <td>${{ number_format($a->purchase_cost, 2) }}</td>
                            <td>{{ $a->location?->full_location ?? $a->location?->name ?? '-' }}</td>
                            <td>{{ $a->department?->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2">Total: {{ $assets->count() }} assets | Generated: {{ now()->format('M d, Y H:i') }}</p>
@endsection