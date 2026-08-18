@extends('layouts.superadmin')
@section('title', 'General settings')
@section('content')
    <h5 class="fw-bold mb-3">General settings</h5>
    <form method="POST" action="{{ route('superadmin.settings.general.update') }}" enctype="multipart/form-data" class="card">
        @csrf @method('PUT')
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Platform name</label>
                <input name="platform_name" class="form-control" value="{{ old('platform_name', \App\Models\PlatformSetting::get('platform_name', 'ICT Asset')) }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Platform email</label>
                <input type="email" name="platform_email" class="form-control" value="{{ old('platform_email', \App\Models\PlatformSetting::get('platform_email')) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label">Support email</label>
                <input type="email" name="support_email" class="form-control" value="{{ old('support_email', \App\Models\PlatformSetting::get('support_email')) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Currency</label>
                <input name="currency" class="form-control" value="{{ old('currency', \App\Models\PlatformSetting::get('currency', 'USD')) }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Timezone</label>
                <input name="timezone" class="form-control" value="{{ old('timezone', \App\Models\PlatformSetting::get('timezone', 'UTC')) }}" required>
            </div>
            <div class="col-12">
                <label class="form-label">Footer text</label>
                <input name="footer_text" class="form-control" value="{{ old('footer_text', \App\Models\PlatformSetting::get('footer_text')) }}">
            </div>
            <div class="col-12">
                <label class="form-label d-block">Deployment</label>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="deployment_mode" id="saSingle" value="single" @checked(\App\Models\PlatformSetting::isSingleCompany())>
                    <label class="form-check-label" for="saSingle">Single company (no Superadmin control)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="deployment_mode" id="saSaas" value="saas" @checked(\App\Models\PlatformSetting::isSaas())>
                    <label class="form-check-label" for="saSaas">SaaS / multi-tenant</label>
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Logo</label>
                <input type="file" name="platform_logo" class="form-control">
            </div>
            <div class="col-md-6 d-flex align-items-end gap-4">
                <div class="form-check">
                    <input type="checkbox" name="registration_enabled" value="1" class="form-check-input" @checked(\App\Models\PlatformSetting::getBool('registration_enabled', false))>
                    <label class="form-check-label">Allow tenant registration</label>
                </div>
                <div class="form-check">
                    <input type="checkbox" name="landing_enabled" value="1" class="form-check-input" @checked(\App\Models\PlatformSetting::getBool('landing_enabled', false))>
                    <label class="form-check-label">Public landing page</label>
                </div>
            </div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Save</button></div>
    </form>
@endsection
