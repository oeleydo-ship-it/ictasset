@extends('layouts.app')
@section('title', 'Components')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Components</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Components</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('components.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('components.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('components.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()?->hasPermission('components.create'))
                <a href="{{ route('components.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Add Component
                </a>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div>
                <small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['available'] }}</div>
                <small class="text-muted">Available</small>
            </div></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-warning">{{ $summary['low_stock'] }}</div>
                <small class="text-muted">Low Stock</small>
            </div></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-danger">{{ $summary['out'] }}</div>
                <small class="text-muted">Out of Stock</small>
            </div></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $summary['installed'] }}</div>
                <small class="text-muted">Installed</small>
            </div></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-5 text-dark">${{ number_format($summary['value'], 0) }}</div>
                <small class="text-muted">Total Value</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('components.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                        placeholder="Search name, SKU, part number..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="tracking_type" class="form-select form-select-sm">
                        <option value="">All Tracking</option>
                        <option value="quantity_only" {{ request('tracking_type') === 'quantity_only' ? 'selected' : '' }}>Quantity Only</option>
                        <option value="serialized" {{ request('tracking_type') === 'serialized' ? 'selected' : '' }}>Serialized</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="stock_status" class="form-select form-select-sm">
                        <option value="">All Stock</option>
                        <option value="in" {{ request('stock_status') === 'in' ? 'selected' : '' }}>In Stock</option>
                        <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('stock_status') === 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        <option value="discontinued" {{ request('status') === 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('components.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-container">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name / SKU</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Tracking</th>
                        <th>Total</th>
                        <th>Available</th>
                        <th>Installed</th>
                        <th>Unit Price</th>
                        <th>Stock Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($components as $comp)
                        <tr>
                            <td>
                                <a href="{{ route('components.show', $comp) }}" class="fw-semibold text-decoration-none">{{ $comp->name }}</a>
                                @if($comp->sku)<br><small class="text-muted font-monospace">{{ $comp->sku }}</small>@endif
                                @if($comp->part_number)<br><small class="text-muted">P/N: {{ $comp->part_number }}</small>@endif
                            </td>
                            <td>{{ $comp->category?->name ?? '-' }}</td>
                            <td>{{ $comp->brand?->name ?? '-' }}</td>
                            <td>
                                @if($comp->tracking_type === 'serialized')
                                    <span class="badge bg-info">Serialized</span>
                                @else
                                    <span class="badge bg-secondary">Qty Only</span>
                                @endif
                            </td>
                            <td>{{ $comp->total_quantity }}</td>
                            <td><span class="fw-semibold text-{{ $comp->stock_status_color }}">{{ $comp->available_quantity }}</span></td>
                            <td>{{ $comp->installed_quantity }}</td>
                            <td>${{ number_format($comp->unit_price, 2) }}</td>
                            <td><span class="badge bg-{{ $comp->stock_status_color }}">{{ $comp->stock_status_label }}</span></td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('components.show', $comp) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('components.edit'))
                                        <a href="{{ route('components.edit', $comp) }}" class="btn btn-sm btn-outline-primary" title="Edit"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    <a href="{{ route('components.history', $comp) }}" class="btn btn-sm btn-outline-dark" title="History"><i class="bi bi-clock-history"></i></a>
                                    @if(auth()->user()?->hasPermission('components.delete') && $comp->installed_quantity === 0)
                                        <form action="{{ route('components.destroy', $comp) }}" method="POST" class="d-inline"
                                            onsubmit="return confirm('Delete this component? This cannot be undone.');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-motherboard fs-3 d-block mb-2"></i>
                                No components found.
                                @if(request()->hasAny(['search','category_id','tracking_type','stock_status','status']))
                                    <a href="{{ route('components.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($components->hasPages())
            <div class="p-3 border-top">{{ $components->links() }}</div>
        @endif
    </div>
@endsection
