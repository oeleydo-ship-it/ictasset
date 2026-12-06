@extends('layouts.superadmin')
@section('title', 'Payment gateways')
@section('content')
    <h5 class="fw-bold mb-3">Payment gateways</h5>
    <p class="text-muted">Store gateway credentials for SaaS billing. For Stripe, set the secret key and webhook to <code>{{ url('/stripe/webhook') }}</code>. Offline payments can be marked paid from invoices.</p>
    @foreach($gateways as $gateway)
        <form method="POST" action="{{ route('superadmin.settings.payments.update', $gateway) }}" class="card mb-3">
            @csrf @method('PUT')
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>{{ $gateway->name }}</strong>
                <div class="form-check form-switch mb-0">
                    <input type="checkbox" class="form-check-input" name="is_enabled" value="1" @checked($gateway->is_enabled)>
                    <label class="form-check-label">Enabled</label>
                </div>
            </div>
            <div class="card-body row g-3">
                <div class="col-md-4">
                    <label class="form-label">Mode</label>
                    <select name="mode" class="form-select">
                        <option value="sandbox" @selected($gateway->mode === 'sandbox')>Sandbox</option>
                        <option value="live" @selected($gateway->mode === 'live')>Live</option>
                    </select>
                </div>
                @if($gateway->slug === 'stripe')
                    <div class="col-md-4"><label class="form-label">Publishable key</label><input name="credentials[publishable_key]" class="form-control" value="{{ $gateway->credential('publishable_key') }}"></div>
                    <div class="col-md-4"><label class="form-label">Secret key @if($gateway->credential('secret_key'))<span class="badge bg-success ms-1">Configured</span>@endif</label><input name="credentials[secret_key]" class="form-control" placeholder="Leave blank to keep"></div>
                    <div class="col-md-6"><label class="form-label">Webhook secret @if($gateway->credential('webhook_secret'))<span class="badge bg-success ms-1">Configured</span>@endif</label><input name="credentials[webhook_secret]" class="form-control" placeholder="Leave blank to keep"></div>
                @elseif($gateway->slug === 'paypal')
                    <div class="col-md-4"><label class="form-label">Client ID</label><input name="credentials[client_id]" class="form-control" value="{{ $gateway->credential('client_id') }}"></div>
                    <div class="col-md-4"><label class="form-label">Secret @if($gateway->credential('secret'))<span class="badge bg-success ms-1">Configured</span>@endif</label><input name="credentials[secret]" class="form-control" placeholder="Leave blank to keep"></div>
                @elseif($gateway->slug === 'razorpay')
                    <div class="col-md-4"><label class="form-label">Key ID</label><input name="credentials[key_id]" class="form-control" value="{{ $gateway->credential('key_id') }}"></div>
                    <div class="col-md-4"><label class="form-label">Key secret @if($gateway->credential('key_secret'))<span class="badge bg-success ms-1">Configured</span>@endif</label><input name="credentials[key_secret]" class="form-control" placeholder="Leave blank to keep"></div>
                @elseif($gateway->slug === 'paystack')
                    <div class="col-md-4"><label class="form-label">Public key</label><input name="credentials[public_key]" class="form-control" value="{{ $gateway->credential('public_key') }}"></div>
                    <div class="col-md-4"><label class="form-label">Secret key @if($gateway->credential('secret_key'))<span class="badge bg-success ms-1">Configured</span>@endif</label><input name="credentials[secret_key]" class="form-control" placeholder="Leave blank to keep"></div>
                @endif
                <div class="col-12">
                    <label class="form-label">Instructions</label>
                    <textarea name="instructions" class="form-control" rows="2">{{ $gateway->instructions }}</textarea>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary btn-sm">Save {{ $gateway->name }}</button></div>
        </form>
    @endforeach
@endsection
