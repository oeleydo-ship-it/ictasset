@extends('layouts.superadmin')
@section('title', ($plan ?? null) ? 'Edit plan' : 'New plan')
@section('content')
    @php $plan = $plan ?? null; @endphp
    <h5 class="fw-bold mb-3">{{ $plan ? 'Edit plan' : 'Create plan' }}</h5>
    <form method="POST" action="{{ $plan ? route('superadmin.plans.update', $plan) : route('superadmin.plans.store') }}" class="card">
        @csrf
        @if($plan) @method('PUT') @endif
        <input type="hidden" name="has_feature_flags_input" value="1">
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $plan?->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Slug</label><input name="slug" class="form-control" value="{{ old('slug', $plan?->slug) }}"></div>
            <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control">{{ old('description', $plan?->description) }}</textarea></div>
            <div class="col-md-3"><label class="form-label">Monthly price</label><input type="number" step="0.01" name="price_monthly" class="form-control" value="{{ old('price_monthly', $plan?->price_monthly ?? 0) }}" required></div>
            <div class="col-md-3"><label class="form-label">Yearly price</label><input type="number" step="0.01" name="price_yearly" class="form-control" value="{{ old('price_yearly', $plan?->price_yearly ?? 0) }}" required></div>
            <div class="col-md-2"><label class="form-label">Currency</label><input name="currency" class="form-control" value="{{ old('currency', $plan?->currency ?? 'USD') }}" required></div>
            <div class="col-md-2"><label class="form-label">Trial days</label><input type="number" name="trial_days" class="form-control" value="{{ old('trial_days', $plan?->trial_days ?? 14) }}" required></div>
            <div class="col-md-2"><label class="form-label">Grace days</label><input type="number" name="grace_period_days" class="form-control" value="{{ old('grace_period_days', $plan?->grace_period_days ?? 7) }}"></div>

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Resource Quotas <small class="text-muted fw-normal">(leave blank for unlimited)</small></h6></div>
            @foreach(\App\Services\WorkspaceQuotaService::RESOURCES as $resKey => $resMeta)
                <div class="col-md-4 col-sm-6">
                    <label class="form-label">{{ $resMeta['label'] }}{{ $resMeta['unit'] ? ' ('.$resMeta['unit'].')' : '' }}</label>
                    <input type="number" min="1" name="{{ $resMeta['column'] }}" class="form-control"
                        value="{{ old($resMeta['column'], $plan?->{$resMeta['column']}) }}" placeholder="Unlimited">
                </div>
            @endforeach
            <div class="col-md-4 col-sm-6">
                <label class="form-label">Sort order</label>
                <input type="number" min="0" name="sort_order" class="form-control" value="{{ old('sort_order', $plan?->sort_order ?? 0) }}">
            </div>

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Gated Feature Flags</h6></div>
            @foreach(\App\Models\Plan::FEATURE_CATALOG as $featKey => $featMeta)
                @php
                    $checked = old('feature_flags.'.$featKey, $plan ? $plan->hasFeature($featKey) : true);
                @endphp
                <div class="col-md-4 col-sm-6">
                    <div class="form-check border rounded p-2 ps-4 h-100">
                        <input type="checkbox" class="form-check-input" id="feat_{{ $featKey }}"
                            name="feature_flags[{{ $featKey }}]" value="1" @checked((bool) $checked)>
                        <label class="form-check-label d-block" for="feat_{{ $featKey }}">
                            <span class="fw-semibold small d-block">{{ $featMeta['label'] }}</span>
                            <span class="text-muted" style="font-size: 11px;">{{ $featMeta['category'] }}</span>
                        </label>
                    </div>
                </div>
            @endforeach

            <div class="col-12"><label class="form-label">Marketing bullets (one per line)</label>
                <textarea name="features_text" class="form-control" rows="4">{{ old('features_text', implode("\n", $plan?->features ?? [])) }}</textarea>
            </div>
            <div class="col-12 d-flex gap-3">
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_free" value="1" @checked(old('is_free', $plan?->is_free))><label class="form-check-label">Free</label></div>
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $plan?->is_active ?? true))><label class="form-check-label">Active</label></div>
                <div class="form-check"><input type="checkbox" class="form-check-input" name="is_featured" value="1" @checked(old('is_featured', $plan?->is_featured))><label class="form-check-label">Featured</label></div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('superadmin.plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
@endsection
