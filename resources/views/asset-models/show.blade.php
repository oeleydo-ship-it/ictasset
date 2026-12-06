@extends('layouts.app')
@section('title', 'Model Details')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $asset_model->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('asset-models.index') }}">Models</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()?->hasPermission('models.edit'))
                <a href="{{ route('asset-models.edit', $asset_model) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            <a href="{{ route('asset-models.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['assets'] }}</div><small class="text-muted">Total Assets</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-success">{{ $counts['available'] }}</div><small class="text-muted">Available</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-primary">{{ $counts['assigned'] }}</div><small class="text-muted">Assigned</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-warning">{{ $counts['maintenance'] }}</div><small class="text-muted">Maintenance</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-secondary">{{ $counts['retired'] }}</div><small class="text-muted">Retired</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">${{ number_format($stats['total_value'] ?? 0, 2) }}</div><small class="text-muted">Total Value</small></div></div></div>
    </div>

    <div class="row g-3">
        {{-- Left Column --}}
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Model Information</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-4"><span class="text-muted d-block">Name</span>{{ $asset_model->name }}</div>
                        <div class="col-md-4"><span class="text-muted d-block">Brand</span>
                            @if($asset_model->brand)
                                <a href="{{ route('brands.show', $asset_model->brand) }}">{{ $asset_model->brand->name }}</a>
                            @else - @endif
                        </div>
                        <div class="col-md-4"><span class="text-muted d-block">Category</span>{{ $asset_model->category?->name ?? '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">Model Number</span><code>{{ $asset_model->model_number ?: '-' }}</code></div>
                        <div class="col-md-3"><span class="text-muted d-block">Series</span>{{ $asset_model->series ?: '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">SKU</span>{{ $asset_model->sku ?: '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">Part Number</span>{{ $asset_model->part_number ?: '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">Release Year</span>{{ $asset_model->release_year ?: '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">End of Life</span>{{ $asset_model->end_of_life_date ? $asset_model->end_of_life_date->format('M d, Y') : '-' }}</div>
                        <div class="col-md-3"><span class="text-muted d-block">Status</span><span class="badge bg-{{ $asset_model->status_badge }}">{{ ucfirst($asset_model->status) }}</span></div>
                        <div class="col-12"><span class="text-muted d-block">Description</span>{{ $asset_model->description ?: '-' }}</div>
                    </div>
                </div>
            </div>

            @if($asset_model->specification_summary)
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-cpu me-2 text-primary"></i>Specifications</div>
                <div class="card-body">
                    <div class="small" style="white-space:pre-line">{{ $asset_model->specification_summary }}</div>
                </div>
            </div>
            @endif

            {{-- Linked Assets --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-box-seam me-2 text-primary"></i>Assets ({{ $counts['assets'] }})</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Asset Code</th><th>Name</th><th>Location</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($asset_model->assets->take(25) as $asset)
                                    <tr>
                                        <td><code>{{ $asset->asset_code }}</code></td>
                                        <td>{{ $asset->name }}</td>
                                        <td>{{ $asset->location?->name ?? '-' }}</td>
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
            @if($asset_model->image)
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-image me-2 text-primary"></i>Image</div>
                <div class="card-body text-center">
                    <img src="{{ Storage::disk('public')->url($asset_model->image) }}" alt="{{ $asset_model->name }}" class="img-fluid rounded" style="max-height:200px">
                </div>
            </div>
            @endif

            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Default Settings</div>
                <div class="card-body small">
                    <div class="mb-2"><span class="text-muted d-block">Default Warranty</span>{{ $asset_model->default_warranty_months ? $asset_model->default_warranty_months . ' months' : '-' }}</div>
                    <div class="mb-2"><span class="text-muted d-block">Useful Life</span>{{ $asset_model->useful_life_years ? $asset_model->useful_life_years . ' years' : '-' }}</div>
                    <div class="mb-2"><span class="text-muted d-block">Depreciation Rate</span>{{ $asset_model->default_depreciation_rate !== null ? $asset_model->default_depreciation_rate . '%' : '-' }}</div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-bar-chart me-2 text-primary"></i>Statistics</div>
                <div class="card-body small">
                    <div class="mb-2"><span class="text-muted d-block">Total Value</span><strong>${{ number_format($stats['total_value'] ?? 0, 2) }}</strong></div>
                    <div class="mb-2"><span class="text-muted d-block">Average Value</span><strong>${{ number_format($stats['avg_value'] ?? 0, 2) }}</strong></div>
                </div>
            </div>

            @if($asset_model->datasheet)
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-file-earmark me-2 text-primary"></i>Datasheet</div>
                <div class="card-body">
                    <a href="{{ Storage::disk('public')->url($asset_model->datasheet) }}" target="_blank" class="btn btn-outline-primary btn-sm w-100"><i class="bi bi-download me-1"></i>Download Datasheet</a>
                </div>
            </div>
            @endif

            @if($asset_model->notes)
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-journal-text me-2 text-primary"></i>Notes</div>
                <div class="card-body small">{{ $asset_model->notes }}</div>
            </div>
            @endif
        </div>
    </div>
@endsection
