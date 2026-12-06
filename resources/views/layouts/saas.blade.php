<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('meta_title', $platformName . ' — ICT Asset SaaS')</title>
    <meta name="description" content="@yield('meta_description', 'ICT asset management as a service for hardware, software licenses, assignments, and inventory.')">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="saas-body d-flex flex-column min-vh-100">
    @if(auth()->check() && auth()->user()->isPlatformAdmin() && (! \App\Models\PlatformSetting::landingEnabled() || (isset($page) && ! $page->is_published)))
        <div class="saas-preview-bar py-2">
            <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <i class="bi bi-eye me-1"></i>
                    <strong>Superadmin Preview Mode</strong>
                    @if(! \App\Models\PlatformSetting::landingEnabled())
                        <span class="ms-2 text-warning">Public landing site is currently disabled in General Settings.</span>
                    @endif
                    @if(isset($page) && ! $page->is_published)
                        <span class="ms-2 badge bg-warning text-dark">Draft (Unpublished)</span>
                    @endif
                </div>
                <div class="d-flex align-items-center gap-3">
                    @if(isset($page) && $page->exists)
                        <a href="{{ route('superadmin.pages.edit', $page) }}"><i class="bi bi-pencil-square me-1"></i>Edit this page</a>
                    @endif
                    <a href="{{ route('superadmin.pages.index') }}">Manage Website Pages</a>
                    <a href="{{ route('superadmin.dashboard') }}">Superadmin Dashboard</a>
                </div>
            </div>
        </div>
    @endif

    <header class="saas-navbar sticky-top d-flex align-items-center">
        <nav class="navbar navbar-expand-lg w-100 py-2">
            <div class="container">
                <a class="saas-brand" href="{{ route('home', auth()->check() && auth()->user()->isPlatformAdmin() ? ['preview' => 1] : []) }}">
                    @if(! empty($platformLogo))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($platformLogo) }}" alt="{{ $platformName }}" class="saas-brand-logo">
                    @else
                        <span class="saas-brand-mark"><i class="bi bi-hdd-rack"></i></span>
                    @endif
                    <span>{{ $platformName }}</span>
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#saasMainNav" aria-controls="saasMainNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="saasMainNav">
                    <ul class="navbar-nav mx-lg-auto my-3 my-lg-0 gap-lg-1">
                        <li class="nav-item">
                            <a class="nav-link saas-nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home', auth()->check() && auth()->user()->isPlatformAdmin() ? ['preview' => 1] : []) }}">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link saas-nav-link {{ request()->routeIs('saas.features') ? 'active' : '' }}" href="{{ route('saas.features') }}">Features</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link saas-nav-link {{ request()->routeIs('saas.plans') ? 'active' : '' }}" href="{{ route('saas.plans') }}">Plans</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link saas-nav-link {{ request()->routeIs('saas.about') ? 'active' : '' }}" href="{{ route('saas.about') }}">About</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link saas-nav-link {{ request()->routeIs('saas.contact') ? 'active' : '' }}" href="{{ route('saas.contact') }}">Contact</a>
                        </li>
                    </ul>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @auth
                            @if(auth()->user()->isPlatformAdmin())
                                <a href="{{ route('superadmin.dashboard') }}" class="btn saas-btn-outline btn-sm px-3 py-2">Superadmin</a>
                            @else
                                <a href="{{ route('dashboard') }}" class="btn saas-btn-outline btn-sm px-3 py-2">Dashboard</a>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="btn saas-btn-outline btn-sm px-3 py-2">Sign in</a>
                            @if($registrationEnabled)
                                <a href="{{ route('register') }}" class="btn saas-btn-primary btn-sm px-3 py-2">Start free trial</a>
                            @endif
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="saas-footer mt-auto">
        <div class="container">
            <div class="row g-4 justify-content-between">
                <div class="col-lg-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <span class="saas-brand-mark"><i class="bi bi-hdd-rack"></i></span>
                        <span class="text-white fw-bold fs-5">{{ $platformName }}</span>
                    </div>
                    <p class="small mb-3" style="color: #94a3b8; max-width: 340px;">
                        {{ $footerText ?: 'Complete ICT asset management as a service for hardware, licenses, employee assignments, and isolated tenant workspaces.' }}
                    </p>
                    @if($supportEmail || $platformEmail)
                        <div class="small" style="color: #94a3b8;">
                            <i class="bi bi-envelope me-2"></i>{{ $supportEmail ?: $platformEmail }}
                        </div>
                    @endif
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <div class="saas-footer-heading">Product</div>
                    <ul class="list-unstyled mb-0">
                        <li><a class="saas-footer-link" href="{{ route('home', auth()->check() && auth()->user()->isPlatformAdmin() ? ['preview' => 1] : []) }}">Home</a></li>
                        <li><a class="saas-footer-link" href="{{ route('saas.features') }}">Features</a></li>
                        <li><a class="saas-footer-link" href="{{ route('saas.plans') }}">Plans &amp; Pricing</a></li>
                        <li><a class="saas-footer-link" href="{{ route('saas.about') }}">About Us</a></li>
                    </ul>
                </div>

                <div class="col-6 col-md-4 col-lg-2">
                    <div class="saas-footer-heading">Support</div>
                    <ul class="list-unstyled mb-0">
                        <li><a class="saas-footer-link" href="{{ route('saas.contact') }}">Contact &amp; Support</a></li>
                        <li><a class="saas-footer-link" href="{{ route('login') }}">Workspace Sign In</a></li>
                        @if($registrationEnabled)
                            <li><a class="saas-footer-link" href="{{ route('register') }}">Create Workspace</a></li>
                        @endif
                    </ul>
                </div>

                <div class="col-12 col-md-4 col-lg-3">
                    <div class="saas-footer-heading">Policies &amp; Legal</div>
                    <ul class="list-unstyled mb-0">
                        <li><a class="saas-footer-link" href="{{ route('saas.policies') }}">Policies Center</a></li>
                        @foreach($footerPolicies as $policyPage)
                            <li><a class="saas-footer-link" href="{{ route('saas.policies.show', $policyPage->slug) }}">{{ $policyPage->title }}</a></li>
                        @endforeach
                        @if($termsPublished)
                            <li><a class="saas-footer-link" href="{{ route('saas.terms') }}">Terms &amp; Conditions</a></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="saas-footer-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2">
                <div>&copy; {{ date('Y') }} {{ $platformName }}. All rights reserved.</div>
                <div class="d-flex flex-wrap gap-3">
                    <a class="saas-footer-link mb-0" href="{{ route('saas.policies') }}">All Policies</a>
                    @if($termsPublished)
                        <a class="saas-footer-link mb-0" href="{{ route('saas.terms') }}">Terms &amp; Conditions</a>
                    @endif
                    <a class="saas-footer-link mb-0" href="{{ route('saas.contact') }}">Support</a>
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
