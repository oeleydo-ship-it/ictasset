{{-- Top Navigation Bar --}}
@php $authUser = auth()->user(); @endphp
<div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm d-md-none" id="sidebarToggle">
            <i class="bi bi-list fs-4"></i>
        </button>
        <h6 class="page-title mb-0">@yield('title', 'Dashboard')</h6>
    </div>

    <div class="navbar-right">
        {{-- Workspace Switcher (SaaS mode) --}}
        @if($authUser && \App\Models\PlatformSetting::isSaas() && !request()->routeIs('superadmin.*') && \App\Support\WorkspaceContext::id())
            @php
                $userWorkspaces = $authUser->workspaces()->orderBy('name')->get();
                $activeWorkspace = \App\Support\WorkspaceContext::current();
            @endphp
            @if($activeWorkspace)
                @if($userWorkspaces->count() > 1)
                    <div class="dropdown me-2 d-none d-sm-block">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            <i class="bi bi-buildings me-1"></i>{{ $activeWorkspace->name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li class="dropdown-header small text-muted">Switch Workspace</li>
                            @foreach($userWorkspaces as $wsItem)
                                <li>
                                    <form method="POST" action="{{ route('workspaces.switch', $wsItem) }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item d-flex align-items-center justify-content-between {{ (int) $wsItem->id === (int) $activeWorkspace->id ? 'active' : '' }}">
                                            <span>{{ $wsItem->name }}</span>
                                            @if((int) $wsItem->id === (int) $activeWorkspace->id)
                                                <i class="bi bi-check2 ms-2"></i>
                                            @endif
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <span class="badge text-bg-light border text-secondary me-2 d-none d-md-inline-flex align-items-center">
                        <i class="bi bi-building me-1"></i>{{ $activeWorkspace->name }}
                    </span>
                @endif
            @endif
        @endif

        {{-- Global Unified Search --}}
        @if($authUser && !request()->routeIs('superadmin.*') && \App\Support\WorkspaceContext::id() && $authUser->hasAnyPermission(['assets.view','employees.view','licenses.view','accessories.view','consumables.view','components.view','requests.view_own','requests.view_all']))
            <div class="position-relative d-none d-md-block me-2" id="globalSearchWrapper">
                <form method="GET" action="{{ $authUser->hasPermission('assets.view') ? route('assets.index') : route('global.search') }}" id="globalSearchForm" data-has-assets-view="{{ $authUser->hasPermission('assets.view') ? '1' : '0' }}">
                    <div class="input-group input-group-sm" style="width: 280px;">
                        <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="search" id="globalSearchInput" class="form-control border-start-0 border-end-0"
                               placeholder="Search anything... (Ctrl+K)" autocomplete="off"
                               value="{{ request()->routeIs('assets.*') ? request('search') : '' }}">
                        <span class="input-group-text bg-transparent border-start-0 text-muted" style="font-size: 11px;">Ctrl+K</span>
                    </div>
                </form>
                <div id="globalSearchResults" class="dropdown-menu shadow-lg border-0 p-0 w-100" style="min-width: 340px; max-height: 420px; overflow-y: auto; display: none; position: absolute; top: 100%; right: 0; z-index: 1050;"></div>
            </div>
        @endif

        {{-- Theme Toggle --}}
        <button type="button" class="btn btn-sm btn-link text-secondary p-1 border-0" id="themeToggleBtn" title="Toggle light / dark theme" aria-label="Toggle theme">
            <i class="bi bi-moon-stars" id="themeToggleIcon" style="font-size: 17px;"></i>
        </button>

        {{-- Notifications Dropdown --}}
        @php
            $unreadCount = $navbarUnreadCount ?? 0;
            $recentNotifications = $navbarRecentNotifications ?? collect();
        @endphp
        <div class="dropdown">
            <button class="notification-bell position-relative border-0 bg-transparent" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <i class="bi bi-bell"></i>
                @if($unreadCount > 0)
                    <span class="badge bg-danger rounded-pill position-absolute" style="top:-4px;right:-6px;font-size:10px;min-width:18px;">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0" style="width:380px;max-height:480px;overflow:hidden;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-body-tertiary">
                    <h6 class="mb-0 fw-semibold" style="font-size:14px;">Notifications</h6>
                    <div class="d-flex gap-2">
                        @if($unreadCount > 0)
                            <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm text-primary p-0" style="font-size:12px;">Mark all read</button>
                            </form>
                        @endif
                    </div>
                </div>
                <div style="max-height:360px;overflow-y:auto;">
                    @forelse($recentNotifications as $n)
                        @php
                            $iconMap = [
                                'stock_alert' => 'bi-exclamation-triangle text-warning',
                                'assignment'  => 'bi-person-check text-primary',
                                'maintenance' => 'bi-tools text-info',
                                'warranty'    => 'bi-shield-exclamation text-danger',
                                'license'     => 'bi-key text-primary',
                                'license_key_expiry' => 'bi-key text-warning',
                                'license_contract_expiry' => 'bi-key text-danger',
                                'license_renewal_due' => 'bi-arrow-repeat text-info',
                                'system'      => 'bi-gear text-secondary',
                            ];
                            $icon = $iconMap[$n->type] ?? 'bi-bell text-primary';
                            $url  = $n->data['url'] ?? route('notifications.index');
                        @endphp
                        <a href="{{ $url }}" class="d-flex align-items-start gap-2 px-3 py-2 border-bottom text-decoration-none text-body {{ $n->read_at ? '' : 'bg-body-tertiary' }}" style="font-size:13px;">
                            <div class="flex-shrink-0 mt-1">
                                <i class="bi {{ $icon }}" style="font-size:16px;"></i>
                            </div>
                            <div class="flex-grow-1 min-width-0">
                                <div class="fw-semibold text-truncate">{{ $n->title }}</div>
                                <div class="text-muted text-truncate" style="font-size:12px;">{{ Str::limit($n->message, 80) }}</div>
                                <small class="text-muted" style="font-size:11px;">{{ $n->created_at->diffForHumans() }}</small>
                            </div>
                            @if(!$n->read_at)
                                <div class="flex-shrink-0">
                                    <span class="d-inline-block rounded-circle bg-primary" style="width:8px;height:8px;"></span>
                                </div>
                            @endif
                        </a>
                    @empty
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-bell-slash d-block mb-1" style="font-size:24px;"></i>
                            <small>No notifications</small>
                        </div>
                    @endforelse
                </div>
                <div class="text-center border-top py-2">
                    <a href="{{ route('notifications.index') }}" class="text-decoration-none small fw-medium">
                        View All Notifications <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- User Dropdown --}}
        @if($authUser)
        <div class="dropdown">
            <div class="user-dropdown" data-bs-toggle="dropdown">
                <div class="user-avatar overflow-hidden">
                    @if($authUser->avatar)
                        <img src="{{ Storage::disk('public')->url($authUser->avatar) }}" alt="{{ $authUser->name }}" style="width:100%;height:100%;object-fit:cover;">
                    @else
                        {{ strtoupper(substr($authUser->name, 0, 1)) }}
                    @endif
                </div>
                <div class="d-none d-md-block">
                    <div style="font-size: 13px; font-weight: 500;">{{ $authUser->name }}</div>
                    <div style="font-size: 11px; color: #999;">
                        {{ ucfirst(str_replace('_', ' ', $authUser->role)) }}</div>
                </div>
                <i class="bi bi-chevron-down" style="font-size: 12px; color: #999;"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text text-muted small">{{ $authUser->email }}</span></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="{{ route('profile.show') }}">
                        <i class="bi bi-person-circle me-2"></i>My Profile
                    </a>
                </li>
                @if($authUser->isPlatformAdmin() && \App\Models\PlatformSetting::isSaas())
                <li>
                    <a class="dropdown-item" href="{{ route('superadmin.dashboard') }}">
                        <i class="bi bi-shield-lock me-2"></i>Superadmin
                    </a>
                </li>
                @endif
                @if($authUser->isAdmin())
                <li>
                    <a class="dropdown-item" href="{{ route('admin.settings') }}">
                        <i class="bi bi-sliders me-2"></i>Administration
                    </a>
                </li>
                @endif
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="dropdown-item text-danger" type="submit">
                            <i class="bi bi-box-arrow-right me-2"></i>Logout
                        </button>
                    </form>
                </li>
            </ul>
        </div>
        @endif
    </div>
</div>

<script>
    (function () {
        // Theme switcher
        const toggleBtn = document.getElementById('themeToggleBtn');
        const toggleIcon = document.getElementById('themeToggleIcon');
        const applyIcon = (theme) => {
            if (!toggleIcon) return;
            toggleIcon.className = theme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        };
        applyIcon(document.documentElement.getAttribute('data-bs-theme') || 'light');

        toggleBtn?.addEventListener('click', function () {
            const current = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            if (next === 'dark') {
                document.documentElement.setAttribute('data-bs-theme', 'dark');
            } else {
                document.documentElement.removeAttribute('data-bs-theme');
            }
            try { localStorage.setItem('ictasset_theme', next); } catch (e) {}
            applyIcon(next);
        });

        // Global Search Command Palette
        const searchForm = document.getElementById('globalSearchForm');
        const input = document.getElementById('globalSearchInput');
        const dropdown = document.getElementById('globalSearchResults');
        const wrapper = document.getElementById('globalSearchWrapper');
        if (!input || !dropdown || !wrapper) return;

        searchForm?.addEventListener('submit', function (e) {
            if (searchForm.dataset.hasAssetsView !== '1') {
                e.preventDefault();
                const firstLink = dropdown.querySelector('a.dropdown-item');
                if (firstLink) {
                    window.location.href = firstLink.getAttribute('href');
                }
            }
        });

        let debounceTimer = null;

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                input.focus();
                input.select();
            } else if (e.key === 'Escape') {
                dropdown.style.display = 'none';
            }
        });

        document.addEventListener('click', function (e) {
            if (!wrapper.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        input.addEventListener('input', function () {
            const q = input.value.trim();
            clearTimeout(debounceTimer);

            if (q.length < 2) {
                dropdown.style.display = 'none';
                dropdown.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(async () => {
                try {
                    const response = await fetch(`{{ route('global.search') }}?q=${encodeURIComponent(q)}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!response.ok) return;
                    const data = await response.json();
                    const items = data.results || [];

                    if (!items.length) {
                        dropdown.innerHTML = '<div class="p-3 text-center text-muted small">No matching records found.</div>';
                        dropdown.style.display = 'block';
                        return;
                    }

                    let html = '';
                    let lastGroup = '';
                    items.forEach(item => {
                        if (item.group !== lastGroup) {
                            lastGroup = item.group;
                            html += `<div class="px-3 py-1 bg-body-tertiary text-muted fw-semibold text-uppercase" style="font-size:10px;letter-spacing:.5px;">${escapeHtml(item.group)}</div>`;
                        }
                        html += `
                            <a href="${escapeHtml(item.url)}" class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 border-bottom">
                                <i class="bi ${escapeHtml(item.icon)} text-primary"></i>
                                <div class="flex-grow-1 min-width-0">
                                    <div class="fw-medium text-truncate" style="font-size:13px;">${escapeHtml(item.title)}</div>
                                    <div class="text-muted text-truncate" style="font-size:11px;">${escapeHtml(item.subtitle)}</div>
                                </div>
                                <span class="badge bg-secondary-subtle text-secondary-emphasis" style="font-size:10px;">${escapeHtml(item.badge)}</span>
                            </a>
                        `;
                    });
                    dropdown.innerHTML = html;
                    dropdown.style.display = 'block';
                } catch (e) {}
            }, 220);
        });
    })();
</script>
