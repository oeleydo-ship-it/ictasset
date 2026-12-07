<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Initial Admin Setup - ICT Asset Management</title>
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
            padding-left: 16px;
            padding-right: 10px;
        }

        .login-input-group .form-control,
        .login-input-group .form-select {
            border: none;
            background: transparent;
            padding: 12px 14px 12px 0;
            font-size: 14px;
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
            font-weight: 500;
            color: #475569;
            margin-bottom: 6px;
        }

        .saas-options-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 14px;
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

        [data-bs-theme="dark"] .form-label {
            color: #cbd5e1;
        }

        [data-bs-theme="dark"] .login-input-group,
        [data-bs-theme="dark"] .saas-options-box {
            background-color: #0f172a;
            border-color: #334155;
        }

        [data-bs-theme="dark"] .login-input-group:focus-within {
            background-color: #0f172a;
        }

        [data-bs-theme="dark"] .login-input-group .form-control,
        [data-bs-theme="dark"] .login-input-group .form-select {
            color: #f8fafc;
        }
    </style>
</head>

<body>
    <div class="login-page py-4">
        <div class="login-card" style="max-width: 520px; width: 100%;">
            <div class="login-header text-center mb-4">
                <div class="login-icon">
                    @if(\App\Models\Setting::get('app_logo'))
                        <img src="{{ Storage::disk('public')->url(\App\Models\Setting::get('app_logo')) }}" alt="Logo"
                            style="max-height: 40px; max-width: 40px;">
                    @else
                        <i class="bi bi-person-fill-gear"></i>
                    @endif
                </div>
                <h4 style="font-weight: 500; color: #0f172a; font-size: 22px; margin-bottom: 6px;">
                    Set Up Your Administrator Account
                </h4>
                <p style="color: #64748b; font-size: 14px; margin-bottom: 0; font-weight: 300;">
                    Create the first Super Admin account to initialize {{ \App\Models\Setting::get('app_name', config('app.name', 'ICT Asset Management')) }}.
                </p>
            </div>

            @if($errors->any())
                <div class="alert py-3 mb-4 d-flex align-items-start"
                    style="font-size: 14px; border-radius: 12px; background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;">
                    <i class="bi bi-exclamation-triangle-fill me-2 fs-5 flex-shrink-0"></i>
                    <div>{{ $errors->first() }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('setup.admin.store') }}">
                @csrf

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label" for="deploymentMode">Deployment Mode</label>
                        <div class="login-input-group">
                            <span class="input-group-text"><i class="bi bi-layers"></i></span>
                            <select name="deployment_mode" id="deploymentMode" class="form-select">
                                <option value="single" @selected(old('deployment_mode', 'single') === 'single')>Single Company</option>
                                <option value="saas" @selected(old('deployment_mode') === 'saas')>Multi-Tenant SaaS</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="workspaceName">Workspace / Company</label>
                        <div class="login-input-group">
                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                            <input type="text" id="workspaceName" name="workspace_name" class="form-control"
                                value="{{ old('workspace_name', 'Default Workspace') }}" placeholder="Default Workspace">
                        </div>
                    </div>
                </div>

                <div id="saasOptions" class="saas-options-box mb-3" style="display: none;">
                    <div class="small fw-semibold mb-2">SaaS Public Options</div>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="landingEnabled" name="landing_enabled"
                                value="1" @checked(old('landing_enabled', true))>
                            <label class="form-check-label small" for="landingEnabled">Enable public SaaS landing page</label>
                        </div>
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="regEnabled" name="registration_enabled"
                                value="1" @checked(old('registration_enabled', true))>
                            <label class="form-check-label small" for="regEnabled">Allow workspace signups</label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="setupName">Full Name <span class="text-danger">*</span></label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" id="setupName" name="name" class="form-control" value="{{ old('name') }}"
                            placeholder="System Administrator" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="setupEmail">Admin Email Address <span class="text-danger">*</span></label>
                    <div class="login-input-group">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="setupEmail" name="email" class="form-control" value="{{ old('email') }}"
                            placeholder="admin@company.com" required>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label" for="setupPasswordInput">Password <span class="text-danger">*</span></label>
                        <div class="login-input-group">
                            <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                            <input type="password" name="password" id="setupPasswordInput" class="form-control"
                                placeholder="Min. 8 characters" minlength="8" required>
                            <button type="button" class="btn btn-link text-muted pe-3 text-decoration-none toggle-pw"
                                data-target="setupPasswordInput" aria-label="Toggle password visibility" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="setupPasswordConfirmInput">Confirm Password <span class="text-danger">*</span></label>
                        <div class="login-input-group">
                            <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                            <input type="password" name="password_confirmation" id="setupPasswordConfirmInput"
                                class="form-control" placeholder="Repeat password" minlength="8" required>
                            <button type="button" class="btn btn-link text-muted pe-3 text-decoration-none toggle-pw"
                                data-target="setupPasswordConfirmInput" aria-label="Toggle confirmation visibility" tabindex="-1">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn login-btn w-100">
                    Create Admin Account &amp; Continue <i class="bi bi-arrow-right ms-2 flex-shrink-0"></i>
                </button>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const modeSelect = document.getElementById('deploymentMode');
            const saasOptions = document.getElementById('saasOptions');
            function toggleSaas() {
                if (!modeSelect || !saasOptions) return;
                saasOptions.style.display = modeSelect.value === 'saas' ? 'block' : 'none';
            }
            if (modeSelect) {
                modeSelect.addEventListener('change', toggleSaas);
                toggleSaas();
            }

            document.querySelectorAll('.toggle-pw').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const input = document.getElementById(btn.getAttribute('data-target'));
                    const icon = btn.querySelector('i');
                    if (!input || !icon) return;
                    const isPassword = input.type === 'password';
                    input.type = isPassword ? 'text' : 'password';
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
                });
            });
        })();
    </script>
</body>

</html>
