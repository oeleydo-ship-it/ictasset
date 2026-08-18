@extends('layouts.superadmin')
@section('title', 'SMTP')
@section('content')
    <h5 class="fw-bold mb-3">Platform SMTP</h5>
    <form method="POST" action="{{ route('superadmin.settings.smtp.update') }}" class="card mb-3">
        @csrf @method('PUT')
        <div class="card-body row g-3">
            <div class="col-md-4">
                <label class="form-label">Driver</label>
                <select name="mail_driver" class="form-select">
                    @foreach(['smtp'=>'SMTP','microsoft365'=>'Microsoft 365','resend'=>'Resend','log'=>'Log'] as $value => $label)
                        <option value="{{ $value }}" @selected(\App\Models\PlatformSetting::get('mail_driver', 'log') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4"><label class="form-label">Host</label><input name="mail_host" class="form-control" value="{{ \App\Models\PlatformSetting::get('mail_host') }}"></div>
            <div class="col-md-4"><label class="form-label">Port</label><input name="mail_port" class="form-control" value="{{ \App\Models\PlatformSetting::get('mail_port', 587) }}"></div>
            <div class="col-md-4"><label class="form-label">Username</label><input name="mail_username" class="form-control" value="{{ \App\Models\PlatformSetting::get('mail_username') }}"></div>
            <div class="col-md-4"><label class="form-label">Password</label><input type="password" name="mail_password" class="form-control" placeholder="Leave blank to keep"></div>
            <div class="col-md-4">
                <label class="form-label">Encryption</label>
                <select name="mail_encryption" class="form-select">
                    @foreach(['tls','ssl','none'] as $enc)
                        <option value="{{ $enc }}" @selected(\App\Models\PlatformSetting::get('mail_encryption', 'tls') === $enc)>{{ strtoupper($enc) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">From address</label><input type="email" name="mail_from_address" class="form-control" value="{{ \App\Models\PlatformSetting::get('mail_from_address') }}"></div>
            <div class="col-md-6"><label class="form-label">From name</label><input name="mail_from_name" class="form-control" value="{{ \App\Models\PlatformSetting::get('mail_from_name') }}"></div>
            <div class="col-md-6"><label class="form-label">Resend API key</label><input name="mail_resend_api_key" class="form-control" placeholder="Leave blank to keep"></div>
        </div>
        <div class="card-footer text-end"><button class="btn btn-primary">Save SMTP</button></div>
    </form>
    <form method="POST" action="{{ route('superadmin.settings.smtp.test') }}" class="card">
        @csrf
        <div class="card-body d-flex gap-2">
            <input type="email" name="test_email" class="form-control" placeholder="Test recipient" required>
            <button class="btn btn-outline-primary">Send test</button>
        </div>
    </form>
@endsection
