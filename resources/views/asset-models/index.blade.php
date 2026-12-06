@extends('layouts.app')
@section('title', 'Asset Models')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Asset Models</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Models</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()?->hasPermission('models.create'))
            <a href="{{ route('asset-models.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Model</a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $summary['total'] }}</div><small class="text-muted">Total Models</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-success">{{ $summary['active'] }}</div><small class="text-muted">Active Models</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-primary">{{ $summary['with_assets'] }}</div><small class="text-muted">With Assets</small></div></div></div>
        <div class="col-md-3 col-6"><div class="card text-center"><div class="card-body p-3"><div class="fw-bold fs-4 text-warning">{{ $summary['eol_soon'] }}</div><small class="text-muted">End-of-Life Soon</small></div></div></div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, model #, series..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Brand</label>
                    <select name="brand_id" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($brands as $b)
                            <option value="{{ $b->id }}" {{ (string) request('brand_id') === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}" {{ (string) request('category_id') === (string) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(\App\Models\AssetModel::STATUSES as $status)
                            <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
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
                <div class="col-md-1">
                    <div class="form-check mt-3">
                        <input class="form-check-input" type="checkbox" name="eol" value="1" id="eolFilter" {{ request('eol') ? 'checked' : '' }}>
                        <label class="form-check-label small" for="eolFilter">EOL Soon</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('asset-models.index') }}" class="btn btn-light btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-cpu me-2"></i>Models ({{ $assetModels->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Brand</th>
                        <th>Category</th>
                        <th>Model Number</th>
                        <th>Series</th>
                        <th>Default Warranty</th>
                        <th>Assets</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assetModels as $model)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $model->name }}</div>
                                @if($model->end_of_life_date && $model->end_of_life_date->lte(now()->addDays(90)))
                                    <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i>EOL {{ $model->end_of_life_date->format('M Y') }}</small>
                                @endif
                            </td>
                            <td>{{ $model->brand?->name ?? '-' }}</td>
                            <td>{{ $model->category?->name ?? '-' }}</td>
                            <td><code>{{ $model->model_number ?: '-' }}</code></td>
                            <td>{{ $model->series ?: '-' }}</td>
                            <td>{{ $model->default_warranty_months ? $model->default_warranty_months . ' mo' : '-' }}</td>
                            <td><span class="badge bg-info">{{ $model->assets_count }}</span></td>
                            <td><span class="badge bg-{{ $model->status_badge }}">{{ ucfirst($model->status) }}</span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="{{ route('asset-models.show', $model) }}" class="btn btn-icon btn-outline-secondary btn-sm"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('models.edit'))
                                        <a href="{{ route('asset-models.edit', $model) }}" class="btn btn-icon btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if(auth()->user()?->hasPermission('models.delete'))
                                        <form method="POST" action="{{ route('asset-models.destroy', $model) }}" class="d-inline" onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button></form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-4 text-muted">No models found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assetModels->hasPages())
        <div class="p-3">{{ $assetModels->links() }}</div>
        @endif
    </div>
@endsection