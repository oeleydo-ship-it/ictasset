@extends('layouts.app')
@section('title', isset($category) ? 'Edit Category' : 'Add Category')

@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($category) ? 'Edit Category' : 'Add New Category' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('categories.index') }}">Categories</a></li>
                <li class="breadcrumb-item active">{{ isset($category) ? 'Edit' : 'Add' }}</li>
            </ol>
        </nav>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2">
            <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ isset($category) ? route('categories.update', $category) : route('categories.store') }}">
        @csrf
        @if(isset($category)) @method('PUT') @endif

        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $category->name ?? '') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $category->code ?? '') }}">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" id="categoryType" class="form-select @error('type') is-invalid @enderror" required>
                            @foreach(\App\Models\Category::TYPES as $t)
                                <option value="{{ $t }}" {{ old('type', $category->type ?? 'asset') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(\App\Models\Category::STATUSES as $status)
                                <option value="{{ $status }}" {{ old('status', $category->status ?? 'active') == $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Parent Category</label>
                        <select name="parent_id" id="parentCategory" class="form-select @error('parent_id') is-invalid @enderror">
                            <option value="">None</option>
                            @foreach(($parentOptions ?? collect()) as $parent)
                                <option value="{{ $parent->id }}" data-type="{{ $parent->type }}" {{ (string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id ? 'selected' : '' }}>{{ $parent->full_name }}</option>
                            @endforeach
                        </select>
                        @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Icon</label>
                        <input type="text" name="icon" class="form-control" value="{{ old('icon', $category->icon ?? '') }}" placeholder="bi bi-box-seam">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Color</label>
                        <input type="text" name="color" class="form-control" value="{{ old('color', $category->color ?? '') }}" placeholder="#4361ee">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Sort Order</label>
                        <input type="number" name="sort_order" class="form-control" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $category->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-shield-check me-2 text-primary"></i>Category Rules</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="requires_serial" value="1" id="requiresSerial" {{ old('requires_serial', $category->requires_serial ?? false) ? 'checked' : '' }}><label class="form-check-label" for="requiresSerial">Requires Serial</label></div></div>
                    <div class="col-md-4"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="requires_asset_code" value="1" id="requiresAssetCode" {{ old('requires_asset_code', $category->requires_asset_code ?? false) ? 'checked' : '' }}><label class="form-check-label" for="requiresAssetCode">Requires Asset Code</label></div></div>
                    <div class="col-md-4"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="requires_purchase_date" value="1" id="requiresPurchaseDate" {{ old('requires_purchase_date', $category->requires_purchase_date ?? false) ? 'checked' : '' }}><label class="form-check-label" for="requiresPurchaseDate">Requires Purchase Date</label></div></div>
                    <div class="col-md-4"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="requires_warranty" value="1" id="requiresWarranty" {{ old('requires_warranty', $category->requires_warranty ?? false) ? 'checked' : '' }}><label class="form-check-label" for="requiresWarranty">Requires Warranty</label></div></div>
                    <div class="col-md-4"><div class="form-check form-switch"><input type="hidden" name="allow_assignment" value="0"><input class="form-check-input" type="checkbox" name="allow_assignment" value="1" id="allowAssignment" {{ old('allow_assignment', $category->allow_assignment ?? true) ? 'checked' : '' }}><label class="form-check-label" for="allowAssignment">Allow Assignment</label></div></div>
                    <div class="col-md-4"><div class="form-check form-switch"><input type="hidden" name="allow_depreciation" value="0"><input class="form-check-input" type="checkbox" name="allow_depreciation" value="1" id="allowDepreciation" {{ old('allow_depreciation', $category->allow_depreciation ?? true) ? 'checked' : '' }}><label class="form-check-label" for="allowDepreciation">Allow Depreciation</label></div></div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Default Settings</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Default Warranty (months)</label>
                        <input type="number" name="default_warranty_months" class="form-control" min="0" value="{{ old('default_warranty_months', $category->default_warranty_months ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Useful Life (years)</label>
                        <input type="number" name="default_useful_life_years" class="form-control" min="0" value="{{ old('default_useful_life_years', $category->default_useful_life_years ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Depreciation Rate (%)</label>
                        <input type="number" name="default_depreciation_rate" class="form-control" min="0" max="100" step="0.01" value="{{ old('default_depreciation_rate', $category->default_depreciation_rate ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Maintenance Interval (days)</label>
                        <input type="number" name="default_maintenance_interval_days" class="form-control" min="0" value="{{ old('default_maintenance_interval_days', $category->default_maintenance_interval_days ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-journal-text me-2 text-primary"></i>Extra Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="4">{{ old('notes', $category->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ isset($category) ? 'Update Category' : 'Save Category' }}</button>
            <a href="{{ route('categories.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (function () {
        const typeSelect = document.getElementById('categoryType');
        const parentSelect = document.getElementById('parentCategory');
        if (!typeSelect || !parentSelect) return;

        function filterParents() {
            const type = typeSelect.value;
            Array.from(parentSelect.options).forEach((option) => {
                if (!option.value) {
                    option.hidden = false;
                    return;
                }
                option.hidden = option.dataset.type !== type;
                if (option.hidden && option.selected) {
                    parentSelect.value = '';
                }
            });
        }

        typeSelect.addEventListener('change', filterParents);
        filterParents();
    })();
</script>
@endpush