@extends('layouts.superadmin')
@section('title', 'New workspace')
@section('content')
    <h5 class="fw-bold mb-3">Create workspace</h5>
    <form method="POST" action="{{ route('superadmin.workspaces.store') }}" class="card">
        @csrf
        <input type="hidden" name="has_feature_overrides_input" value="1">
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Workspace name</label>
                <input name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Company name</label>
                <input name="company_name" class="form-control" value="{{ old('company_name') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Workspace email</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input name="phone" class="form-control" value="{{ old('phone') }}">
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    @foreach(['trial','active','suspended','cancelled'] as $status)
                        <option value="{{ $status }}" @selected(old('status', 'trial') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Plan</label>
                <select name="plan_id" class="form-select">
                    <option value="">None</option>
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_id') === (int) $plan->id)>{{ $plan->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Trial ends at <small class="text-muted">(optional)</small></label>
                <input type="datetime-local" name="trial_ends_at" class="form-control" value="{{ old('trial_ends_at') }}">
            </div>

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Quota Overrides <small class="text-muted fw-normal">(blank = inherit plan limit)</small></h6></div>
            @foreach(\App\Services\WorkspaceQuotaService::RESOURCES as $resKey => $resMeta)
                <div class="col-md-4 col-sm-6">
                    <label class="form-label">{{ $resMeta['label'] }}{{ $resMeta['unit'] ? ' ('.$resMeta['unit'].')' : '' }}</label>
                    <input type="number" min="1" name="{{ $resMeta['column'] }}" class="form-control"
                        value="{{ old($resMeta['column']) }}" placeholder="Inherit plan">
                </div>
            @endforeach

            <div class="col-12"><hr class="my-1"><h6 class="fw-semibold mb-0">Feature Overrides</h6></div>
            @foreach(\App\Models\Plan::FEATURE_CATALOG as $featKey => $featMeta)
                <div class="col-md-4 col-sm-6">
                    <label class="form-label small mb-1">{{ $featMeta['label'] }}</label>
                    <select name="feature_overrides[{{ $featKey }}]" class="form-select form-select-sm">
                        <option value="">Inherit from plan</option>
                        <option value="1" @selected(old('feature_overrides.'.$featKey) === '1')>Force Enable</option>
                        <option value="0" @selected(old('feature_overrides.'.$featKey) === '0')>Force Disable</option>
                    </select>
                </div>
            @endforeach

            <div class="col-12"><hr><h6>Owner account</h6></div>
            <div class="col-md-4">
                <label class="form-label">Owner name</label>
                <input name="owner_name" class="form-control" value="{{ old('owner_name') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Owner email</label>
                <input type="email" name="owner_email" class="form-control" value="{{ old('owner_email') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Password</label>
                <input type="password" name="owner_password" class="form-control" required>
            </div>
        </div>
        <div class="card-footer text-end">
            <a href="{{ route('superadmin.workspaces.index') }}" class="btn btn-outline-secondary">Cancel</a>
            <button class="btn btn-primary">Create</button>
        </div>
    </form>
@endsection
