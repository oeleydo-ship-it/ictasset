{{-- Sidebar Navigation --}}
<div class="sidebar" id="mainSidebar">
    <div class="sidebar-brand text-decoration-none">
        <div class="brand-icon d-flex align-items-center justify-content-center">
            @if(\App\Models\Setting::get('app_logo'))
                <img src="{{ Storage::url(\App\Models\Setting::get('app_logo')) }}" alt="Logo"
                    style="max-height: 32px; max-width: 100%;">
            @else
                <i class="bi bi-pc-display-horizontal"></i>
            @endif
        </div>
        <div class="sidebar-brand-text ms-2">
            <h5 class="mb-0 text-truncate" style="max-width: 160px; font-size: 16px;">
                {{ \App\Models\Setting::get('app_name', 'ICT Asset') }}</h5>
            <small class="text-truncate d-block text-muted" style="max-width: 160px; font-size: 11px;">Management
                System</small>
        </div>
        <button class="sidebar-collapse-btn d-none d-md-flex ms-auto" id="sidebarCollapseBtn" title="Toggle sidebar">
            <i class="bi bi-chevron-left" id="sidebarCollapseIcon"></i>
        </button>
    </div>

    <div class="sidebar-menu">
        <div class="menu-header">Main</div>

        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" data-label="Dashboard">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        @if(auth()->user()->hasAnyPermission(['assets.view','categories.view','brands.view','models.view']))
            <div class="menu-header">Asset Management</div>

            @if(auth()->user()->hasPermission('assets.view'))
            <a href="{{ route('assets.index') }}" class="nav-link {{ request()->routeIs('assets.*') ? 'active' : '' }}" data-label="Assets">
                <i class="bi bi-box-seam"></i> Assets
            </a>
            @endif
            @if(auth()->user()->hasPermission('categories.view'))
            <a href="{{ route('categories.index') }}"
                class="nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}" data-label="Categories">
                <i class="bi bi-tags"></i> Categories
            </a>
            @endif
            @if(auth()->user()->hasPermission('brands.view'))
            <a href="{{ route('brands.index') }}" class="nav-link {{ request()->routeIs('brands.*') ? 'active' : '' }}" data-label="Brands">
                <i class="bi bi-bookmark-star"></i> Brands
            </a>
            @endif
            @if(auth()->user()->hasPermission('models.view'))
            <a href="{{ route('asset-models.index') }}"
                class="nav-link {{ request()->routeIs('asset-models.*') ? 'active' : '' }}" data-label="Models">
                <i class="bi bi-cpu"></i> Models
            </a>
            @endif
        @endif

        @if(auth()->user()->hasAnyPermission(['assignments.view','maintenance.view','licenses.view','accessories.view','consumables.view','components.view']))
            <div class="menu-header">Operations</div>

            @if(auth()->user()->hasPermission('assignments.view'))
            <a href="{{ route('assignments.index') }}"
                class="nav-link {{ request()->routeIs('assignments.*') ? 'active' : '' }}" data-label="Assignments">
                <i class="bi bi-arrow-left-right"></i> Assignments
            </a>
            @endif
            @if(auth()->user()->hasPermission('maintenance.view'))
            <a href="{{ route('maintenance.index') }}"
                class="nav-link {{ request()->routeIs('maintenance.*') ? 'active' : '' }}" data-label="Maintenance">
                <i class="bi bi-tools"></i> Maintenance
            </a>
            @endif
            @if(auth()->user()->hasPermission('licenses.view'))
            <a href="{{ route('software-licenses.index') }}"
                class="nav-link {{ request()->routeIs('software-licenses.*') ? 'active' : '' }}" data-label="Software Licenses">
                <i class="bi bi-key"></i> Software Licenses
            </a>
            @endif
            @if(auth()->user()->hasPermission('accessories.view'))
            <a href="{{ route('accessories.index') }}"
                class="nav-link {{ request()->routeIs('accessories.*') ? 'active' : '' }}" data-label="Accessories">
                <i class="bi bi-mouse2"></i> Accessories
            </a>
            @endif
            @if(auth()->user()->hasPermission('consumables.view'))
            <a href="{{ route('consumables.index') }}"
                class="nav-link {{ request()->routeIs('consumables.*') ? 'active' : '' }}" data-label="Consumables">
                <i class="bi bi-box2"></i> Consumables
            </a>
            @endif
            @if(auth()->user()->hasPermission('components.view'))
            <a href="{{ route('components.index') }}"
                class="nav-link {{ request()->routeIs('components.*') ? 'active' : '' }}" data-label="Components">
                <i class="bi bi-motherboard"></i> Components
            </a>
            @endif
        @endif

        {{-- Requests Section --}}
        @if(auth()->user()->hasAnyPermission(['requests.view_own','requests.view_all']))
            <div class="menu-header">Requests</div>

            <a href="{{ route('item-requests.my-requests') }}"
                class="nav-link {{ request()->routeIs('item-requests.my-requests') ? 'active' : '' }}" data-label="My Requests">
                <i class="bi bi-file-earmark-text"></i> My Requests
            </a>
            @if(auth()->user()->hasPermission('requests.view_all'))
            <a href="{{ route('item-requests.index') }}"
                class="nav-link {{ request()->routeIs('item-requests.index') ? 'active' : '' }}" data-label="All Requests">
                <i class="bi bi-files"></i> All Requests
            </a>
            <a href="{{ route('item-requests.pending') }}"
                class="nav-link {{ request()->routeIs('item-requests.pending') ? 'active' : '' }}" data-label="Pending Approval">
                <i class="bi bi-hourglass-split"></i> Pending Approval
                @php $pendingCount = \App\Models\ItemRequest::pending()->count(); @endphp
                @if($pendingCount > 0)
                    <span class="badge bg-warning ms-auto">{{ $pendingCount }}</span>
                @endif
            </a>
            <a href="{{ route('item-requests.fulfillment') }}"
                class="nav-link {{ request()->routeIs('item-requests.fulfillment') ? 'active' : '' }}" data-label="Fulfillment Queue">
                <i class="bi bi-box-seam"></i> Fulfillment Queue
            </a>
            @endif
        @endif

        @if(auth()->user()->hasAnyPermission(['departments.view','locations.view','suppliers.view','employees.view']))
            <div class="menu-header">Organization</div>

            @if(auth()->user()->hasPermission('departments.view'))
            <a href="{{ route('departments.index') }}"
                class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}" data-label="Departments">
                <i class="bi bi-building"></i> Departments
            </a>
            @endif
            @if(auth()->user()->hasPermission('locations.view'))
            <a href="{{ route('locations.index') }}"
                class="nav-link {{ request()->routeIs('locations.*') ? 'active' : '' }}" data-label="Locations">
                <i class="bi bi-geo-alt"></i> Locations
            </a>
            @endif
            @if(auth()->user()->hasPermission('suppliers.view'))
            <a href="{{ route('suppliers.index') }}"
                class="nav-link {{ request()->routeIs('suppliers.*') ? 'active' : '' }}" data-label="Suppliers">
                <i class="bi bi-truck"></i> Suppliers
            </a>
            @endif
            @if(auth()->user()->hasPermission('employees.view'))
            <a href="{{ route('employees.index') }}"
                class="nav-link {{ request()->routeIs('employees.*') ? 'active' : '' }}" data-label="Employees">
                <i class="bi bi-people"></i> Employees
            </a>
            @endif
        @endif

        @if(auth()->user()->hasPermission('reports.view'))
            <div class="menu-header">Reports & Logs</div>

            <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" data-label="Reports">
                <i class="bi bi-file-earmark-bar-graph"></i> Reports
            </a>
        @endif

        @if(auth()->user()->isAdmin())
            <div class="menu-header">Administration</div>

            @if(auth()->user()->isPlatformAdmin() && \App\Models\PlatformSetting::isSaas())
            <a href="{{ route('superadmin.dashboard') }}"
                class="nav-link {{ request()->routeIs('superadmin.*') ? 'active' : '' }}" data-label="Superadmin">
                <i class="bi bi-shield-lock"></i> Superadmin
            </a>
            @endif
            @if(\App\Models\PlatformSetting::isSaas())
            <a href="{{ route('billing.index') }}"
                class="nav-link {{ request()->routeIs('billing.*') ? 'active' : '' }}" data-label="Billing">
                <i class="bi bi-credit-card"></i> Billing
            </a>
            @endif

            <a href="{{ route('admin.settings') }}"
                class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" data-label="Admin Dashboard">
                <i class="bi bi-sliders"></i> Admin Dashboard
            </a>
            <a href="{{ route('admin.users.index') }}"
                class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" data-label="Users">
                <i class="bi bi-person-gear"></i> Users
            </a>
            <a href="{{ route('admin.roles.index') }}"
                class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" data-label="Roles & Permissions">
                <i class="bi bi-shield-lock"></i> Roles & Permissions
            </a>
            <a href="{{ route('admin.teams.index') }}"
                class="nav-link {{ request()->routeIs('admin.teams.*') ? 'active' : '' }}" data-label="Teams">
                <i class="bi bi-people-fill"></i> Teams
            </a>
            <a href="{{ route('settings.index') }}" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" data-label="General Settings">
                <i class="bi bi-gear"></i> General Settings
            </a>
            <a href="{{ route('audit-logs.index') }}"
                class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}" data-label="Audit Logs">
                <i class="bi bi-clipboard-data"></i> Audit Logs
            </a>
            <a href="{{ route('admin.updates.index') }}"
                class="nav-link {{ request()->routeIs('admin.updates.*') ? 'active' : '' }}" data-label="System Updates">
                <i class="bi bi-cloud-arrow-down"></i> System Updates
            </a>
        @endif

        @if(auth()->user()->role === 'employee')
            {{-- Employee menu --}}
            <a href="{{ route('my-assets') }}" class="nav-link {{ request()->routeIs('my-assets') ? 'active' : '' }}" data-label="My Assets">
                <i class="bi bi-box-seam"></i> My Assets
            </a>
            <a href="{{ route('item-requests.create') }}" class="nav-link {{ request()->routeIs('item-requests.create') ? 'active' : '' }}" data-label="New Request">
                <i class="bi bi-plus-circle"></i> New Request
            </a>
        @endif

        <div class="menu-header">Account</div>

        <a href="{{ route('profile.show') }}"
            class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" data-label="My Profile">
            <i class="bi bi-person-circle"></i> My Profile
        </a>
        <a href="{{ route('notifications.index') }}"
            class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" data-label="Notifications">
            <i class="bi bi-bell"></i> Notifications
        </a>
    </div>
</div>