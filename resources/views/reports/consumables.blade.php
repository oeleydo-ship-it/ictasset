@extends('layouts.app')
@section('title', 'Consumables Stock Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Consumables Stock Report</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports</a></li>
                    <li class="breadcrumb-item active">Consumables</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'consumables'])</div>
    </div>

    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <select name="stock_status" class="form-select form-select-sm">
                        <option value="">All Stock Status</option>
                        <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>
                <div class="col-auto">
                    <button class="btn btn-dark btn-sm">Filter</button>
                    <a href="{{ route('reports.consumables') }}" class="btn btn-light btn-sm ms-1">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Location</th>
                        <th>Available</th>
                        <th>Total</th>
                        <th>Min Level</th>
                        <th>Unit Price</th>
                        <th>Stock Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalValue = 0; @endphp
                    @foreach($consumables as $c)
                        @php $totalValue += $c->available_quantity * $c->unit_price; @endphp
                        <tr>
                            <td><a href="{{ route('consumables.show', $c) }}">{{ $c->name }}</a></td>
                            <td>{{ $c->category?->name ?? '-' }}</td>
                            <td>{{ $c->location?->full_location ?? $c->location?->name ?? '-' }}</td>
                            <td class="fw-bold">{{ $c->available_quantity }}</td>
                            <td>{{ $c->total_quantity }}</td>
                            <td>{{ $c->min_stock_level }}</td>
                            <td>${{ number_format($c->unit_price, 2) }}</td>
                            <td>${{ number_format($c->available_quantity * $c->unit_price, 2) }}</td>
                            <td>
                                @if($c->available_quantity == 0)
                                    <span class="badge bg-dark">Out of Stock</span>
                                @elseif($c->is_low_stock)
                                    <span class="badge bg-warning">Low Stock</span>
                                @else
                                    <span class="badge bg-success">In Stock</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="7" class="text-end">Total Stock Value:</td>
                        <td>${{ number_format($totalValue, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2">Total: {{ $consumables->count() }} consumables | Generated: {{ now()->format('M d, Y H:i') }}</p>
@endsection
