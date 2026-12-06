@extends('layouts.app')
@section('title', isset($component) ? 'Edit Component' : 'Add Component')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($component) ? 'Edit: ' . $component->name : 'Add New Component' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('components.index') }}">Components</a></li>
                <li class="breadcrumb-item active">{{ isset($component) ? 'Edit' : 'Add New' }}</li>
            </ol>
        </nav>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form action="{{ isset($component) ? route('components.update', $component) : route('components.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($component)) @method('PUT') @endif

        <div class="row g-4">
            {{-- Left column --}}
            <div class="col-lg-8">

                {{-- Basic Information --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-info-circle me-2 text-primary"></i>Basic Information
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $component->name ?? '') }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">SKU / Item Code</label>
                                <input type="text" name="sku" class="form-control @error('sku') is-invalid @enderror"
                                    value="{{ old('sku', $component->sku ?? '') }}" placeholder="e.g. CMP-001">
                                @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Barcode</label>
                                <input type="text" name="barcode" class="form-control"
                                    value="{{ old('barcode', $component->barcode ?? '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Part Number</label>
                                <input type="text" name="part_number" class="form-control"
                                    value="{{ old('part_number', $component->part_number ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Serial Number</label>
                                <input type="text" name="serial_number" class="form-control"
                                    value="{{ old('serial_number', $component->serial_number ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Compatible With</label>
                                <input type="text" name="compatible_with" class="form-control"
                                    value="{{ old('compatible_with', $component->compatible_with ?? '') }}"
                                    placeholder="e.g. Dell Latitude 5520, HP EliteBook">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $c)
                                        <option value="{{ $c->id }}" {{ old('category_id', $component->category_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Brand</label>
                                <select name="brand_id" class="form-select">
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}" {{ old('brand_id', $component->brand_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Model</label>
                                <select name="model_id" class="form-select">
                                    <option value="">Select Model</option>
                                    @foreach($assetModels as $m)
                                        <option value="{{ $m->id }}" {{ old('model_id', $component->model_id ?? '') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Supplier</label>
                                <select name="supplier_id" class="form-select">
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}" {{ old('supplier_id', $component->supplier_id ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Location</label>
                                <select name="location_id" class="form-select">
                                    <option value="">Select Location</option>
                                    @foreach($locations as $l)
                                        <option value="{{ $l->id }}" {{ old('location_id', $component->location_id ?? '') == $l->id ? 'selected' : '' }}>{{ $l->selection_label ?? $l->full_location ?? $l->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Specification</label>
                                <textarea name="specification" class="form-control" rows="2">{{ old('specification', $component->specification ?? '') }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2">{{ old('description', $component->description ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tracking & Stock --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-boxes me-2 text-primary"></i>Tracking & Stock
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Tracking Type <span class="text-danger">*</span></label>
                                <select name="tracking_type" class="form-select" {{ isset($component) ? 'disabled' : '' }}>
                                    <option value="quantity_only" {{ old('tracking_type', $component->tracking_type ?? 'quantity_only') === 'quantity_only' ? 'selected' : '' }}>Quantity Only</option>
                                    <option value="serialized" {{ old('tracking_type', $component->tracking_type ?? '') === 'serialized' ? 'selected' : '' }}>Serialized (individual units)</option>
                                </select>
                                @if(isset($component))
                                    <input type="hidden" name="tracking_type" value="{{ $component->tracking_type }}">
                                    <div class="form-text">Tracking type cannot be changed after creation.</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Issue Type <span class="text-danger">*</span></label>
                                <select name="issue_type" class="form-select">
                                    <option value="returnable" {{ old('issue_type', $component->issue_type ?? 'returnable') === 'returnable' ? 'selected' : '' }}>Returnable</option>
                                    <option value="non_returnable" {{ old('issue_type', $component->issue_type ?? '') === 'non_returnable' ? 'selected' : '' }}>Non-Returnable</option>
                                </select>
                            </div>
                            @if(!isset($component))
                                <div class="col-md-4">
                                    <label class="form-label">Initial Quantity</label>
                                    <input type="number" name="total_quantity" class="form-control"
                                        value="{{ old('total_quantity', 0) }}" min="0">
                                </div>
                            @endif
                            <div class="col-md-4">
                                <label class="form-label">Min Stock Level</label>
                                <input type="number" name="min_stock_level" class="form-control"
                                    value="{{ old('min_stock_level', $component->min_stock_level ?? 0) }}" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Reorder Point</label>
                                <input type="number" name="reorder_point" class="form-control"
                                    value="{{ old('reorder_point', $component->reorder_point ?? 0) }}" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Max Stock Level</label>
                                <input type="number" name="max_stock_level" class="form-control"
                                    value="{{ old('max_stock_level', $component->max_stock_level ?? 0) }}" min="0">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Custom Fields --}}
                @if(isset($customFields) && $customFields->count())
                    <div class="card mb-4">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2">
                                <i class="bi bi-input-cursor-text me-2 text-primary"></i>Custom Fields
                            </h6>
                            <div class="row g-3">
                                @foreach($customFields as $cf)
                                    <div class="col-md-6">
                                        <label class="form-label">{{ $cf->name }} @if($cf->is_required)<span class="text-danger">*</span>@endif</label>
                                        @php $cfVal = old("custom_field.{$cf->id}", $customFieldValues[$cf->id] ?? $cf->default_value); @endphp
                                        @if($cf->field_type === 'textarea')
                                            <textarea name="custom_field[{{ $cf->id }}]" class="form-control" rows="2" {{ $cf->is_required ? 'required' : '' }}>{{ $cfVal }}</textarea>
                                        @elseif($cf->field_type === 'select')
                                            <select name="custom_field[{{ $cf->id }}]" class="form-select" {{ $cf->is_required ? 'required' : '' }}>
                                                <option value="">Select...</option>
                                                @foreach(explode(',', $cf->options ?? '') as $opt)
                                                    <option value="{{ trim($opt) }}" {{ $cfVal === trim($opt) ? 'selected' : '' }}>{{ trim($opt) }}</option>
                                                @endforeach
                                            </select>
                                        @elseif($cf->field_type === 'checkbox')
                                            <div><input type="hidden" name="custom_field[{{ $cf->id }}]" value="0">
                                            <input type="checkbox" name="custom_field[{{ $cf->id }}]" value="1" class="form-check-input" {{ $cfVal == '1' ? 'checked' : '' }}></div>
                                        @else
                                            <input type="{{ $cf->field_type === 'number' ? 'number' : 'text' }}" name="custom_field[{{ $cf->id }}]" class="form-control" value="{{ $cfVal }}" {{ $cf->is_required ? 'required' : '' }}>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right column --}}
            <div class="col-lg-4">

                {{-- Purchase & Warranty --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-cart me-2 text-primary"></i>Purchase & Warranty
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Unit Price</label>
                                <input type="number" name="unit_price" class="form-control" step="0.01" min="0"
                                    value="{{ old('unit_price', $component->unit_price ?? '0.00') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Purchase Date</label>
                                <input type="date" name="purchase_date" class="form-control"
                                    value="{{ old('purchase_date', isset($component) && $component->purchase_date ? $component->purchase_date->format('Y-m-d') : '') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Warranty Expiry</label>
                                <input type="date" name="warranty_expiry" class="form-control"
                                    value="{{ old('warranty_expiry', isset($component) && $component->warranty_expiry ? $component->warranty_expiry->format('Y-m-d') : '') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Status & Files --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-gear me-2 text-primary"></i>Status & Files
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    @foreach(['active', 'inactive', 'discontinued'] as $s)
                                        <option value="{{ $s }}" {{ old('status', $component->status ?? 'active') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Image</label>
                                <input type="file" name="image" class="form-control" accept="image/*">
                                @if(isset($component) && $component->image)
                                    <div class="mt-2"><img src="{{ Storage::disk('public')->url($component->image) }}" alt="" class="img-thumbnail" style="max-height:100px;"></div>
                                @endif
                            </div>
                            <div class="col-12">
                                <label class="form-label">Attachment</label>
                                <input type="file" name="attachment" class="form-control">
                                @if(isset($component) && $component->attachment)
                                    <div class="form-text">Current: <a href="{{ Storage::disk('public')->url($component->attachment) }}" target="_blank">View file</a></div>
                                @endif
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="3">{{ old('notes', $component->notes ?? '') }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>{{ isset($component) ? 'Update Component' : 'Create Component' }}
                    </button>
                    <a href="{{ isset($component) ? route('components.show', $component) : route('components.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>
@endsection
