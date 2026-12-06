<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ICT Asset Management</title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('ictasset_theme') === 'dark') {
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .login-input-group {
            background-color: #f8fafc;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            overflow: hidden;
        }

        .login-input-group:focus-within {
            border-color: #4361ee;
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
            background-color: #ffffff;
        }

        .login-input-group .input-group-text {
            background: transparent;
            border: none;
            color: #64748b;
            padding-left: 18px;
            padding-right: 12px;
        }

        .login-input-group .form-control {
            border: none;
            background: transparent;
            padding: 14px 18px 14px 0;
            font-size: 15px;
            color: #1e293b;
            box-shadow: none !important;
        }

        .login-input-group .form-control::placeholder {
            color: #94a3b8;
        }

        .login-btn {
            background-color: #4361ee;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 400;
            font-size: 15px;
            transition: all 0.3s ease;
        }

        .login-btn:hover {
            background-color: #3651d4;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(67, 97, 238, 0.25);
            color: white;
        }

        .form-label {
            font-size: 13px;
            font-weight: 400;
            color: #475569;
            margin-bottom: 8px;
        }

        .demo-creds {
            background-color: #f8fafc;
            border-radius: 12px;
            padding: 16px;
            border: 1px dashed #cbd5e1;
        }

        .remember-checkbox .form-check-input {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            border-color: #cbd5e1;
            margin-top: 2px;
        }

        .remember-checkbox .form-check-input:checked {
            background-color: #4361ee;
            border-color: #4361ee;
        }

        .remember-checkbox .form-check-label {
            padding-top: 1px;
            color: #475569;
            font-weight: 400;
            font-size: 14px;
            margin-left: 6px;
        }

        [data-bs-theme="dark"] body,
        [data-bs-theme="dark"] .login-page {
            background: #0f172a;
            color: #e2e8f0;
        }

        [data-bs-theme="dark"] .login-card {
            background-color: #1e293b;
            border-color: #334155;
            color: #e2e8f0;
        }

        [data-bs-theme="dark"] .login-header h4 {
            color: #f8fafc !important;
        }

        [data-bs-theme="dark"] .form-label,
        [data-bs-theme="dark"] .remember-checkbox .form-check-label {
            color: #cbd5e1;
        }

        [data-bs-theme="dark"] .login-input-group {
            background-color: #0f172a;
            border-color: #334155;
        }

        [data-bs-theme="dark"] .login-input-group:focus-within {
            background-color: #0f172a;
        }

        [data-bs-theme="dark"] .login-input-group .form-control {
            color: #f8fafc;
        }
    </style>
</head>

<body>
    <div class="login-page">
        <div class="login-card">
            <div class="login-header text-center">
                <div class="login-icon">
                    @if(\App\Models\Setting::get('app_logo'))
                        <img src="{{ Storage::disk('public')->url(\App\Models\Setting::get('app_logo')) }}" alt="Logo"
                            style="max-height: 40px; max-width: 40px;">
                    @else
                        <i class="bi bi-device-ssd"></i>
                    @endif
                </div>
                <h4 style="font-weight: 400; color: #0f172a; font-size: 22px; margin-bottom: 8px;">
                    {{ \App\Models\Setting::get('app_name', 'ICT Asset Management') }}
                </h4>
                <p style="color: #64748b; font-size: 14px; margin-bottom: 0; font-weight: 300;">Sign in to your account
                </p>
            </div>

            @if($errors->any())
                <div class="alert py-3 mb-4 d-flex align-items-center"
                    style="font-size: 14px; border-radius: 12px; background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <div class="mb-4">
                    <label class="form-label">Email Address</label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}"
                            placeholder="name@company.com" required autofocus>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                        <input type="password" name="password" id="loginPasswordInput" class="form-control" placeholder="Enter your password"
                            required>
                        <button type="button" class="btn btn-link text-muted pe-3 text-decoration-none" id="toggleLoginPassword" aria-label="Toggle password visibility" tabindex="-1">
                            <i class="bi bi-eye" id="toggleLoginPasswordIcon"></i>
                        </button>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check remember-checkbox d-flex align-items-center">
                        <input class="form-check-input m-0" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Remember for 30 days</label>
                    </div>
                    <a href="{{ route('password.request') }}" style="font-size:13px;color:#4361ee;text-decoration:none;">Forgot Password?</a>
                </div>
                <button type="submit" class="btn login-btn w-100">
                    Sign In to Dashboard <i class="bi bi-arrow-right ms-2 flex-shrink-0"></i>
                </button>
            </form>

            @if(\App\Models\PlatformSetting::registrationEnabled())
                <p class="text-center mt-4 mb-0" style="font-size:13px;color:#64748b;">
                    New company?
                    <a href="{{ route('register') }}" style="color:#4361ee;text-decoration:none;">Create a workspace</a>
                </p>
            @endif
        </div>
    </div>
    <script>
        (function () {
            const btn = document.getElementById('toggleLoginPassword');
            const input = document.getElementById('loginPasswordInput');
            const icon = document.getElementById('toggleLoginPasswordIcon');
            if (!btn || !input || !icon) return;
            btn.addEventListener('click', function () {
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        })();
    </script>
</body>

</html>