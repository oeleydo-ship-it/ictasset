@extends('layouts.app')
@section('title', isset($accessory) ? 'Edit Accessory' : 'Add Accessory')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($accessory) ? 'Edit: ' . $accessory->name : 'Add New Accessory' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('accessories.index') }}">Accessories</a></li>
                <li class="breadcrumb-item active">{{ isset($accessory) ? 'Edit' : 'Add New' }}</li>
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

    <form action="{{ isset($accessory) ? route('accessories.update', $accessory) : route('accessories.store') }}"
          method="POST">
        @csrf
        @if(isset($accessory)) @method('PUT') @endif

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
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name', $accessory->name ?? '') }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">SKU / Item Code</label>
                                <input type="text" name="sku"
                                    class="form-control @error('sku') is-invalid @enderror"
                                    value="{{ old('sku', $accessory->sku ?? '') }}" placeholder="e.g. ACC-001">
                                @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Barcode</label>
                                <input type="text" name="barcode" class="form-control"
                                    value="{{ old('barcode', $accessory->barcode ?? '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Unit of Measure</label>
                                <input type="text" name="unit_of_measure" class="form-control"
                                    value="{{ old('unit_of_measure', $accessory->unit_of_measure ?? '') }}"
                                    placeholder="e.g. piece, set, box">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $c)
                                        <option value="{{ $c->id }}" {{ old('category_id', $accessory->category_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Brand</label>
                                <select name="brand_id" class="form-select">
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}" {{ old('brand_id', $accessory->brand_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Model</label>
                                <select name="model_id" class="form-select">
                                    <option value="">Select Model</option>
                                    @foreach($assetModels as $m)
                                        <option value="{{ $m->id }}" {{ old('model_id', $accessory->model_id ?? '') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Supplier</label>
                                <select name="supplier_id" class="form-select">
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}" {{ old('supplier_id', $accessory->supplier_id ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Unit Price ($)</label>
                                <input type="number" step="0.01" name="unit_price"
                                    class="form-control @error('unit_price') is-invalid @enderror"
                                    value="{{ old('unit_price', $accessory->unit_price ?? '') }}" min="0">
                                @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tracking Settings --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-sliders me-2 text-primary"></i>Tracking Settings
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Tracking Type <span class="text-danger">*</span></label>
                                <select name="tracking_type" id="trackingType" class="form-select @error('tracking_type') is-invalid @enderror" required>
                                    <option value="quantity_only" {{ old('tracking_type', $accessory->tracking_type ?? 'quantity_only') === 'quantity_only' ? 'selected' : '' }}>Quantity Only</option>
                                    <option value="serialized" {{ old('tracking_type', $accessory->tracking_type ?? '') === 'serialized' ? 'selected' : '' }}>Serialized (per unit)</option>
                                </select>
                                <div class="form-text">Serialized: track each unit by serial number. Quantity only: track as bulk.</div>
                                @error('tracking_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Issue Type <span class="text-danger">*</span></label>
                                <select name="issue_type" class="form-select @error('issue_type') is-invalid @enderror" required>
                                    <option value="non_returnable" {{ old('issue_type', $accessory->issue_type ?? 'non_returnable') === 'non_returnable' ? 'selected' : '' }}>Non-Returnable (consumable)</option>
                                    <option value="returnable" {{ old('issue_type', $accessory->issue_type ?? '') === 'returnable' ? 'selected' : '' }}>Returnable (loaned)</option>
                                </select>
                                <div class="form-text">Returnable: items must be returned after use.</div>
                                @error('issue_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stock Settings --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-boxes me-2 text-primary"></i>Stock Settings
                        </h6>
                        <div class="row g-3">
                            @if(!isset($accessory))
                                <div class="col-md-4" id="openingStockWrap">
                                    <label class="form-label">Opening Stock</label>
                                    <input type="number" name="opening_stock" class="form-control"
                                        value="{{ old('opening_stock', 0) }}" min="0">
                                    <div class="form-text">Initial quantity on hand.</div>
                                </div>
                                <div class="col-12 d-none" id="serialNumbersWrap">
                                    <label class="form-label">Serial Numbers <span class="text-danger">*</span></label>
                                    <textarea name="serial_numbers" id="serialNumbers" class="form-control @error('serial_numbers') is-invalid @enderror" rows="5" placeholder="Enter one serial number per line&#10;SN-001&#10;SN-002&#10;SN-003">{{ old('serial_numbers') }}</textarea>
                                    <div class="form-text">For serialized accessories, enter one serial number per line. Opening stock will be calculated automatically from this list.</div>
                                    @error('serial_numbers')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endif
                            <div class="col-md-4">
                                <label class="form-label">Min Stock Level <span class="text-danger">*</span></label>
                                <input type="number" name="min_stock_level"
                                    class="form-control @error('min_stock_level') is-invalid @enderror"
                                    value="{{ old('min_stock_level', $accessory->min_stock_level ?? 0) }}" min="0" required>
                                @error('min_stock_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Reorder Point</label>
                                <input type="number" name="reorder_point" class="form-control"
                                    value="{{ old('reorder_point', $accessory->reorder_point ?? 0) }}" min="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Max Stock Level</label>
                                <input type="number" name="max_stock_level" class="form-control"
                                    value="{{ old('max_stock_level', $accessory->max_stock_level ?? '') }}" min="0">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Location --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-geo-alt me-2 text-primary"></i>Location
                        </h6>
                        <div class="col-md-6">
                            <label class="form-label">Storage Location</label>
                            <select name="location_id" class="form-select">
                                <option value="">Select Location</option>
                                @foreach($locations as $l)
                                    <option value="{{ $l->id }}" {{ old('location_id', $accessory->location_id ?? '') == $l->id ? 'selected' : '' }}>{{ $l->selection_label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Notes & Custom Fields --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-card-text me-2 text-primary"></i>Extra Information
                        </h6>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2">{{ old('description', $accessory->description ?? '') }}</textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $accessory->notes ?? '') }}</textarea>
                            </div>
                        </div>
                        @include('partials.custom-fields-form', [
                            'customFields' => $customFields ?? collect(),
                            'customFieldValues' => $customFieldValues ?? collect()
                        ])
                    </div>
                </div>
            </div>

            {{-- Right sidebar --}}
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-toggle-on me-2 text-primary"></i>Status
                        </h6>
                        <label class="form-label">Accessory Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" {{ old('status', $accessory->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status', $accessory->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="discontinued" {{ old('status', $accessory->status ?? '') === 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                @if(isset($accessory))
                    <div class="card mb-4 border-0 bg-light">
                        <div class="card-body p-3">
                            <h6 class="fw-semibold mb-2 text-muted small text-uppercase">Current Stock</h6>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small text-muted">Available</span>
                                <strong class="text-{{ $accessory->stock_status_color }}">{{ $accessory->available_quantity }}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span class="small text-muted">Issued</span>
                                <strong>{{ $accessory->issued_quantity }}</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="small text-muted">Total</span>
                                <strong>{{ $accessory->total_quantity }}</strong>
                            </div>
                            <div class="mt-2 pt-2 border-top">
                                <span class="badge bg-{{ $accessory->stock_status_color }}">{{ $accessory->stock_status_label }}</span>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body p-4">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-save me-1"></i>{{ isset($accessory) ? 'Update Accessory' : 'Create Accessory' }}
                        </button>
                        <a href="{{ isset($accessory) ? route('accessories.show', $accessory) : route('accessories.index') }}"
                           class="btn btn-outline-secondary w-100">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const trackingType = document.getElementById('trackingType');
        const openingStockWrap = document.getElementById('openingStockWrap');
        const serialNumbersWrap = document.getElementById('serialNumbersWrap');

        if (!trackingType || !openingStockWrap || !serialNumbersWrap) {
            return;
        }

        const toggleSerializedInputs = () => {
            const isSerialized = trackingType.value === 'serialized';
            openingStockWrap.classList.toggle('d-none', isSerialized);
            serialNumbersWrap.classList.toggle('d-none', !isSerialized);
        };

        trackingType.addEventListener('change', toggleSerializedInputs);
        toggleSerializedInputs();
    });
    </script>
@endsection