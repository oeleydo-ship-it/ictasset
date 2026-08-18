<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create workspace - {{ \App\Models\PlatformSetting::get('platform_name', 'ICT Asset') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="login-page">
        <div class="login-card" style="max-width:520px;">
            <div class="text-center mb-4">
                <h4 class="fw-semibold">Create your workspace</h4>
                <p class="text-muted small mb-0">Start a tenant for your company.</p>
            </div>
            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Workspace name</label>
                    <input name="workspace_name" class="form-control" value="{{ old('workspace_name') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Your name</label>
                    <input name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm password</label>
                    <input type="password" name="password_confirmation" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="form-label">Plan</label>
                    <select name="plan_id" class="form-select">
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" @selected((string) request('plan') === (string) $plan->id)>{{ $plan->name }} — {{ $plan->currency }} {{ number_format($plan->price_monthly, 2) }}/mo</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary w-100">Create workspace</button>
            </form>
            <p class="text-center mt-3 mb-0 small"><a href="{{ route('login') }}">Already have an account?</a></p>
        </div>
    </div>
</body>
</html>
