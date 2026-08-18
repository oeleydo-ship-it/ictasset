@extends('layouts.app')
@section('title', isset($asset) ? 'Edit Asset' : 'Add New Asset')

@push('styles')
<style>
    .src-badge { font-size: .65rem; padding: 2px 6px; border-radius: 3px; margin-left: 4px; vertical-align: middle; font-weight: 500; }
    .src-category { background: #e8f5e9; color: #2e7d32; }
    .src-brand { background: #e3f2fd; color: #1565c0; }
    .src-model { background: #fff3e0; color: #e65100; }
    .src-manual { background: #f3e5f5; color: #7b1fa2; }
    .field-wrapper { position: relative; }
    .field-wrapper .src-indicator { position: absolute; right: 8px; top: 0; }
    .defaults-preview { font-size: .85rem; }
    .defaults-preview .preview-row { display: flex; justify-content: space-between; padding: 4px 0; border-bottom: 1px solid #f0f0f0; }
    .defaults-preview .preview-row:last-child { border-bottom: none; }
    #warningsBox .alert { margin-bottom: 0; }
</style>
@endpush

@section('content')
    @php $editing = isset($asset); @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $editing ? 'Edit Asset: ' . $asset->name : 'Add New Asset' }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.index') }}">Assets</a></li>
                    @if($editing)
                        <li class="breadcrumb-item"><a href="{{ route('assets.show', $asset) }}">{{ $asset->asset_code }}</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $editing ? 'Edit' : 'New' }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <button type="button" id="btnReapplyDefaults" class="btn btn-outline-primary btn-sm" title="Reapply defaults from Category/Brand/Model">
                <i class="bi bi-arrow-repeat me-1"></i>Reapply Defaults
            </button>
            <a href="{{ $editing ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Warnings box for model-brand-category mismatch --}}
    <div id="warningsBox" class="mb-3" style="display:none"></div>

    <div class="row">
    <div class="col-lg-9">

    <form method="POST" id="assetForm"
          action="{{ $editing ? route('assets.update', $asset) : route('assets.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if($editing) @method('PUT') @endif

        {{-- 1. Basic Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-box-seam me-2 text-primary"></i>Basic Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Asset Code <span class="text-danger req-asset-code">*</span></label>
                        <input type="text" name="asset_code" class="form-control font-monospace @error('asset_code') is-invalid @enderror"
                               value="{{ old('asset_code', $asset->asset_code ?? $assetCode ?? '') }}" required {{ $editing ? 'readonly' : '' }}>
                        @error('asset_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <div class="field-wrapper">
                            <label class="form-label">Asset Name <span class="text-danger">*</span></label>
                            <span class="src-indicator" data-field="name"></span>
                        </div>
                        <input type="text" name="name" class="form-control df-field @error('name') is-invalid @enderror"
                               value="{{ old('name', $asset->name ?? '') }}" required placeholder="e.g., Dell Latitude 5540 Laptop">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Asset Type</label>
                        <input type="text" name="asset_type" class="form-control"
                               value="{{ old('asset_type', $asset->asset_type ?? '') }}" placeholder="e.g., Laptop, Server, Printer">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select name="category_id" id="categorySelect" class="form-select df-trigger">
                            <option value="">Select Category</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}" {{ old('category_id', $asset->category_id ?? '') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Brand</label>
                        <select name="brand_id" id="brandSelect" class="form-select df-trigger">
                            <option value="">Select Brand</option>
                            @foreach($brands as $brand)
                                <option value="{{ $brand->id }}" {{ old('brand_id', $asset->brand_id ?? '') == $brand->id ? 'selected' : '' }}>{{ $brand->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Model</label>
                        <select name="asset_model_id" id="modelSelect" class="form-select df-trigger">
                            <option value="">Select Model</option>
                            @foreach($assetModels as $model)
                                <option value="{{ $model->id }}" data-brand="{{ $model->brand_id }}" data-category="{{ $model->category_id }}" {{ old('asset_model_id', $asset->asset_model_id ?? '') == $model->id ? 'selected' : '' }}>{{ $model->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Serial Number</label>
                        <input type="text" name="serial_number" class="form-control" value="{{ old('serial_number', $asset->serial_number ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Service Tag</label>
                        <input type="text" name="service_tag" class="form-control" value="{{ old('service_tag', $asset->service_tag ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Barcode</label>
                        <input type="text" name="barcode" class="form-control" value="{{ old('barcode', $asset->barcode ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Models\Asset::statusLabels() as $s => $label)
                                <option value="{{ $s }}" {{ old('status', $asset->status ?? 'available') == $s ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Condition <span class="text-danger">*</span></label>
                        <select name="condition" class="form-select" required>
                            @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                                <option value="{{ $c }}" {{ old('condition', $asset->condition ?? 'good') == $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Ownership</label>
                        <select name="ownership_type" class="form-select">
                            @foreach(['owned','leased','rented'] as $o)
                                <option value="{{ $o }}" {{ old('ownership_type', $asset->ownership_type ?? 'owned') == $o ? 'selected' : '' }}>{{ ucfirst($o) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Criticality</label>
                        <select name="criticality_level" class="form-select">
                            @foreach(['low','medium','high'] as $cl)
                                <option value="{{ $cl }}" {{ old('criticality_level', $asset->criticality_level ?? 'medium') == $cl ? 'selected' : '' }}>{{ ucfirst($cl) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief description...">{{ old('description', $asset->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Assignment & Location --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-geo-alt me-2 text-primary"></i>Assignment & Location
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Assigned Employee</label>
                        <select name="employee_id" class="form-select">
                            <option value="">None</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ old('employee_id', $asset->employee_id ?? '') == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Full Hierarchical Location</label>
                        <select name="location_id" class="form-select">
                            <option value="">Select Location</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('location_id', $asset->location_id ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->selection_label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $asset->department_id ?? '') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Purchase & Warranty --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-cart me-2 text-primary"></i>Purchase & Warranty
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}" {{ old('supplier_id', $asset->supplier_id ?? '') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', isset($asset) && $asset->purchase_date ? $asset->purchase_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Delivery Date</label>
                        <input type="date" name="delivery_date" class="form-control" value="{{ old('delivery_date', isset($asset) && $asset->delivery_date ? $asset->delivery_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Purchase Cost</label>
                        <input type="number" name="purchase_cost" class="form-control" step="0.01" min="0" value="{{ old('purchase_cost', $asset->purchase_cost ?? '') }}" placeholder="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Invoice Number</label>
                        <input type="text" name="invoice_number" class="form-control" value="{{ old('invoice_number', $asset->invoice_number ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">PO Number</label>
                        <input type="text" name="po_number" class="form-control" value="{{ old('po_number', $asset->po_number ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Warranty Start</label>
                        <input type="date" name="warranty_start" class="form-control" value="{{ old('warranty_start', isset($asset) && $asset->warranty_start ? $asset->warranty_start->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Warranty End</label>
                        <input type="date" name="warranty_end" class="form-control" value="{{ old('warranty_end', isset($asset) && $asset->warranty_end ? $asset->warranty_end->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Warranty Type</label>
                        <input type="text" name="warranty_type" class="form-control" value="{{ old('warranty_type', $asset->warranty_type ?? '') }}" placeholder="e.g., On-site, Return-to-base">
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Technical Specs --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-cpu me-2 text-primary"></i>Technical Specifications
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Operating System</label>
                        <input type="text" name="operating_system" class="form-control" value="{{ old('operating_system', $asset->operating_system ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">OS Version</label>
                        <input type="text" name="os_version" class="form-control" value="{{ old('os_version', $asset->os_version ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Processor</label>
                        <input type="text" name="processor" class="form-control" value="{{ old('processor', $asset->processor ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">RAM</label>
                        <input type="text" name="ram" class="form-control" value="{{ old('ram', $asset->ram ?? '') }}" placeholder="e.g., 16 GB">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Storage</label>
                        <input type="text" name="storage_capacity" class="form-control" value="{{ old('storage_capacity', $asset->storage_capacity ?? '') }}" placeholder="e.g., 512 GB SSD">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Graphics</label>
                        <input type="text" name="graphics" class="form-control" value="{{ old('graphics', $asset->graphics ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Hostname</label>
                        <input type="text" name="hostname" class="form-control" value="{{ old('hostname', $asset->hostname ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">IP Address</label>
                        <input type="text" name="ip_address" class="form-control" value="{{ old('ip_address', $asset->ip_address ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">MAC Address</label>
                        <input type="text" name="mac_address" class="form-control" value="{{ old('mac_address', $asset->mac_address ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">BIOS Version</label>
                        <input type="text" name="bios_version" class="form-control" value="{{ old('bios_version', $asset->bios_version ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Finance --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-currency-dollar me-2 text-primary"></i>Finance & Depreciation
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Depreciation Method</label>
                        <select name="depreciation_method" class="form-select">
                            <option value="">None</option>
                            <option value="straight_line"     {{ old('depreciation_method', $asset->depreciation_method ?? '') == 'straight_line'     ? 'selected' : '' }}>Straight Line</option>
                            <option value="declining_balance" {{ old('depreciation_method', $asset->depreciation_method ?? '') == 'declining_balance' ? 'selected' : '' }}>Declining Balance</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Depreciation Rate (%)</label>
                        <input type="number" name="depreciation_rate" class="form-control" step="0.01" min="0" max="100"
                               value="{{ old('depreciation_rate', $asset->depreciation_rate ?? 20) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Depreciation Start</label>
                        <input type="date" name="depreciation_start_date" class="form-control"
                               value="{{ old('depreciation_start_date', isset($asset) && $asset->depreciation_start_date ? $asset->depreciation_start_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Useful Life (years)</label>
                        <input type="number" name="useful_life_years" class="form-control" min="1" max="50"
                               value="{{ old('useful_life_years', $asset->useful_life_years ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Salvage Value</label>
                        <input type="number" name="salvage_value" class="form-control" step="0.01" min="0"
                               value="{{ old('salvage_value', $asset->salvage_value ?? '') }}" placeholder="0.00">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cost Center</label>
                        <input type="text" name="cost_center" class="form-control" value="{{ old('cost_center', $asset->cost_center ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- 6. Security & Compliance --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-shield-check me-2 text-primary"></i>Security & Compliance
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="hidden" name="encrypted" value="0">
                            <input type="checkbox" name="encrypted" class="form-check-input" value="1"
                                   {{ old('encrypted', $asset->encrypted ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label">Encrypted</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="hidden" name="antivirus_installed" value="0">
                            <input type="checkbox" name="antivirus_installed" class="form-check-input" value="1"
                                   {{ old('antivirus_installed', $asset->antivirus_installed ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label">Antivirus Installed</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="hidden" name="domain_joined" value="0">
                            <input type="checkbox" name="domain_joined" class="form-check-input" value="1"
                                   {{ old('domain_joined', $asset->domain_joined ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label">Domain Joined</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-check mt-2">
                            <input type="hidden" name="mdm_enrolled" value="0">
                            <input type="checkbox" name="mdm_enrolled" class="form-check-input" value="1"
                                   {{ old('mdm_enrolled', $asset->mdm_enrolled ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label">MDM Enrolled</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Compliance Status</label>
                        <input type="text" name="compliance_status" class="form-control"
                               value="{{ old('compliance_status', $asset->compliance_status ?? '') }}" placeholder="e.g., Compliant, Non-compliant">
                    </div>
                </div>
            </div>
        </div>

        {{-- 7. Extra Information --}}
        <div class="card mb-4">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-card-text me-2 text-primary"></i>Extra Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Asset Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        @if($editing && $asset->image)
                            <small class="text-muted">Current: {{ basename($asset->image) }}</small>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Documents</label>
                        <input type="file" name="documents[]" class="form-control" multiple>
                        <small class="text-muted">Invoices, warranty docs, etc.</small>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Additional notes...">{{ old('notes', $asset->notes ?? '') }}</textarea>
                    </div>

                    @include('partials.custom-fields-form', ['customFields' => $customFields, 'customFieldValues' => $customFieldValues ?? collect()])
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mb-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i>{{ $editing ? 'Update Asset' : 'Save Asset' }}
            </button>
            <a href="{{ $editing ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>

    </div>{{-- end col-lg-9 --}}

    {{-- Right Sidebar: Resolved Defaults Preview --}}
    <div class="col-lg-3">
        <div class="card mb-3 position-sticky" style="top:80px">
            <div class="card-header fw-semibold bg-transparent py-2">
                <i class="bi bi-lightning me-1 text-warning"></i>Resolved Defaults
            </div>
            <div class="card-body p-2 defaults-preview" id="defaultsPreview">
                <div class="text-muted small text-center py-3" id="previewEmpty">Select Category, Brand, or Model to see defaults</div>
                <div id="previewContent" style="display:none"></div>
            </div>
            <div class="card-footer bg-transparent py-2">
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-outline-primary btn-sm w-100" id="btnApplyDefaults"><i class="bi bi-check2 me-1"></i>Apply Defaults</button>
                </div>
                <div class="mt-1">
                    <small class="text-muted">Only fills empty or auto-filled fields</small>
                </div>
            </div>
        </div>

        {{-- Inheritance Legend --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent py-2">
                <i class="bi bi-info-circle me-1 text-primary"></i>Legend
            </div>
            <div class="card-body p-2 small">
                <div class="mb-1"><span class="src-badge src-category">Category</span> Base default</div>
                <div class="mb-1"><span class="src-badge src-brand">Brand</span> Overrides category</div>
                <div class="mb-1"><span class="src-badge src-model">Model</span> Highest priority</div>
                <div><span class="src-badge src-manual">Manual</span> Edited by you</div>
            </div>
        </div>

        @if($editing)
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent py-2">
                <i class="bi bi-arrow-repeat me-1 text-primary"></i>Edit Options
            </div>
            <div class="card-body p-2">
                <button type="button" class="btn btn-outline-warning btn-sm w-100 mb-1" id="btnReapplyModel"><i class="bi bi-cpu me-1"></i>Reapply Model Defaults</button>
                <button type="button" class="btn btn-outline-info btn-sm w-100 mb-1" id="btnReapplyAll"><i class="bi bi-layers me-1"></i>Reapply All Defaults</button>
                <small class="text-muted d-block mt-1">Will only overwrite auto-filled fields, not manually edited ones.</small>
            </div>
        </div>
        @endif
    </div>
    </div>{{-- end row --}}
@endsection

@push('scripts')
<script>
(function() {
    const RESOLVE_URL = '{{ route("api.resolve-asset-defaults") }}';
    const IS_EDITING = {{ $editing ? 'true' : 'false' }};

    const categorySelect = document.getElementById('categorySelect');
    const brandSelect    = document.getElementById('brandSelect');
    const modelSelect    = document.getElementById('modelSelect');

    if (!categorySelect || !brandSelect || !modelSelect) return;

    // ── Track field state: 'pristine' | 'autofilled' | 'manual' ──
    const fieldState = {};
    const autofilledValues = {};  // stores last auto-filled value per field

    // Fields that can be auto-filled
    const FILLABLE_FIELDS = [
        'useful_life_years', 'depreciation_rate', 'depreciation_method',
        'default_warranty_months'
    ];
    const DISPLAY_NAMES = {
        'default_warranty_months': 'Warranty',
        'useful_life_years': 'Useful Life',
        'depreciation_rate': 'Depreciation Rate',
        'depreciation_method': 'Depreciation Method',
        'maintenance_interval_days': 'Maintenance Interval',
        'brand_id': 'Brand',
        'category_id': 'Category',
        'specification_summary': 'Specifications',
        'model_number': 'Model Number',
        'series': 'Series',
        'sku': 'SKU',
        'part_number': 'Part Number',
        '_name_suggestion': 'Name Suggestion',
        '_description_suggestion': 'Description Suggestion',
    };

    // Initialize field states
    function initFieldStates() {
        FILLABLE_FIELDS.forEach(name => {
            const el = document.querySelector('[name="' + name + '"]');
            if (el) {
                fieldState[name] = (IS_EDITING && el.value) ? 'manual' : (el.value ? 'pristine' : 'pristine');
            }
        });
    }

    // Track manual edits
    document.querySelectorAll('.form-control, .form-select').forEach(el => {
        if (!el.name || el.classList.contains('df-trigger')) return;
        el.addEventListener('input', function() {
            if (fieldState[this.name] === 'autofilled') {
                if (this.value !== autofilledValues[this.name]) {
                    fieldState[this.name] = 'manual';
                    updateSourceBadge(this.name, 'manual');
                }
            } else if (fieldState[this.name] === 'pristine' && this.value) {
                fieldState[this.name] = 'manual';
            }
        });
        el.addEventListener('change', function() {
            if (fieldState[this.name] === 'autofilled') {
                if (this.value !== autofilledValues[this.name]) {
                    fieldState[this.name] = 'manual';
                    updateSourceBadge(this.name, 'manual');
                }
            } else if (fieldState[this.name] === 'pristine' && this.value) {
                fieldState[this.name] = 'manual';
            }
        });
    });

    // ── Model options for client-side brand filtering ──
    const allModelOptions = Array.from(modelSelect.options).map(opt => ({
        value: opt.value,
        text: opt.text,
        brand: opt.dataset.brand || '',
        category: opt.dataset.category || '',
        selected: opt.selected
    }));

    function filterModels() {
        const brandId = brandSelect.value;
        const currentVal = modelSelect.value;
        modelSelect.innerHTML = '<option value="">Select Model</option>';

        allModelOptions.forEach(opt => {
            if (!opt.value) return;
            if (!brandId || opt.brand === brandId) {
                const o = document.createElement('option');
                o.value = opt.value;
                o.textContent = opt.text;
                o.dataset.brand = opt.brand;
                o.dataset.category = opt.category;
                if (opt.value === currentVal) o.selected = true;
                modelSelect.appendChild(o);
            }
        });
    }

    // ── Source badge helper ──
    function updateSourceBadge(fieldName, source) {
        const indicator = document.querySelector('.src-indicator[data-field="' + fieldName + '"]');
        if (!indicator) return;
        const cls = source === 'manual' ? 'src-manual' : 'src-' + source;
        const label = source.charAt(0).toUpperCase() + source.slice(1);
        indicator.innerHTML = '<span class="src-badge ' + cls + '">' + label + '</span>';
    }

    // ── Fill a single field (respects manual override) ──
    function fillField(name, value, source, force) {
        const el = document.querySelector('[name="' + name + '"]');
        if (!el) return;
        if (!value && value !== 0) return;

        const state = fieldState[name];
        // Only fill if: force mode, or field is pristine/autofilled, or empty
        if (!force && state === 'manual') return;

        const strVal = String(value);
        if (el.tagName === 'SELECT') {
            // For selects, set value if option exists
            const opt = el.querySelector('option[value="' + strVal + '"]');
            if (opt) el.value = strVal;
        } else {
            el.value = strVal;
        }
        fieldState[name] = 'autofilled';
        autofilledValues[name] = strVal;
        updateSourceBadge(name, source);
    }

    // ── Resolve defaults via AJAX ──
    let lastResolveData = null;

    function resolveDefaults(force) {
        const params = new URLSearchParams();
        if (categorySelect.value) params.set('category_id', categorySelect.value);
        if (brandSelect.value) params.set('brand_id', brandSelect.value);
        if (modelSelect.value) params.set('model_id', modelSelect.value);

        if (!categorySelect.value && !brandSelect.value && !modelSelect.value) {
            clearPreview();
            return;
        }

        fetch(RESOLVE_URL + '?' + params.toString())
            .then(r => r.json())
            .then(data => {
                lastResolveData = data;
                applyDefaults(data, force || false);
                updatePreview(data);
                showWarnings(data.warnings || []);
                updateRequiredIndicators(data.rules || {});
            })
            .catch(err => console.error('Resolve defaults error:', err));
    }

    function applyDefaults(data, force) {
        const d = data.defaults || {};
        const s = data.sources || {};

        // Auto-set brand/category from model
        if (d.brand_id && s.brand_id === 'model') {
            fillField('brand_id', d.brand_id, 'model', force);
        }
        if (d.category_id && s.category_id === 'model') {
            fillField('category_id', d.category_id, 'model', force);
        }

        // Fill inheritable fields
        if (d.useful_life_years) fillField('useful_life_years', d.useful_life_years, s.useful_life_years || 'category', force);
        if (d.depreciation_rate !== undefined && d.depreciation_rate !== null) fillField('depreciation_rate', d.depreciation_rate, s.depreciation_rate || 'category', force);
        if (d.depreciation_method) fillField('depreciation_method', d.depreciation_method, s.depreciation_method || 'category', force);
    }

    // ── Preview panel ──
    function updatePreview(data) {
        const d = data.defaults || {};
        const s = data.sources || {};
        const previewContent = document.getElementById('previewContent');
        const previewEmpty = document.getElementById('previewEmpty');

        let html = '';

        const addRow = (label, value, source) => {
            if (!value && value !== 0) return;
            const cls = 'src-' + source;
            html += '<div class="preview-row"><span>' + label + '</span><span><strong>' + value + '</strong> <span class="src-badge ' + cls + '">' + source + '</span></span></div>';
        };

        if (d.default_warranty_months) addRow('Warranty', d.default_warranty_months + ' mo', s.default_warranty_months);
        if (d.useful_life_years) addRow('Useful Life', d.useful_life_years + ' yr', s.useful_life_years);
        if (d.depreciation_rate !== undefined && d.depreciation_rate !== null) addRow('Depreciation', d.depreciation_rate + '%', s.depreciation_rate);
        if (d.depreciation_method) addRow('Depr. Method', d.depreciation_method.replace('_', ' '), s.depreciation_method);
        if (d.maintenance_interval_days) addRow('Maint. Interval', d.maintenance_interval_days + ' days', s.maintenance_interval_days);
        if (d.specification_summary) addRow('Specs', '<small>' + d.specification_summary.substring(0, 60) + '...</small>', s.specification_summary);
        if (d.model_number) addRow('Model #', d.model_number, s.model_number);
        if (d._name_suggestion) addRow('Name Suggestion', d._name_suggestion, s._name_suggestion);

        // Rules
        const rules = data.rules || {};
        let rulesHtml = '';
        if (rules.requires_serial) rulesHtml += '<span class="badge bg-danger me-1">Serial Required</span>';
        if (rules.requires_purchase_date) rulesHtml += '<span class="badge bg-warning text-dark me-1">Purchase Date Required</span>';
        if (rules.requires_warranty) rulesHtml += '<span class="badge bg-warning text-dark me-1">Warranty Required</span>';
        if (rulesHtml) html += '<div class="mt-2 pt-2 border-top">' + rulesHtml + '</div>';

        if (html) {
            previewContent.innerHTML = html;
            previewContent.style.display = 'block';
            previewEmpty.style.display = 'none';
        } else {
            clearPreview();
        }
    }

    function clearPreview() {
        document.getElementById('previewContent').style.display = 'none';
        document.getElementById('previewEmpty').style.display = 'block';
    }

    function showWarnings(warnings) {
        const box = document.getElementById('warningsBox');
        if (!warnings.length) { box.style.display = 'none'; return; }
        box.innerHTML = warnings.map(w => '<div class="alert alert-warning py-2 small"><i class="bi bi-exclamation-triangle me-1"></i>' + w + '</div>').join('');
        box.style.display = 'block';
    }

    function updateRequiredIndicators(rules) {
        // Serial
        const serialLabel = document.querySelector('[name="serial_number"]')?.closest('.col-md-3')?.querySelector('.form-label');
        if (serialLabel) {
            const star = serialLabel.querySelector('.text-danger');
            if (rules.requires_serial) {
                if (!star) serialLabel.insertAdjacentHTML('beforeend', ' <span class="text-danger">*</span>');
            } else {
                if (star) star.remove();
            }
        }
    }

    // ── Event listeners ──

    categorySelect.addEventListener('change', function() {
        resolveDefaults(false);
    });

    brandSelect.addEventListener('change', function() {
        filterModels();
        resolveDefaults(false);
        // Auto-select if only one model
        if (modelSelect.options.length === 2) {
            modelSelect.selectedIndex = 1;
            modelSelect.dispatchEvent(new Event('change'));
        }
    });

    modelSelect.addEventListener('change', function() {
        resolveDefaults(false);
    });

    // Apply Defaults button (fills empty/autofilled only)
    document.getElementById('btnApplyDefaults')?.addEventListener('click', function() {
        if (lastResolveData) applyDefaults(lastResolveData, false);
    });

    // Reapply Defaults button (forces all autofilled fields)
    document.getElementById('btnReapplyDefaults')?.addEventListener('click', function() {
        if (confirm('Reapply defaults? This will overwrite auto-filled fields but not manually edited ones.')) {
            resolveDefaults(false);
        }
    });

    // Edit-mode reapply buttons
    document.getElementById('btnReapplyModel')?.addEventListener('click', function() {
        if (confirm('Reapply model defaults? Auto-filled fields will be updated.')) {
            resolveDefaults(false);
        }
    });
    document.getElementById('btnReapplyAll')?.addEventListener('click', function() {
        if (confirm('Reapply ALL defaults? This will overwrite auto-filled fields.')) {
            // Reset autofilled fields to pristine so they get overwritten
            Object.keys(fieldState).forEach(k => {
                if (fieldState[k] === 'autofilled') fieldState[k] = 'pristine';
            });
            resolveDefaults(false);
        }
    });

    // ── Init ──
    initFieldStates();
    filterModels();

    // On page load, if selections exist, resolve
    if (categorySelect.value || brandSelect.value || modelSelect.value) {
        resolveDefaults(false);
    }
})();
</script>
@endpush