@extends('layouts.superadmin')
@section('title', 'Edit workspace')
@section('content')
    <h5 class="fw-bold mb-3">Edit {{ $workspace->name }}</h5>
    <form method="POST" action="{{ route('superadmin.workspaces.update', $workspace) }}" class="card">
        @csrf @method('PUT')
        <input type="hidden" name="has_feature_overrides_input" value="1">
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input name="name" class="form-control" value="{{ old('name', $workspace->name) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Company</label>
                <input name="company_name" class="form-control" value="{{ old('company_name', $workspace->company_name) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $workspace->email) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone', $workspace->phone) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['trial','active','suspended','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $workspace->status) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Plan</label>
                @php $currentPlanId = $workspace->currentSubscription()?->plan_id; @endphp
                <select name="plan_id" class="form-select">
                    <option value="">Keep current plan</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_id', $currentPlanId) === (int) $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Trial ends at</label>
                <input type="datetime-local" name="trial_ends_at" class="form-control"
                    value="{{ old('trial_ends_at', $workspace->trial_ends_at?->format('Y-m-d\TH:i')) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Timezone</label>
                <input name="timezone" class="form-control" value="{{ old('timezone', $workspace->timezone) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Country</label>
                <input name="country" class="form-control" value="{{ old('country', $workspace->country) }}">
            </div>
            <div class="col-md-8">
                <label class="form-label">Domain</label>
                <input name="domain" class="form-control" value="{{ old('domain', $workspace->domain) }}">
            </div>

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Quota Overrides <small class="text-muted fw-normal">(blank = inherit plan limit)</small></h6></div>
            @foreach(\App\Services\WorkspaceQuotaService::RESOURCES as $resKey => $resMeta)
                <div class="col-md-4 col-sm-6">
                    <label class="form-label">{{ $resMeta['label'] }}{{ $resMeta['unit'] ? ' ('.$resMeta['unit'].')' : '' }}</label>
                    <input type="number" min="1" name="{{ $resMeta['column'] }}" class="form-control"
                        value="{{ old($resMeta['column'], $workspace->{$resMeta['column']}) }}" placeholder="Inherit plan">
                </div>
            @endforeach

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Feature Overrides</h6></div>
            @php $overrides = $workspace->feature_overrides ?? []; @endphp
            @foreach(\App\Models\Plan::FEATURE_CATALOG as $featKey => $featMeta)
                @php
                    $stored = array_key_exists($featKey, $overrides) && $overrides[$featKey] !== null
                        ? ($overrides[$featKey] ? '1' : '0')
                        : '';
                    $val = old('feature_overrides.'.$featKey, $stored);
                @endphp
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small mb-1">{{ $featMeta['label'] }}</label>
                    <select name="feature_overrides[{{ $featKey }}]" class="form-select form-select-sm">
                        <option value="" @selected($val === '')>Inherit from plan</option>
                        <option value="1" @selected($val === '1')>Force Enable</option>
                        <option value="0" @selected($val === '0')>Force Disable</option>
                    </select>
                </div>
            @endforeach

            <div class="col-12">
                <label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="3">{{ old('notes', $workspace->notes) }}</textarea>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('superadmin.workspaces.show', $workspace) }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">Save</button>
        </div>
    </form>
@endsection
