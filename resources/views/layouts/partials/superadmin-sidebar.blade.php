<div class="sidebar" id="mainSidebar">
    <div class="sidebar-brand text-decoration-none">
        <div class="brand-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-shield-lock"></i>
        </div>
        <div class="sidebar-brand-text ms-2">
            <h5 class="mb-0 text-truncate" style="max-width: 160px; font-size: 16px;">
                {{ \App\Models\PlatformSetting::get('platform_name', 'ICT Asset') }}
            </h5>
            <small class="text-truncate d-block text-muted" style="max-width: 160px; font-size: 11px;">Superadmin</small>
        </div>
    </div>

    <div class="sidebar-menu">
        <div class="menu-header">Platform</div>
        <a href="{{ route('superadmin.dashboard') }}" class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="{{ route('superadmin.workspaces.index') }}" class="nav-link {{ request()->routeIs('superadmin.workspaces.*') ? 'active' : '' }}">
            <i class="bi bi-building"></i> Workspaces
        </a>
        <a href="{{ route('superadmin.users.index') }}" class="nav-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}">
            <i class="bi bi-people"></i> Users
        </a>

        <div class="menu-header">Billing</div>
        <a href="{{ route('superadmin.plans.index') }}" class="nav-link {{ request()->routeIs('superadmin.plans.*') ? 'active' : '' }}">
            <i class="bi bi-layers"></i> Plans
        </a>
        <a href="{{ route('superadmin.coupons.index') }}" class="nav-link {{ request()->routeIs('superadmin.coupons.*') ? 'active' : '' }}">
            <i class="bi bi-ticket-perforated"></i> Coupons
        </a>
        <a href="{{ route('superadmin.invoices.index') }}" class="nav-link {{ request()->routeIs('superadmin.invoices.*') ? 'active' : '' }}">
            <i class="bi bi-receipt"></i> Invoices
        </a>

        <div class="menu-header">Settings</div>
        <a href="{{ route('superadmin.settings.general') }}" class="nav-link {{ request()->routeIs('superadmin.settings.general*') ? 'active' : '' }}">
            <i class="bi bi-gear"></i> General
        </a>
        <a href="{{ route('superadmin.settings.smtp') }}" class="nav-link {{ request()->routeIs('superadmin.settings.smtp*') ? 'active' : '' }}">
            <i class="bi bi-envelope"></i> SMTP
        </a>
        <a href="{{ route('superadmin.settings.payments') }}" class="nav-link {{ request()->routeIs('superadmin.settings.payments*') ? 'active' : '' }}">
            <i class="bi bi-credit-card"></i> Payment Gateways
        </a>
        <a href="{{ route('superadmin.settings.templates') }}" class="nav-link {{ request()->routeIs('superadmin.settings.templates*') ? 'active' : '' }}">
            <i class="bi bi-file-earmark-text"></i> Email Templates
        </a>

        <div class="menu-header">App</div>
        <a href="{{ route('dashboard') }}" class="nav-link">
            <i class="bi bi-box-arrow-left"></i> Tenant App
        </a>
    </div>
</div>
