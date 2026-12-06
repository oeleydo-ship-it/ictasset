@extends('layouts.app')
@section('title', isset($asset_model) ? 'Edit Model: ' . $asset_model->name : 'Add New Model')

@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($asset_model) ? 'Edit Model: ' . $asset_model->name : 'Add New Model' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('asset-models.index') }}">Models</a></li>
                <li class="breadcrumb-item active">{{ isset($asset_model) ? 'Edit' : 'Add' }}</li>
            </ol>
        </nav>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ isset($asset_model) ? route('asset-models.update', $asset_model) : route('asset-models.store') }}" enctype="multipart/form-data">
        @csrf
        @if(isset($asset_model)) @method('PUT') @endif

        {{-- Basic Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $asset_model->name ?? '') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Brand <span class="text-danger">*</span></label>
                        <select name="brand_id" class="form-select @error('brand_id') is-invalid @enderror" required>
                            <option value="">Select Brand</option>
                            @foreach($brands as $b)
                                <option value="{{ $b->id }}" {{ old('brand_id', $asset_model->brand_id ?? '') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                        @error('brand_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                            <option value="">Select Category</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ old('category_id', $asset_model->category_id ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Models\AssetModel::STATUSES as $status)
                                <option value="{{ $status }}" {{ old('status', $asset_model->status ?? 'active') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $asset_model->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Product Identification --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-upc-scan me-2 text-primary"></i>Product Identification</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Model Number</label>
                        <input type="text" name="model_number" class="form-control" value="{{ old('model_number', $asset_model->model_number ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Series</label>
                        <input type="text" name="series" class="form-control" value="{{ old('series', $asset_model->series ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">SKU</label>
                        <input type="text" name="sku" class="form-control" value="{{ old('sku', $asset_model->sku ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Part Number</label>
                        <input type="text" name="part_number" class="form-control" value="{{ old('part_number', $asset_model->part_number ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Release Year</label>
                        <input type="number" name="release_year" class="form-control" min="1900" max="{{ date('Y') + 5 }}" value="{{ old('release_year', $asset_model->release_year ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End of Life Date</label>
                        <input type="date" name="end_of_life_date" class="form-control" value="{{ old('end_of_life_date', isset($asset_model) && $asset_model->end_of_life_date ? $asset_model->end_of_life_date->format('Y-m-d') : '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Defaults --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Defaults</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Default Warranty (months)</label>
                        <input type="number" name="default_warranty_months" class="form-control" min="0" value="{{ old('default_warranty_months', $asset_model->default_warranty_months ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Useful Life (years)</label>
                        <input type="number" name="useful_life_years" class="form-control" min="0" max="50" value="{{ old('useful_life_years', $asset_model->useful_life_years ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Depreciation Rate (%)</label>
                        <input type="number" name="default_depreciation_rate" class="form-control" min="0" max="100" step="0.01" value="{{ old('default_depreciation_rate', $asset_model->default_depreciation_rate ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Specifications --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-cpu me-2 text-primary"></i>Specifications</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Specification Summary</label>
                        <textarea name="specification_summary" class="form-control" rows="4" placeholder="e.g. CPU: Intel i7-13700H, RAM: 16GB DDR5, Storage: 512GB NVMe SSD...">{{ old('specification_summary', $asset_model->specification_summary ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Media & Attachments --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-image me-2 text-primary"></i>Media & Attachments</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control @error('image') is-invalid @enderror" accept="image/*">
                        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(isset($asset_model) && $asset_model->image)
                            <div class="mt-2"><img src="{{ Storage::disk('public')->url($asset_model->image) }}" alt="" style="max-height:60px" class="rounded"></div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Datasheet</label>
                        <input type="file" name="datasheet" class="form-control @error('datasheet') is-invalid @enderror" accept=".pdf,.doc,.docx,.xls,.xlsx">
                        @error('datasheet')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(isset($asset_model) && $asset_model->datasheet)
                            <div class="mt-2"><a href="{{ Storage::disk('public')->url($asset_model->datasheet) }}" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i>View Datasheet</a></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Extra Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-journal-text me-2 text-primary"></i>Extra Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="4">{{ old('notes', $asset_model->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ isset($asset_model) ? 'Update Model' : 'Save Model' }}</button>
            <a href="{{ route('asset-models.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
@endsection