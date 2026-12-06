@extends('layouts.app')
@section('title', 'Brand Details')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $brand->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('brands.index') }}">Brands</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()?->hasPermission('brands.edit'))
                <a href="{{ route('brands.edit', $brand) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            <a href="{{ route('brands.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['models'] }}</div><small class="text-muted">Models</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['assets'] }}</div><small class="text-muted">Assets</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['accessories'] }}</div><small class="text-muted">Accessories</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">${{ number_format($stats['total_asset_value'], 2) }}</div><small class="text-muted">Total Asset Value</small></div></div></div>
    </div>

    <div class="row g-3">
        {{-- Left Column --}}
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Brand Information</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-4">
                            <span class="text-muted d-block">Name</span>
                            <div class="d-flex align-items-center gap-2">
                                @if($brand->logo)
                                    <img src="{{ Storage::disk('public')->url($brand->logo) }}" alt="" style="max-height:32px" class="rounded">
                                @endif
                                <span>{{ $brand->name }}</span>
                            </div>
                        </div>
                        <div class="col-md-4"><span class="text-muted d-block">Code</span>{{ $brand->code ?: '-' }}</div>
                        <div class="col-md-4"><span class="text-muted d-block">Status</span><span class="badge bg-{{ $brand->status_badge }}">{{ ucfirst($brand->status) }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Country</span>{{ $brand->country ?: '-' }}</div>
                        <div class="col-md-4"><span class="text-muted d-block">Default Warranty</span>{{ $brand->default_warranty_months ? $brand->default_warranty_months . ' months' : '-' }}</div>
                        <div class="col-md-4"><span class="text-muted d-block">Website</span>@if($brand->website)<a href="{{ $brand->website }}" target="_blank">{{ $brand->website }}</a>@else - @endif</div>
                        <div class="col-md-4"><span class="text-muted d-block">Support Website</span>@if($brand->support_website)<a href="{{ $brand->support_website }}" target="_blank">{{ $brand->support_website }}</a>@else - @endif</div>
                        <div class="col-md-4"><span class="text-muted d-block">Support Email</span>{{ $brand->support_email ?: '-' }}</div>
                        <div class="col-md-4"><span class="text-muted d-block">Support Phone</span>{{ $brand->support_phone ?: '-' }}</div>
                        <div class="col-12"><span class="text-muted d-block">Description</span>{{ $brand->description ?: '-' }}</div>
                        <div class="col-12"><span class="text-muted d-block">Notes</span>{{ $brand->notes ?: '-' }}</div>
                    </div>
                </div>
            </div>

            {{-- Linked Models --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-cpu me-2 text-primary"></i>Models ({{ $counts['models'] }})</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Name</th><th>Category</th><th>Model Number</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($brand->assetModels as $model)
                                    <tr>
                                        <td>{{ $model->name }}</td>
                                        <td>{{ $model->category?->name ?? '-' }}</td>
                                        <td><code>{{ $model->model_number ?: '-' }}</code></td>
                                        <td><span class="badge bg-{{ $model->status_badge }}">{{ ucfirst($model->status) }}</span></td>
                                        <td class="text-end"><a href="{{ route('asset-models.show', $model) }}" class="btn btn-outline-secondary btn-sm">View</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No models linked.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Linked Assets --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-box-seam me-2 text-primary"></i>Assets ({{ $counts['assets'] }})</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Asset Code</th><th>Name</th><th>Category</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($brand->assets->take(20) as $asset)
                                    <tr>
                                        <td><code>{{ $asset->asset_code }}</code></td>
                                        <td>{{ $asset->name }}</td>
                                        <td>{{ $asset->category?->name ?? '-' }}</td>
                                        <td><span class="badge bg-info">{{ ucfirst($asset->status) }}</span></td>
                                        <td class="text-end"><a href="{{ route('assets.show', $asset) }}" class="btn btn-outline-secondary btn-sm">View</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center py-3 text-muted">No assets linked.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right Column --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-2 text-primary"></i>Asset Statistics</div>
                <div class="card-body small">
                    <div class="mb-2"><span class="text-muted d-block">Total Assets</span><strong>{{ $counts['assets'] }}</strong></div>
                    <div class="mb-2"><span class="text-muted d-block">Assigned</span><strong>{{ $stats['assigned_assets'] }}</strong></div>
                    <div class="mb-2"><span class="text-muted d-block">In Maintenance</span><strong>{{ $stats['maintenance_assets'] }}</strong></div>
                    <div class="mb-2"><span class="text-muted d-block">Retired</span><strong>{{ $stats['retired_assets'] }}</strong></div>
                    <div><span class="text-muted d-block">Total Value</span><strong>${{ number_format($stats['total_asset_value'], 2) }}</strong></div>
                </div>
            </div>

            @if($brand->accessories->count())
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-headset me-2 text-primary"></i>Accessories ({{ $brand->accessories->count() }})</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Name</th><th>SKU</th></tr></thead>
                            <tbody>
                                @foreach($brand->accessories->take(10) as $acc)
                                    <tr><td>{{ $acc->name }}</td><td><code>{{ $acc->sku ?: '-' }}</code></td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
@endsection
