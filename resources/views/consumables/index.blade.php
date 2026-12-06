@extends('layouts.app')
@section('title', 'Consumables')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Consumables</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Consumables</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('consumables.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('consumables.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('consumables.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()?->hasPermission('consumables.create'))
                <a href="{{ route('consumables.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Add Consumable
                </a>
            @endif
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('consumables.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                        placeholder="Search name, SKU, barcode..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All Suppliers</option>
                        @foreach($suppliers as $s)
                            <option value="{{ $s->id }}" {{ request('supplier_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="stock_status" class="form-select form-select-sm">
                        <option value="">All Stock</option>
                        <option value="in"  {{ request('stock_status') == 'in'  ? 'selected' : '' }}>In Stock</option>
                        <option value="low" {{ request('stock_status') == 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('stock_status') == 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        <option value="active"       {{ request('status') == 'active'       ? 'selected' : '' }}>Active</option>
                        <option value="inactive"     {{ request('status') == 'inactive'     ? 'selected' : '' }}>Inactive</option>
                        <option value="discontinued" {{ request('status') == 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="{{ route('consumables.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name / SKU</th>
                        <th>Category</th>
                        <th>Supplier</th>
                        <th>UOM</th>
                        <th>Stock Status</th>
                        <th>Available</th>
                        <th>Unit Price</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($consumables as $item)
                        <tr>
                            <td>
                                <a href="{{ route('consumables.show', $item) }}"
                                    class="fw-semibold text-decoration-none">{{ $item->name }}</a>
                                @if($item->sku)
                                    <br><small class="text-muted font-monospace">{{ $item->sku }}</small>
                                @endif
                            </td>
                            <td>{{ $item->category?->name ?? '-' }}</td>
                            <td>{{ $item->supplier?->name ?? '-' }}</td>
                            <td><span class="text-muted">{{ ucfirst($item->unit_of_measure ?? 'piece') }}</span></td>
                            <td>
                                <span class="badge bg-{{ $item->stock_status_color }}">
                                    {{ $item->stock_status_label }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold {{ $item->stock_status === 'out_of_stock' ? 'text-danger' : ($item->stock_status === 'low_stock' ? 'text-warning' : 'text-success') }}">
                                    {{ $item->available_quantity }}
                                </span>
                                <small class="text-muted">/ {{ $item->total_quantity }}</small>
                                @if($item->min_stock_level)
                                    <br><small class="text-muted">Min: {{ $item->min_stock_level }}</small>
                                @endif
                            </td>
                            <td>${{ number_format($item->unit_price, 2) }}</td>
                            <td>
                                @php
                                    $statusColor = match($item->status ?? 'active') {
                                        'active'       => 'success',
                                        'inactive'     => 'secondary',
                                        'discontinued' => 'dark',
                                        default        => 'secondary',
                                    };
                                @endphp
                                <span class="badge bg-{{ $statusColor }}">
                                    {{ ucfirst($item->status ?? 'active') }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('consumables.show', $item) }}"
                                        class="btn btn-sm btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(auth()->user()?->hasPermission('consumables.edit'))
                                        <a href="{{ route('consumables.edit', $item) }}"
                                            class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endif
                                    @php
                                        $canDelete = auth()->user()?->hasPermission('consumables.delete');
                                        $deleteBlocked = $item->available_quantity > 0;
                                        $deleteTitle = $deleteBlocked
                                            ? 'Cannot delete: clear available stock first.'
                                            : 'Delete';
                                    @endphp
                                    @if($canDelete)
                                        @if($deleteBlocked)
                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="{{ $deleteTitle }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteBlockedConsumableModal{{ $item->id }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('consumables.destroy', $item) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Delete this consumable? This cannot be undone.');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ $deleteTitle }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                                @if($canDelete && $deleteBlocked)
                                    <div class="modal fade" id="deleteBlockedConsumableModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Cannot Delete Consumable</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">{{ $item->name }} cannot be deleted yet.</p>
                                                    <ul class="mb-0 ps-3">
                                                        @if($item->available_quantity > 0)
                                                            <li>It still has {{ $item->available_quantity }} available stock.</li>
                                                        @endif
                                                        @if($item->total_quantity > 0)
                                                            <li>Reduce its remaining stock to zero before deleting.</li>
                                                        @endif
                                                    </ul>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No consumables found.
                                @if(request()->hasAny(['search','category_id','supplier_id','stock_status','status']))
                                    <a href="{{ route('consumables.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($consumables->hasPages())
            <div class="p-3 border-top">{{ $consumables->links() }}</div>
        @endif
    </div>
@endsection