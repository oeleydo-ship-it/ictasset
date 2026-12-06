<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - {{ \App\Models\Setting::get('app_name', 'ICT Asset Management') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .login-input-group { background-color:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; transition:all .3s ease; display:flex; align-items:center; overflow:hidden; }
        .login-input-group:focus-within { border-color:#4361ee; box-shadow:0 0 0 4px rgba(67,97,238,.1); background-color:#fff; }
        .login-input-group .input-group-text { background:transparent; border:none; color:#64748b; padding-left:18px; padding-right:12px; }
        .login-input-group .form-control { border:none; background:transparent; padding:14px 18px 14px 0; font-size:15px; color:#1e293b; box-shadow:none!important; }
        .login-input-group .form-control::placeholder { color:#94a3b8; }
        .login-btn { background-color:#4361ee; color:#fff; border:none; border-radius:12px; padding:14px; font-weight:400; font-size:15px; transition:all .3s ease; }
        .login-btn:hover { background-color:#3651d4; transform:translateY(-2px); box-shadow:0 8px 20px rgba(67,97,238,.25); color:#fff; }
    </style>
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-header text-center">
                <div class="login-icon">
                    @if(\App\Models\Setting::get('app_logo'))
                        <img src="{{ Storage::disk('public')->url(\App\Models\Setting::get('app_logo')) }}" alt="Logo" style="max-height:40px;max-width:40px;">
                    @else
                        <i class="bi bi-key"></i>
                    @endif
                </div>
                <h4 style="font-weight:400;color:#0f172a;font-size:22px;margin-bottom:8px;">Reset Password</h4>
                <p style="color:#64748b;font-size:14px;margin-bottom:0;font-weight:300;">Enter your new password below</p>
            </div>

            @if($errors->any())
                <div class="alert py-3 mb-4 d-flex align-items-center" style="font-size:14px;border-radius:12px;background-color:#fef2f2;color:#b91c1c;border:1px solid #fecaca;">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-4">
                    <label class="form-label" style="font-size:13px;font-weight:400;color:#475569;margin-bottom:8px;">Email Address</label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $email ?? '') }}" placeholder="name@company.com" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" style="font-size:13px;font-weight:400;color:#475569;margin-bottom:8px;">New Password</label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 8 characters" required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label" style="font-size:13px;font-weight:400;color:#475569;margin-bottom:8px;">Confirm Password</label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                        <input type="password" name="password_confirmation" class="form-control" placeholder="Re-enter new password" required>
                    </div>
                </div>
                <button type="submit" class="btn login-btn w-100 mb-3">
                    <i class="bi bi-check-lg me-2"></i>Reset Password
                </button>
                <div class="text-center">
                    <a href="{{ route('login') }}" class="text-decoration-none" style="font-size:14px;color:#4361ee;">
                        <i class="bi bi-arrow-left me-1"></i>Back to Login
                    </a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
