@php($plan = $plan ?? null)
@extends('layouts.superadmin')
@section('title', $plan ? 'Edit plan' : 'New plan')
@section('content')
    <h5 class="fw-bold mb-3">{{ $plan ? 'Edit plan' : 'Create plan' }}</h5>
    <form method="POST" action="{{ $plan ? route('superadmin.plans.update', $plan) : route('superadmin.plans.store') }}" class="card">
        @csrf
        @if($plan) @method('PUT') @endif
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $plan?->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug', $plan?->slug) }}"></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description', $plan?->description) }}</textarea></div>
            <div class="col-md-4"><label class="form-label">Monthly price</label><input type="number" step="0.01" name="price_monthly" class="form-control" value="{{ old('price_monthly', $plan?->price_monthly ?? 0) }}" required></div>
            <div class="col-md-4"><label class="form-label">Yearly price</label><input type="number" step="0.01" name="price_yearly" class="form-control" value="{{ old('price_yearly', $plan?->price_yearly ?? 0) }}" required></div>
            <div class="col-md-4"><label class="form-label">Currency</label><input name="currency" class="form-control" value="{{ old('currency', $plan?->currency ?? 'USD') }}" required></div>
            <div class="col-md-3"><label class="form-label">Max users</label><input type="number" name="max_users" class="form-control" value="{{ old('max_users', $plan?->max_users) }}"></div>
            <div class="col-md-3"><label class="form-label">Max assets</label><input type="number" name="max_assets" class="form-control" value="{{ old('max_assets', $plan?->max_assets) }}"></div>
            <div class="col-md-3"><label class="form-label">Trial days</label><input type="number" name="trial_days" class="form-control" value="{{ old('trial_days', $plan?->trial_days ?? 14) }}" required></div>
            <div class="col-md-3"><label class="form-label">Sort</label><input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}"></div>
            <div class="col-12"><label class="form-label">Features (one per line)</label>
                <textarea name="features_text" class="form-control" rows="5">{{ old('features_text', implode("\n", $plan?->features ?? [])) }}</textarea>
            </div>
            <div class="col-12 d-flex gap-3">
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_free" value="1" @checked(old('is_free', $plan?->is_free))><label class="form-check-label">Free</label></div>
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $plan?->is_active ?? true))><label class="form-check-label">Active</label></div>
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_featured" value="1" @checked(old('is_featured', $plan?->is_featured))><label class="form-check-label">Featured</label></div>
            </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
    </form>
@endsection
