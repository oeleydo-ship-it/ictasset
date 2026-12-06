@extends('layouts.superadmin')
@section('title', ($coupon ?? null) ? 'Edit coupon' : 'New coupon')
@section('content')
    @php $coupon = $coupon ?? null; $plans = $plans ?? \App\Models\Plan::orderBy('sort_order')->get(); @endphp
    <h5 class="fw-bold mb-3">{{ $coupon ? 'Edit coupon' : 'Create coupon' }}</h5>
    <form method="POST" action="{{ $coupon ? route('superadmin.coupons.update', $coupon) : route('superadmin.coupons.store') }}" class="card">
        @csrf
        @if($coupon) @method('PUT') @endif
        <div class="card-body row g-3">
            <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" value="{{ old('name', $coupon?->name) }}" required></div>
            <div class="col-md-6"><label class="form-label">Code</label><input name="code" class="form-control" value="{{ old('code', $coupon?->code) }}" placeholder="Auto-generated if blank"></div>
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="type" class="form-select">
                    <option value="percent" @selected(old('type', $coupon?->type) === 'percent')>Percent (%)</option>
                    <option value="fixed" @selected(old('type', $coupon?->type) === 'fixed')>Fixed Amount</option>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">Value</label><input type="number" step="0.01" min="0" name="value" class="form-control" value="{{ old('value', $coupon?->value) }}" required></div>
            <div class="col-md-3"><label class="form-label">Max total uses</label><input type="number" min="1" name="max_uses" class="form-control" value="{{ old('max_uses', $coupon?->max_uses) }}" placeholder="Unlimited"></div>
            <div class="col-md-3"><label class="form-label">Max uses / workspace</label><input type="number" min="1" name="max_uses_per_workspace" class="form-control" value="{{ old('max_uses_per_workspace', $coupon?->max_uses_per_workspace) }}" placeholder="Unlimited"></div>
            <div class="col-md-4"><label class="form-label">Min order amount</label><input type="number" step="0.01" min="0" name="min_amount" class="form-control" value="{{ old('min_amount', $coupon?->min_amount) }}" placeholder="Optional"></div>
            <div class="col-md-4"><label class="form-label">Starts at</label><input type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', $coupon?->starts_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-md-4"><label class="form-label">Expires at</label><input type="datetime-local" name="expires_at" class="form-control" value="{{ old('expires_at', $coupon?->expires_at?->format('Y-m-d\TH:i')) }}"></div>
            <div class="col-12">
                <label class="form-label">Restrict to specific plans <small class="text-muted">(leave unchecked for all plans)</small></label>
                @php $selectedPlans = array_map('intval', old('applicable_plan_ids', $coupon?->applicable_plan_ids ?? [])); @endphp
                <div class="d-flex flex-wrap gap-3">
                    @foreach($plans as $planItem)
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="cplan_{{ $planItem->id }}"
                                name="applicable_plan_ids[]" value="{{ $planItem->id }}" @checked(in_array((int) $planItem->id, $selectedPlans, true))>
                            <label class="form-check-label" for="cplan_{{ $planItem->id }}">{{ $planItem->name }}</label>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="col-12">
                <div class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" @checked(old('is_active', $coupon?->is_active ?? true))><label class="form-check-label">Active</label></div>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('superadmin.coupons.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
@endsection
