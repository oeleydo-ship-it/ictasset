@extends('layouts.app')
@section('title', 'Accessories')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Accessories</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Accessories</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('accessories.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('accessories.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('accessories.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()->role !== 'employee')
                <a href="{{ route('accessories.create') }}" class="btn btn-primary btn-sm">
                    <i class="bi bi-plus-lg me-1"></i>Add Accessory
                </a>
            @endif
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('accessories.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                        placeholder="Search name, SKU, barcode..." value="{{ request('search') }}">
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
                        <option value="serialized"    {{ request('tracking_type') === 'serialized'    ? 'selected' : '' }}>Serialized</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="issue_type" class="form-select form-select-sm">
                        <option value="">All Issue Types</option>
                        <option value="returnable"     {{ request('issue_type') === 'returnable'     ? 'selected' : '' }}>Returnable</option>
                        <option value="non_returnable" {{ request('issue_type') === 'non_returnable' ? 'selected' : '' }}>Non-Returnable</option>
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="stock_status" class="form-select form-select-sm">
                        <option value="">All Stock</option>
                        <option value="in"  {{ request('stock_status') === 'in'  ? 'selected' : '' }}>In Stock</option>
                        <option value="low" {{ request('stock_status') === 'low' ? 'selected' : '' }}>Low Stock</option>
                        <option value="out" {{ request('stock_status') === 'out' ? 'selected' : '' }}>Out of Stock</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="{{ route('accessories.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear">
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
                        <th>Tracking</th>
                        <th>Issue Type</th>
                        <th>Total</th>
                        <th>Available</th>
                        <th>Issued</th>
                        <th>Min</th>
                        <th>Unit Price</th>
                        <th>Stock Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($accessories as $acc)
                        <tr>
                            <td>
                                <a href="{{ route('accessories.show', $acc) }}"
                                    class="fw-semibold text-decoration-none">{{ $acc->name }}</a>
                                @if($acc->sku)
                                    <br><small class="text-muted font-monospace">{{ $acc->sku }}</small>
                                @endif
                            </td>
                            <td>{{ $acc->category?->name ?? '-' }}</td>
                            <td>
                                @if($acc->tracking_type === 'serialized')
                                    <span class="badge bg-info">Serialized</span>
                                @else
                                    <span class="badge bg-secondary">Qty Only</span>
                                @endif
                            </td>
                            <td>
                                @if($acc->issue_type === 'returnable')
                                    <span class="badge bg-primary">Returnable</span>
                                @else
                                    <span class="badge bg-warning text-dark">Non-Return</span>
                                @endif
                            </td>
                            <td>{{ $acc->total_quantity }}</td>
                            <td>
                                <span class="fw-semibold text-{{ $acc->stock_status_color }}">
                                    {{ $acc->available_quantity }}
                                </span>
                            </td>
                            <td>{{ $acc->issued_quantity }}</td>
                            <td><small class="text-muted">{{ $acc->min_stock_level }}</small></td>
                            <td>${{ number_format($acc->unit_price, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $acc->stock_status_color }}">
                                    {{ $acc->stock_status_label }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('accessories.show', $acc) }}"
                                        class="btn btn-sm btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(auth()->user()->role !== 'employee')
                                        <a href="{{ route('accessories.edit', $acc) }}"
                                            class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        @if($acc->tracking_type === 'serialized')
                                            <a href="{{ route('accessories.manage-units', $acc) }}"
                                                class="btn btn-sm btn-outline-info" title="Manage Units">
                                                <i class="bi bi-list-ul"></i>
                                            </a>
                                        @endif
                                        <a href="{{ route('accessories.history', $acc) }}"
                                            class="btn btn-sm btn-outline-dark" title="History">
                                            <i class="bi bi-clock-history"></i>
                                        </a>
                                        @php
                                            $deleteBlocked = $acc->available_quantity > 0 || $acc->activeIssues()->exists();
                                            $deleteTitle = $acc->activeIssues()->exists()
                                                ? 'Cannot delete: accessory has active issues.'
                                                : ($acc->available_quantity > 0
                                                    ? 'Cannot delete: clear available stock first.'
                                                    : 'Delete');
                                        @endphp
                                        @if($deleteBlocked)
                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                title="{{ $deleteTitle }}"
                                                data-bs-toggle="modal"
                                                data-bs-target="#deleteBlockedAccessoryModal{{ $acc->id }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        @else
                                            <form action="{{ route('accessories.destroy', $acc) }}" method="POST"
                                                class="d-inline"
                                                onsubmit="return confirm('Delete this accessory? This cannot be undone.');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ $deleteTitle }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                                @if(auth()->user()->role !== 'employee' && $deleteBlocked)
                                    <div class="modal fade" id="deleteBlockedAccessoryModal{{ $acc->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Cannot Delete Accessory</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <p class="mb-2">`{{ $acc->name }}` cannot be deleted yet.</p>
                                                    <ul class="mb-0 ps-3">
                                                        @if($acc->activeIssues()->exists())
                                                            <li>It has active issued records that must be returned or closed first.</li>
                                                        @endif
                                                        @if($acc->available_quantity > 0)
                                                            <li>It still has `{{ $acc->available_quantity }}` available stock.</li>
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
                            <td colspan="11" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                No accessories found.
                                @if(request()->hasAny(['search','category_id','tracking_type','issue_type','stock_status']))
                                    <a href="{{ route('accessories.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($accessories->hasPages())
            <div class="p-3 border-top">{{ $accessories->links() }}</div>
        @endif
    </div>
@endsection