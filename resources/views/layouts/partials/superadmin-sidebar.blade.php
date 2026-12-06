<div class="sidebar" id="mainSidebar">
    <div class="sidebar-brand text-decoration-none">
        <div class="brand-icon d-flex align-items-center justify-content-center">
            <i class="bi bi-shield-lock"></i>
        </div>
        <div class="sidebar-brand-text ms-2">
            <h5 class="mb-0 text-truncate" style="max-width: 160px; font-size: 16px;">
                {{ \App\Models\PlatformSetting::get('platform_name', 'ICT Asset') }}
            </h5>
            <small class="text-truncate d-block" style="max-width: 160px; font-size: 11px;">Superadmin</small>
        </div>
        <button class="sidebar-collapse-btn d-none d-md-flex ms-auto" id="sidebarCollapseBtn" title="Toggle sidebar">
            <i class="bi bi-chevron-left" id="sidebarCollapseIcon"></i>
        </button>
    </div>

    <div class="sidebar-menu">
        <div class="menu-header">Platform</div>
        <a href="{{ route('superadmin.dashboard') }}" class="nav-link {{ request()->routeIs('superadmin.dashboard') ? 'active' : '' }}" data-label="Dashboard">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="{{ route('superadmin.workspaces.index') }}" class="nav-link {{ request()->routeIs('superadmin.workspaces.*') ? 'active' : '' }}" data-label="Workspaces">
            <i class="bi bi-building"></i> Workspaces
        </a>
        <a href="{{ route('superadmin.users.index') }}" class="nav-link {{ request()->routeIs('superadmin.users.*') ? 'active' : '' }}" data-label="Users">
            <i class="bi bi-people"></i> Users
        </a>

        <div class="menu-header">Billing</div>
        <a href="{{ route('superadmin.plans.index') }}" class="nav-link {{ request()->routeIs('superadmin.plans.*') ? 'active' : '' }}" data-label="Plans">
            <i class="bi bi-layers"></i> Plans
        </a>
        <a href="{{ route('superadmin.coupons.index') }}" class="nav-link {{ request()->routeIs('superadmin.coupons.*') ? 'active' : '' }}" data-label="Coupons">
            <i class="bi bi-ticket-perforated"></i> Coupons
        </a>
        <a href="{{ route('superadmin.invoices.index') }}" class="nav-link {{ request()->routeIs('superadmin.invoices.*') ? 'active' : '' }}" data-label="Invoices">
            <i class="bi bi-receipt"></i> Invoices
        </a>

        <div class="menu-header">Website &amp; CMS</div>
        <a href="{{ route('superadmin.pages.index') }}" class="nav-link {{ request()->routeIs('superadmin.pages.*') ? 'active' : '' }}" data-label="Website Pages">
            <i class="bi bi-window-sidebar"></i> Website Pages
        </a>
        <a href="{{ route('superadmin.support-messages.index') }}" class="nav-link {{ request()->routeIs('superadmin.support-messages.*') ? 'active' : '' }} d-flex align-items-center justify-content-between" data-label="Support Inbox">
            <span><i class="bi bi-inbox"></i> Support Inbox</span>
            @if(($superadminNewMessagesCount ?? 0) > 0)
                <span class="badge bg-primary rounded-pill">{{ $superadminNewMessagesCount }}</span>
            @endif
        </a>
        <a href="{{ route('home', ['preview' => 1]) }}" target="_blank" class="nav-link" data-label="View Public Site">
            <i class="bi bi-box-arrow-up-right"></i> View Public Site
        </a>

        <div class="menu-header">Settings</div>
        <a href="{{ route('superadmin.settings.general') }}" class="nav-link {{ request()->routeIs('superadmin.settings.general*') ? 'active' : '' }}" data-label="General">
            <i class="bi bi-gear"></i> General
        </a>
        <a href="{{ route('superadmin.settings.smtp') }}" class="nav-link {{ request()->routeIs('superadmin.settings.smtp*') ? 'active' : '' }}" data-label="SMTP">
            <i class="bi bi-envelope"></i> SMTP
        </a>
        <a href="{{ route('superadmin.settings.payments') }}" class="nav-link {{ request()->routeIs('superadmin.settings.payments*') ? 'active' : '' }}" data-label="Payment Gateways">
            <i class="bi bi-credit-card"></i> Payment Gateways
        </a>
        <a href="{{ route('superadmin.settings.templates') }}" class="nav-link {{ request()->routeIs('superadmin.settings.templates*') ? 'active' : '' }}" data-label="Email Templates">
            <i class="bi bi-file-earmark-text"></i> Email Templates
        </a>

        <a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" data-label="Roles & Permissions">
            <i class="bi bi-shield-check"></i> Roles & Permissions
        </a>
        <a href="{{ route('admin.updates.index') }}" class="nav-link {{ request()->routeIs('admin.updates.*') ? 'active' : '' }}" data-label="System Updates">
            <i class="bi bi-cloud-arrow-down"></i> System Updates
        </a>
        <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" data-label="Audit Logs">
            <i class="bi bi-clipboard-data"></i> Audit Logs
        </a>

        @if(\App\Models\PlatformSetting::isSingleCompany())
            <div class="menu-header">App</div>
            <a href="{{ route('dashboard') }}" class="nav-link" data-label="Tenant App">
                <i class="bi bi-box-arrow-left"></i> Tenant App
            </a>
        @else
            <div class="menu-header">Workspaces</div>
            <a href="{{ route('superadmin.workspaces.index') }}" class="nav-link" data-label="Switch via Workspace">
                <i class="bi bi-eye"></i> Impersonate Tenant
            </a>
        @endif
    </div>
</div>
