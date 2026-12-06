@extends('layouts.app')
@section('title', 'Category Details')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $category->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Categories</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()?->hasPermission('categories.edit'))
                <a href="{{ route('categories.edit', $category) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            <a href="{{ route('categories.index') }}" class="btn btn-light btn-sm">Back</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['children'] }}</div><small class="text-muted">Children</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['assets'] }}</div><small class="text-muted">Assets</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['accessories'] }}</div><small class="text-muted">Accessories</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['consumables'] }}</div><small class="text-muted">Consumables</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['components'] }}</div><small class="text-muted">Components</small></div></div></div>
        <div class="col-md-2 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['software'] }}</div><small class="text-muted">Software</small></div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Category Information</div>
                <div class="card-body">
                    <div class="row g-3 small">
                        <div class="col-md-4"><span class="text-muted d-block">Name</span><span>{{ $category->name }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Code</span><span>{{ $category->code ?: '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Type</span><span>{{ ucfirst($category->type) }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Parent</span><span>{{ $category->parent?->name ?? '-' }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Status</span><span class="badge bg-{{ $category->status_badge }}">{{ ucfirst($category->status) }}</span></div>
                        <div class="col-md-4"><span class="text-muted d-block">Sort Order</span><span>{{ $category->sort_order }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">Icon</span><span>{{ $category->icon ?: '-' }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">Color</span><span>{{ $category->color ?: '-' }}</span></div>
                        <div class="col-12"><span class="text-muted d-block">Description</span><span>{{ $category->description ?: '-' }}</span></div>
                        <div class="col-12"><span class="text-muted d-block">Notes</span><span>{{ $category->notes ?: '-' }}</span></div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-diagram-3 me-2 text-primary"></i>Child Categories</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0">
                            <thead><tr><th>Name</th><th>Code</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @forelse($category->children as $child)
                                    <tr>
                                        <td>{{ $child->name }}</td>
                                        <td><code>{{ $child->code ?: '-' }}</code></td>
                                        <td><span class="badge bg-{{ $child->status_badge }}">{{ ucfirst($child->status) }}</span></td>
                                        <td class="text-end"><a href="{{ route('categories.show', $child) }}" class="btn btn-outline-secondary btn-sm">View</a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center py-3 text-muted">No child categories.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Default Settings</div>
                <div class="card-body small">
                    <div class="mb-2"><span class="text-muted d-block">Default Warranty</span>{{ $category->default_warranty_months ? $category->default_warranty_months . ' months' : '-' }}</div>
                    <div class="mb-2"><span class="text-muted d-block">Useful Life</span>{{ $category->default_useful_life_years ? $category->default_useful_life_years . ' years' : '-' }}</div>
                    <div class="mb-2"><span class="text-muted d-block">Depreciation Rate</span>{{ $category->default_depreciation_rate !== null ? $category->default_depreciation_rate . '%' : '-' }}</div>
                    <div><span class="text-muted d-block">Maintenance Interval</span>{{ $category->default_maintenance_interval_days ? $category->default_maintenance_interval_days . ' days' : '-' }}</div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-shield-check me-2 text-primary"></i>Rules</div>
                <div class="card-body small">
                    <div class="mb-2">Requires Serial: <strong>{{ $category->requires_serial ? 'Yes' : 'No' }}</strong></div>
                    <div class="mb-2">Requires Asset Code: <strong>{{ $category->requires_asset_code ? 'Yes' : 'No' }}</strong></div>
                    <div class="mb-2">Requires Purchase Date: <strong>{{ $category->requires_purchase_date ? 'Yes' : 'No' }}</strong></div>
                    <div class="mb-2">Requires Warranty: <strong>{{ $category->requires_warranty ? 'Yes' : 'No' }}</strong></div>
                    <div class="mb-2">Allow Assignment: <strong>{{ $category->allow_assignment ? 'Yes' : 'No' }}</strong></div>
                    <div>Allow Depreciation: <strong>{{ $category->allow_depreciation ? 'Yes' : 'No' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Assets / Accessories / Consumables</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Type</th><th>Name</th><th>Reference</th></tr></thead>
                            <tbody>
                                @php
                                    $leftItems = collect()
                                        ->merge($category->assets->map(fn($item) => ['type' => 'Asset', 'name' => $item->name, 'ref' => $item->asset_code ?: '-']))
                                        ->merge($category->accessories->map(fn($item) => ['type' => 'Accessory', 'name' => $item->name, 'ref' => $item->sku ?: '-']))
                                        ->merge($category->consumables->map(fn($item) => ['type' => 'Consumable', 'name' => $item->name, 'ref' => $item->sku ?: '-']));
                                @endphp
                                @forelse($leftItems as $item)
                                    <tr><td>{{ $item['type'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['ref'] }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-3 text-muted">No linked records.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Components / Software</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table mb-0 table-sm">
                            <thead><tr><th>Type</th><th>Name</th><th>Reference</th></tr></thead>
                            <tbody>
                                @php
                                    $rightItems = collect()
                                        ->merge($category->components->map(fn($item) => ['type' => 'Component', 'name' => $item->name, 'ref' => $item->sku ?: '-']))
                                        ->merge($category->softwareLicenses->map(fn($item) => ['type' => 'Software', 'name' => $item->name, 'ref' => $item->publisher ?: '-']));
                                @endphp
                                @forelse($rightItems as $item)
                                    <tr><td>{{ $item['type'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['ref'] }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-3 text-muted">No linked records.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
