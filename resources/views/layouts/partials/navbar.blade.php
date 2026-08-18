{{-- Top Navigation Bar --}}
<div class="top-navbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm d-md-none" id="sidebarToggle">
            <i class="bi bi-list fs-4"></i>
        </button>
        <h6 class="page-title mb-0">@yield('title', 'Dashboard')</h6>
    </div>

    <div class="navbar-right">
        {{-- Global Search --}}
        @if(auth()->user()->role !== 'employee')
            <form method="GET" action="{{ route('assets.index') }}" class="d-none d-md-flex me-3">
                <div class="input-group input-group-sm" style="width: 250px;">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="Search assets..."
                        value="{{ request()->routeIs('assets.*') ? request('search') : '' }}">
                </div>
            </form>
        @endif

        {{-- Notifications Dropdown --}}
        @php
            $unreadCount = \App\Models\Notification::where('user_id', auth()->id())->whereNull('read_at')->count();
            $recentNotifications = \App\Models\Notification::where('user_id', auth()->id())
                ->latest()->take(8)->get();
        @endphp
        <div class="dropdown">
            <button class="notification-bell position-relative border-0 bg-transparent" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                <i class="bi bi-bell"></i>
                @if($unreadCount > 0)
                    <span class="badge bg-danger rounded-pill position-absolute" style="top:-4px;right:-6px;font-size:10px;min-width:18px;">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end shadow-lg border-0 p-0" style="width:380px;max-height:480px;overflow:hidden;">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom bg-light">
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
                                'license'     => 'bi-key text-purple',
                                'system'      => 'bi-gear text-secondary',
                            ];
                            $icon = $iconMap[$n->type] ?? 'bi-bell text-primary';
                            $url  = $n->data['url'] ?? null;
                        @endphp
                        <div class="d-flex align-items-start gap-2 px-3 py-2 border-bottom {{ $n->read_at ? '' : 'bg-light' }}" style="font-size:13px;">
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
                        </div>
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
        <div class="dropdown">
            <div class="user-dropdown" data-bs-toggle="dropdown">
                <div class="user-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>
                <div class="d-none d-md-block">
                    <div style="font-size: 13px; font-weight: 500;">{{ auth()->user()->name }}</div>
                    <div style="font-size: 11px; color: #999;">
                        {{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</div>
                </div>
                <i class="bi bi-chevron-down" style="font-size: 12px; color: #999;"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text text-muted small">{{ auth()->user()->email }}</span></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('profile.show') }}">
                        <i class="bi bi-person-circle me-2"></i>My Profile
                    </a>
                </li>
                @if(auth()->user()->isPlatformAdmin() && \App\Models\PlatformSetting::isSaas())
                <li>
                    <a class="dropdown-item" href="{{ route('superadmin.dashboard') }}">
                        <i class="bi bi-shield-lock me-2"></i>Superadmin
                    </a>
                </li>
                @endif
                @if(auth()->user()->isAdmin())
                <li>
                    <a class="dropdown-item" href="{{ route('admin.settings') }}">
                        <i class="bi bi-sliders me-2"></i>Administration
                    </a>
                </li>
                @endif
                <li>
                    <hr class="dropdown-divider">
                </li>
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
    </div>
</div>