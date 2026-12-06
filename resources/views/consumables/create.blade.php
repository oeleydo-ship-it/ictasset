@extends('layouts.app')
@section('title', isset($consumable) ? 'Edit Consumable' : 'Add Consumable')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($consumable) ? 'Edit: ' . $consumable->name : 'Add New Consumable' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('consumables.index') }}">Consumables</a></li>
                <li class="breadcrumb-item active">{{ isset($consumable) ? 'Edit' : 'Add New' }}</li>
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

    <form action="{{ isset($consumable) ? route('consumables.update', $consumable) : route('consumables.store') }}"
          method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($consumable)) @method('PUT') @endif

        <div class="row g-4">
            {{-- ===================== LEFT COLUMN ===================== --}}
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
                                    value="{{ old('name', $consumable->name ?? '') }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">SKU / Item Code</label>
                                <input type="text" name="sku" class="form-control @error('sku') is-invalid @enderror"
                                    value="{{ old('sku', $consumable->sku ?? '') }}" placeholder="e.g. SKU-001">
                                @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Barcode / QR Code</label>
                                <input type="text" name="barcode" class="form-control"
                                    value="{{ old('barcode', $consumable->barcode ?? '') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Compatible Device</label>
                                <input type="text" name="compatible_device" class="form-control"
                                    value="{{ old('compatible_device', $consumable->compatible_device ?? '') }}"
                                    placeholder="e.g. HP LaserJet 1020">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Category <span class="text-danger">*</span></label>
                                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                                    <option value="">Select Category</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" {{ old('category_id', $consumable->category_id ?? '') == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Brand</label>
                                <select name="brand_id" class="form-select">
                                    <option value="">Select Brand</option>
                                    @foreach($brands as $b)
                                        <option value="{{ $b->id }}" {{ old('brand_id', $consumable->brand_id ?? '') == $b->id ? 'selected' : '' }}>
                                            {{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Supplier</label>
                                <select name="supplier_id" class="form-select">
                                    <option value="">Select Supplier</option>
                                    @foreach($suppliers as $s)
                                        <option value="{{ $s->id }}" {{ old('supplier_id', $consumable->supplier_id ?? '') == $s->id ? 'selected' : '' }}>
                                            {{ $s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Stock Information --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-boxes me-2 text-primary"></i>Stock Information
                        </h6>
                        <div class="row g-3">
                            @if(!isset($consumable))
                                <div class="col-md-4">
                                    <label class="form-label">Opening Stock</label>
                                    <input type="number" name="opening_stock" class="form-control"
                                        value="{{ old('opening_stock', 0) }}" min="0">
                                    <div class="form-text">Initial quantity on hand when creating.</div>
                                </div>
                            @endif
                            <div class="col-md-4">
                                <label class="form-label">Unit of Measure <span class="text-danger">*</span></label>
                                <select name="unit_of_measure" class="form-select" required>
                                    @foreach(['piece','box','pack','bottle','cartridge','ream','roll','set','pair','unit','bag','litre'] as $uom)
                                        <option value="{{ $uom }}" {{ old('unit_of_measure', $consumable->unit_of_measure ?? 'piece') === $uom ? 'selected' : '' }}>
                                            {{ ucfirst($uom) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Min Stock Level <span class="text-danger">*</span></label>
                                <input type="number" name="min_stock_level"
                                    class="form-control @error('min_stock_level') is-invalid @enderror"
                                    value="{{ old('min_stock_level', $consumable->min_stock_level ?? 5) }}" min="0" required>
                                @error('min_stock_level')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Reorder Point</label>
                                <input type="number" name="reorder_point" class="form-control"
                                    value="{{ old('reorder_point', $consumable->reorder_point ?? 0) }}" min="0">
                                <div class="form-text">Trigger restocking when stock hits this level.</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Max Stock Level</label>
                                <input type="number" name="max_stock_level" class="form-control"
                                    value="{{ old('max_stock_level', $consumable->max_stock_level ?? '') }}" min="0">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Purchase Information --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-receipt me-2 text-primary"></i>Purchase Information
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Unit Price ($)</label>
                                <input type="number" step="0.01" name="unit_price" class="form-control"
                                    value="{{ old('unit_price', $consumable->unit_price ?? '0.00') }}" min="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Last Purchase Cost ($)</label>
                                <input type="number" step="0.01" name="last_purchase_cost" class="form-control"
                                    value="{{ old('last_purchase_cost', $consumable->last_purchase_cost ?? '') }}" min="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Purchase Date</label>
                                <input type="date" name="purchase_date" class="form-control"
                                    value="{{ old('purchase_date', isset($consumable) && $consumable->purchase_date ? $consumable->purchase_date->format('Y-m-d') : '') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Invoice Number</label>
                                <input type="text" name="invoice_number" class="form-control"
                                    value="{{ old('invoice_number', $consumable->invoice_number ?? '') }}">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Location & Storage --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-geo-alt me-2 text-primary"></i>Location & Storage
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Location <span class="text-danger">*</span></label>
                                <select name="location_id" class="form-select @error('location_id') is-invalid @enderror" required>
                                    <option value="">Select Location</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" {{ old('location_id', $consumable->location_id ?? '') == $loc->id ? 'selected' : '' }}>
                                            {{ $loc->selection_label }}</option>
                                    @endforeach
                                </select>
                                @error('location_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Storage Bin / Shelf / Room</label>
                                <input type="text" name="storage_bin" class="form-control"
                                    value="{{ old('storage_bin', $consumable->storage_bin ?? '') }}"
                                    placeholder="e.g. Shelf A3, Cabinet 2, Room 201">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Notes --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-card-text me-2 text-primary"></i>Notes
                        </h6>
                        <textarea name="notes" class="form-control" rows="3"
                            placeholder="Additional notes about this consumable...">{{ old('notes', $consumable->notes ?? '') }}</textarea>
                    </div>
                </div>

                {{-- Custom Fields --}}
                @include('partials.custom-fields-form', [
                    'customFields' => $customFields ?? collect(),
                    'customFieldValues' => $customFieldValues ?? collect()
                ])

            </div>

            {{-- ===================== RIGHT COLUMN ===================== --}}
            <div class="col-lg-4">

                {{-- Status & Settings --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-gear me-2 text-primary"></i>Status & Settings
                        </h6>
                        <div class="mb-3">
                            <label class="form-label">Status <span class="text-danger">*</span></label>
                            <select name="status" class="form-select" required>
                                <option value="active" {{ old('status', $consumable->status ?? 'active') === 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $consumable->status ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="discontinued" {{ old('status', $consumable->status ?? '') === 'discontinued' ? 'selected' : '' }}>Discontinued</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Expiry Date <small class="text-muted">(if applicable)</small></label>
                            <input type="date" name="expiry_date" class="form-control"
                                value="{{ old('expiry_date', isset($consumable) && $consumable->expiry_date ? $consumable->expiry_date->format('Y-m-d') : '') }}">
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="track_quantity"
                                    id="trackQty" value="1"
                                    {{ old('track_quantity', $consumable->track_quantity ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium" for="trackQty">Track Quantity</label>
                            </div>
                            <div class="form-text">Enable stock level tracking for this item.</div>
                        </div>
                        <div class="mb-0">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="low_stock_alert"
                                    id="lowStockAlert" value="1"
                                    {{ old('low_stock_alert', $consumable->low_stock_alert ?? true) ? 'checked' : '' }}>
                                <label class="form-check-label fw-medium" for="lowStockAlert">Low Stock Alert</label>
                            </div>
                            <div class="form-text">Alert when stock drops below minimum level.</div>
                        </div>
                    </div>
                </div>

                {{-- Image --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-image me-2 text-primary"></i>Image
                        </h6>
                        @if(isset($consumable) && $consumable->image)
                            <div class="mb-3 text-center">
                                <img src="{{ Storage::disk('public')->url($consumable->image) }}" alt="Consumable Image"
                                    class="img-thumbnail rounded" style="max-height: 120px; max-width: 100%;">
                            </div>
                        @endif
                        <input type="file" name="image" class="form-control @error('image') is-invalid @enderror"
                            accept="image/jpeg,image/png,image/gif,image/webp">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">JPG, PNG, GIF, WEBP. Max 2MB.</div>
                    </div>
                </div>

                {{-- Attachment --}}
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2">
                            <i class="bi bi-paperclip me-2 text-primary"></i>Attachment
                        </h6>
                        @if(isset($consumable) && $consumable->attachment)
                            <div class="mb-2">
                                <a href="{{ Storage::disk('public')->url($consumable->attachment) }}" target="_blank"
                                    class="btn btn-outline-secondary btn-sm w-100">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i>View Current File
                                </a>
                            </div>
                        @endif
                        <input type="file" name="attachment"
                            class="form-control @error('attachment') is-invalid @enderror"
                            accept=".pdf,.doc,.docx,.xls,.xlsx">
                        @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">PDF, DOC, XLS. Max 5MB.</div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="card">
                    <div class="card-body p-4">
                        <button type="submit" class="btn btn-primary w-100 mb-2">
                            <i class="bi bi-save me-1"></i>{{ isset($consumable) ? 'Update Consumable' : 'Save Consumable' }}
                        </button>
                        <a href="{{ route('consumables.index') }}" class="btn btn-outline-secondary w-100">Cancel</a>
                    </div>
                </div>

            </div>
        </div>
    </form>
@endsection