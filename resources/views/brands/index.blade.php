@extends('layouts.app')
@section('title', 'Brands')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Brands</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Brands</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()?->hasPermission('brands.create'))
            <a href="{{ route('brands.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Brand</a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $summary['total'] }}</div><small class="text-muted">Total Brands</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-success">{{ $summary['active'] }}</div><small class="text-muted">Active Brands</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-primary">{{ $summary['total_models'] }}</div><small class="text-muted">Total Models</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-info">{{ $summary['total_assets'] }}</div><small class="text-muted">Total Assets</small></div></div></div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, code, website..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(\App\Models\Brand::STATUSES as $status)
                            <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Country</label>
                    <select name="country" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($countries as $c)
                            <option value="{{ $c }}" {{ request('country') === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Has Assets</label>
                    <select name="has_assets" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="yes" {{ request('has_assets') === 'yes' ? 'selected' : '' }}>With Assets</option>
                        <option value="no" {{ request('has_assets') === 'no' ? 'selected' : '' }}>Without Assets</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('brands.index') }}" class="btn btn-light btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-bookmark-star me-2"></i>Brands ({{ $brands->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Website</th>
                        <th>Support Contact</th>
                        <th>Models</th>
                        <th>Assets</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($brands as $brand)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if($brand->logo)
                                        <img src="{{ Storage::disk('public')->url($brand->logo) }}" alt="" class="rounded" style="width:28px;height:28px;object-fit:contain">
                                    @endif
                                    <span class="fw-medium">{{ $brand->name }}</span>
                                </div>
                            </td>
                            <td><code>{{ $brand->code ?: '-' }}</code></td>
                            <td>
                                @if($brand->website)
                                    <a href="{{ $brand->website }}" target="_blank" class="text-decoration-none">{{ Str::limit($brand->website, 25) }}</a>
                                @else - @endif
                            </td>
                            <td>{{ $brand->support_email ?: ($brand->support_phone ?: '-') }}</td>
                            <td><span class="badge bg-primary">{{ $brand->asset_models_count }}</span></td>
                            <td><span class="badge bg-info">{{ $brand->assets_count }}</span></td>
                            <td><span class="badge bg-{{ $brand->status_badge }}">{{ ucfirst($brand->status) }}</span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="{{ route('brands.show', $brand) }}" class="btn btn-icon btn-outline-secondary btn-sm"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('brands.edit'))
                                        <a href="{{ route('brands.edit', $brand) }}" class="btn btn-icon btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if(auth()->user()?->hasPermission('brands.delete'))
                                        <form method="POST" action="{{ route('brands.destroy', $brand) }}" class="d-inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No brands found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($brands->hasPages())
        <div class="p-3">{{ $brands->links() }}</div>
        @endif
    </div>
@endsection