@extends('layouts.app')
@section('title', 'Categories')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Categories</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Categories</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()?->hasPermission('categories.create'))
            <a href="{{ route('categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add
                Category</a>
        @endif
    </div>

    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Search</label>
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Name, code, description..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Type</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(\App\Models\Category::TYPES as $type)
                            <option value="{{ $type }}" {{ request('type') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(\App\Models\Category::STATUSES as $status)
                            <option value="{{ $status }}" {{ request('status') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Parent</label>
                    <select name="parent_id" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="root" {{ request('parent_id') === 'root' ? 'selected' : '' }}>Root Categories</option>
                        @foreach(($parents ?? collect()) as $parent)
                            <option value="{{ $parent->id }}" {{ (string) request('parent_id') === (string) $parent->id ? 'selected' : '' }}>{{ $parent->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('categories.index') }}" class="btn btn-light btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-tags me-2"></i>Categories ({{ $categories->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>Parent</th>
                        <th>Description</th>
                        <th>Default Warranty</th>
                        <th>Useful Life</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <div class="fw-medium">{{ $category->name }}</div>
                                @if($category->children_count ?? false)
                                    <small class="text-muted">{{ $category->children_count }} child categories</small>
                                @endif
                            </td>
                            <td><code>{{ $category->code ?: '-' }}</code></td>
                            <td><span class="badge bg-info">{{ ucfirst($category->type) }}</span></td>
                            <td>{{ $category->parent?->name ?? '-' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($category->description ?: '-', 60) }}</td>
                            <td>{{ $category->default_warranty_months ? $category->default_warranty_months . ' months' : '-' }}</td>
                            <td>{{ $category->default_useful_life_years ? $category->default_useful_life_years . ' years' : '-' }}</td>
                            <td><span class="badge bg-{{ $category->status_badge }}">{{ ucfirst($category->status) }}</span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="{{ route('categories.show', $category) }}"
                                        class="btn btn-icon btn-outline-secondary btn-sm"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('categories.edit'))
                                        <a href="{{ route('categories.edit', $category) }}"
                                            class="btn btn-icon btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if(auth()->user()?->hasPermission('categories.delete'))
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" class="d-inline"
                                            onsubmit="return confirm('Delete?')">@csrf @method('DELETE')<button
                                                class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No categories found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($categories->hasPages())
        <div class="p-3">{{ $categories->links() }}</div>
        @endif
    </div>
@endsection