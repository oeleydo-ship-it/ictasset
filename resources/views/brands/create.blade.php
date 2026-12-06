@extends('layouts.app')
@section('title', isset($brand) ? 'Edit Brand' : 'Add Brand')

@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($brand) ? 'Edit Brand: ' . $brand->name : 'Add New Brand' }}</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('brands.index') }}">Brands</a></li>
                <li class="breadcrumb-item active">{{ isset($brand) ? 'Edit' : 'Add' }}</li>
            </ol>
        </nav>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ isset($brand) ? route('brands.update', $brand) : route('brands.store') }}" enctype="multipart/form-data">
        @csrf
        @if(isset($brand)) @method('PUT') @endif

        {{-- Basic Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $brand->name ?? '') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $brand->code ?? '') }}">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(\App\Models\Brand::STATUSES as $status)
                                <option value="{{ $status }}" {{ old('status', $brand->status ?? 'active') === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Country</label>
                        <input type="text" name="country" class="form-control" value="{{ old('country', $brand->country ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Logo</label>
                        <input type="file" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/*">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if(isset($brand) && $brand->logo)
                            <div class="mt-2"><img src="{{ Storage::disk('public')->url($brand->logo) }}" alt="" style="max-height:40px"></div>
                        @endif
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3">{{ old('description', $brand->description ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Website & Support --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-globe me-2 text-primary"></i>Website & Support</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Website</label>
                        <input type="url" name="website" class="form-control @error('website') is-invalid @enderror" value="{{ old('website', $brand->website ?? '') }}" placeholder="https://...">
                        @error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Support Website</label>
                        <input type="url" name="support_website" class="form-control @error('support_website') is-invalid @enderror" value="{{ old('support_website', $brand->support_website ?? '') }}" placeholder="https://support...">
                        @error('support_website')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Support Email</label>
                        <input type="email" name="support_email" class="form-control @error('support_email') is-invalid @enderror" value="{{ old('support_email', $brand->support_email ?? '') }}">
                        @error('support_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Support Phone</label>
                        <input type="text" name="support_phone" class="form-control" value="{{ old('support_phone', $brand->support_phone ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Defaults --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>Defaults</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Default Warranty (months)</label>
                        <input type="number" name="default_warranty_months" class="form-control" min="0" value="{{ old('default_warranty_months', $brand->default_warranty_months ?? '') }}">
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
                        <textarea name="notes" class="form-control" rows="4">{{ old('notes', $brand->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ isset($brand) ? 'Update Brand' : 'Save Brand' }}</button>
            <a href="{{ route('brands.index') }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
@endsection