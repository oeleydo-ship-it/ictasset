<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Install') - ICT Asset Management</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #334155 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1.5rem .75rem; }
        .installer-card { max-width: 780px; width: 100%; border-radius: 16px; box-shadow: 0 25px 50px rgba(0,0,0,.3); border: 0; }
        .installer-header { background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); color: #fff; border-radius: 16px 16px 0 0; padding: 1.75rem 2rem; text-align: center; }
        .installer-header h3 { font-weight: 700; margin: 0; }
        .installer-header p { opacity: .88; margin: .25rem 0 0; font-size: 14px; }
        .step-indicator { display: flex; justify-content: center; gap: .75rem; margin-top: 1rem; }
        .step-dot { width: 10px; height: 10px; border-radius: 50%; background: rgba(255,255,255,.35); transition: all .2s; }
        .step-dot.active { background: #fff; transform: scale(1.3); }
        .step-dot.done { background: #86efac; }
        .installer-body { padding: 1.75rem 2rem; }
        @media (max-width: 575.98px) {
            .installer-header, .installer-body { padding: 1.25rem; }
        }
    </style>
</head>
<body>
    <div class="installer-card card">
        <div class="installer-header">
            <div class="d-flex justify-content-center align-items-center gap-2 flex-wrap">
                <h3 class="mb-0"><i class="bi bi-pc-display-horizontal me-2"></i>ICT Asset Management</h3>
                @if(isset($envSummary['panel']['name']))
                    <span class="badge bg-light text-primary">{{ $envSummary['panel']['name'] }}</span>
                @endif
            </div>
            <p>@yield('step-title', 'Installation Wizard')</p>
            <div class="step-indicator">
                <div class="step-dot @yield('step1-class', '')"></div>
                <div class="step-dot @yield('step2-class', '')"></div>
                <div class="step-dot @yield('step3-class', '')"></div>
                <div class="step-dot @yield('step4-class', '')"></div>
                <div class="step-dot @yield('step5-class', '')"></div>
            </div>
        </div>
        <div class="installer-body">
            @if(session('error'))
                <div class="alert alert-danger py-2 small">
                    <i class="bi bi-exclamation-circle me-1"></i>{{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger py-2 small">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </div>
    </div>
    @stack('scripts')
</body>
</html>
