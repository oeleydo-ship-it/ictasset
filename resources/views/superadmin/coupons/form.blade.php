@php($coupon = $coupon ?? null)
@extends('layouts.superadmin')
@section('title', $coupon ? 'Edit coupon' : 'New coupon')
@section('content')
    <h5 class="fw-bold mb-3">{{ $coupon ? 'Edit coupon' : 'Create coupon' }}</h5>
    <form method="POST" action="{{ $coupon ? route('superadmin.coupons.update', $coupon) : route('superadmin.coupons.store') }}" class="card">
        @csrf
        @if($coupon) @method('PUT') @endif
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $coupon?->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Code</label><input name="code" class="form-control" value="{{ old('code', $coupon?->code) }}"></div>
            <div class="col-md-4">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="percent" @selected(old('type', $coupon?->type) === 'percent')>Percent</option>
                    <option value="fixed" @selected(old('type', $coupon?->type) === 'fixed')>Fixed</option>
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Value</label><input type="number" step="0.01" name="value" class="form-control" value="{{ old('value', $coupon?->value) }}" required></div>
            <div class="col-md-4"><label class="form-label">Max uses</label><input type="number" name="max_uses" class="form-control" value="{{ old('max_uses', $coupon?->max_uses) }}"></div>
            <div class="col-md-6"><label class="form-label">Expires</label><input type="datetime-local" name="expires_at" class="form-control" value="{{ old('expires_at', $coupon?->expires_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-md-6 d-flex align-items-end">
                <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $coupon?->is_active ?? true))><label class="form-check-label">Active</label></div>
            </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
    </form>
@endsection
