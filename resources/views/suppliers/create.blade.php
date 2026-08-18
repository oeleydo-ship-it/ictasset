@extends('layouts.app')
@section('title', isset($supplier) ? 'Edit Supplier' : 'Add Supplier')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">{{ isset($supplier) ? 'Edit Supplier' : 'Add New Supplier' }}</h5>
    </div>
    <div class="card">
        <div class="card-body p-4">
            <form method="POST"
                action="{{ isset($supplier) ? route('suppliers.update', $supplier) : route('suppliers.store') }}">
                @csrf @if(isset($supplier)) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Name <span class="text-danger">*</span></label><input
                            type="text" name="name" class="form-control" value="{{ old('name', $supplier->name ?? '') }}"
                            required></div>
                    <div class="col-md-6"><label class="form-label">Contact Person</label><input type="text"
                            name="contact_person" class="form-control"
                            value="{{ old('contact_person', $supplier->contact_person ?? '') }}"></div>
                    <div class="col-md-4"><label class="form-label">Email</label><input type="email" name="email"
                            class="form-control" value="{{ old('email', $supplier->email ?? '') }}"></div>
                    <div class="col-md-4"><label class="form-label">Phone</label><input type="text" name="phone"
                            class="form-control" value="{{ old('phone', $supplier->phone ?? '') }}"></div>
                    <div class="col-md-4"><label class="form-label">Website</label><input type="text" name="website"
                            class="form-control" value="{{ old('website', $supplier->website ?? '') }}"></div>
                    <div class="col-12"><label class="form-label">Address</label><textarea name="address"
                            class="form-control" rows="2">{{ old('address', $supplier->address ?? '') }}</textarea></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control"
                            rows="2">{{ old('notes', $supplier->notes ?? '') }}</textarea></div>
                    <div class="col-12 mt-3"><button type="submit" class="btn btn-primary"><i
                                class="bi bi-save me-1"></i>{{ isset($supplier) ? 'Update' : 'Save' }}</button><a
                            href="{{ route('suppliers.index') }}" class="btn btn-light ms-2">Cancel</a></div>
                </div>
            </form>
        </div>
    </div>
@endsection