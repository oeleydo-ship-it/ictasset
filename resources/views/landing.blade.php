<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $platformName }} — ICT Asset SaaS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-white">
    <nav class="navbar navbar-expand-lg border-bottom">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('home') }}">{{ $platformName }}</a>
            <div class="d-flex gap-2">
                <a href="{{ route('login') }}" class="btn btn-outline-primary">Sign in</a>
                @if(\App\Models\PlatformSetting::registrationEnabled())
                    <a href="{{ route('register') }}" class="btn btn-primary">Start free trial</a>
                @endif
            </div>
        </div>
    </nav>
    <section class="py-5">
        <div class="container text-center py-4">
            <h1 class="fw-bold display-5">ICT asset management as a service</h1>
            <p class="lead text-muted mx-auto" style="max-width:640px;">Run assets, licenses, assignments, and inventory for every company from isolated workspaces — with platform billing, SMTP, and superadmin controls.</p>
            @if(\App\Models\PlatformSetting::getBool('registration_enabled', true))
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg mt-3">Create your workspace</a>
            @endif
        </div>
    </section>
    <section class="pb-5">
        <div class="container">
            <h3 class="text-center fw-bold mb-4">Plans</h3>
            <div class="row g-3 justify-content-center">
                @forelse($plans as $plan)
                    <div class="col-md-4">
                        <div class="card h-100 {{ $plan->is_featured ? 'border-primary' : '' }}">
                            <div class="card-body">
                                <h5>{{ $plan->name }}</h5>
                                <p class="text-muted">{{ $plan->description }}</p>
                                <h3>{{ $plan->currency }} {{ number_format($plan->price_monthly, 0) }}<small class="fs-6 text-muted">/mo</small></h3>
                                <ul class="small">
                                    @foreach($plan->features ?? [] as $feature)
                                        <li>{{ $feature }}</li>
                                    @endforeach
                                </ul>
                                <a href="{{ route('register', ['plan' => $plan->id]) }}" class="btn btn-outline-primary w-100">Choose</a>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-center text-muted">Plans will appear here once the superadmin publishes them.</p>
                @endforelse
            </div>
        </div>
    </section>
</body>
</html>
