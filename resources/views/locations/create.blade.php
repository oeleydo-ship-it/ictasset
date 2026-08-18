@extends('layouts.app')
@section('title', isset($location) ? 'Edit Location' : 'Add Location')
@section('content')

    @php $editing = isset($location); @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $editing ? 'Edit Location' : 'Add New Location' }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('locations.index') }}">Locations</a></li>
                    @if($editing)
                        <li class="breadcrumb-item"><a href="{{ route('locations.show', $location) }}">{{ $location->name }}</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $editing ? 'Edit' : 'New' }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ $editing ? route('locations.show', $location) : route('locations.index') }}"
           class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST"
          action="{{ $editing ? route('locations.update', $location) : route('locations.store') }}">
        @csrf
        @if($editing) @method('PUT') @endif

        {{-- 1. Basic Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-geo-alt me-2 text-primary"></i>Basic Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $location->name ?? '') }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control font-monospace @error('code') is-invalid @enderror"
                               value="{{ old('code', $location->code ?? '') }}" placeholder="e.g. HQ-001">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Location Type <span class="text-danger">*</span></label>
                        <select name="location_type" class="form-select @error('location_type') is-invalid @enderror" required>
                            @foreach($types as $t)
                                <option value="{{ $t }}"
                                    {{ old('location_type', $location->location_type ?? 'office') === $t ? 'selected' : '' }}>
                                    {{ ucwords(str_replace('_', ' ', $t)) }}
                                </option>
                            @endforeach
                        </select>
                        @error('location_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Parent Location</label>
                        <select name="parent_id" class="form-select">
                            <option value="">None (top level)</option>
                            @foreach($parents as $p)
                                <option value="{{ $p->id }}"
                                    {{ old('parent_id', $location->parent_id ?? '') == $p->id ? 'selected' : '' }}>
                                    {{ $p->name }} @if($p->code)({{ $p->code }})@endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active"      {{ old('status', $location->status ?? 'active') === 'active'      ? 'selected' : '' }}>Active</option>
                            <option value="inactive"    {{ old('status', $location->status ?? 'active') === 'inactive'    ? 'selected' : '' }}>Inactive</option>
                            <option value="maintenance" {{ old('status', $location->status ?? 'active') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Capacity</label>
                        <input type="number" name="capacity" class="form-control"
                               value="{{ old('capacity', $location->capacity ?? '') }}" min="0"
                               placeholder="Max items / seats">
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Physical Structure --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-building me-2 text-primary"></i>Physical Structure
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" class="form-control"
                               value="{{ old('address', $location->address ?? '') }}"
                               placeholder="Street address">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control"
                               value="{{ old('city', $location->city ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">State / Province</label>
                        <input type="text" name="state" class="form-control"
                               value="{{ old('state', $location->state ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Country</label>
                        <input type="text" name="country" class="form-control"
                               value="{{ old('country', $location->country ?? '') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Postal Code</label>
                        <input type="text" name="postal_code" class="form-control"
                               value="{{ old('postal_code', $location->postal_code ?? '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Building</label>
                        <input type="text" name="building" class="form-control"
                               value="{{ old('building', $location->building ?? '') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Floor</label>
                        <input type="text" name="floor" class="form-control"
                               value="{{ old('floor', $location->floor ?? '') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Room</label>
                        <input type="text" name="room" class="form-control"
                               value="{{ old('room', $location->room ?? '') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Section</label>
                        <input type="text" name="section" class="form-control"
                               value="{{ old('section', $location->section ?? '') }}">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Rack</label>
                        <input type="text" name="rack" class="form-control"
                               value="{{ old('rack', $location->rack ?? '') }}">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Shelf</label>
                        <input type="text" name="shelf" class="form-control"
                               value="{{ old('shelf', $location->shelf ?? '') }}">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Bin</label>
                        <input type="text" name="bin" class="form-control"
                               value="{{ old('bin', $location->bin ?? '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Contact Details --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-person-lines-fill me-2 text-primary"></i>Contact Details
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Contact Person</label>
                        <input type="text" name="contact_person" class="form-control"
                               value="{{ old('contact_person', $location->contact_person ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="{{ old('phone', $location->phone ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email', $location->email ?? '') }}">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Extra Information --}}
        <div class="card mb-4">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-card-text me-2 text-primary"></i>Extra Information
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3"
                                  placeholder="Additional notes about this location...">{{ old('notes', $location->notes ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i>{{ $editing ? 'Update Location' : 'Save Location' }}
            </button>
            <a href="{{ $editing ? route('locations.show', $location) : route('locations.index') }}"
               class="btn btn-outline-secondary">Cancel</a>
        </div>

    </form>

@endsection