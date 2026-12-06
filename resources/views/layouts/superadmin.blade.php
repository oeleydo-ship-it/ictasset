<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Superadmin') - {{ \App\Models\PlatformSetting::get('platform_name', 'ICT Asset SaaS') }}</title>
    <script>
        (function () {
            try {
                const theme = localStorage.getItem('ictasset_theme');
                if (theme === 'dark') {
                    document.documentElement.setAttribute('data-bs-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    @include('layouts.partials.superadmin-sidebar')

    <div class="main-content">
        @include('layouts.partials.navbar')

        <div class="content-wrapper">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('info'))
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="bi bi-info-circle me-2"></i>{{ session('info') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </div>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.querySelector('.sidebar')?.classList.toggle('show');
        });

        setTimeout(() => {
            if (!window.bootstrap) return;
            document.querySelectorAll('.alert-dismissible').forEach(el => {
                new window.bootstrap.Alert(el).close();
            });
        }, 5000);

        (function () {
            const sidebar = document.getElementById('mainSidebar');
            const mainContent = document.querySelector('.main-content');
            const collapseBtn = document.getElementById('sidebarCollapseBtn');
            const collapseIcon = document.getElementById('sidebarCollapseIcon');
            if (!sidebar || !mainContent) return;

            const STORAGE_KEY = 'sidebarCollapsed';

            function setCollapsed(collapsed) {
                if (collapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('sidebar-collapsed');
                    if (collapseIcon) {
                        collapseIcon.classList.remove('bi-chevron-left');
                        collapseIcon.classList.add('bi-chevron-right');
                    }
                } else {
                    sidebar.classList.remove('collapsed');
                    mainContent.classList.remove('sidebar-collapsed');
                    if (collapseIcon) {
                        collapseIcon.classList.remove('bi-chevron-right');
                        collapseIcon.classList.add('bi-chevron-left');
                    }
                }
                localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
            }

            if (window.innerWidth > 768 && localStorage.getItem(STORAGE_KEY) === '1') {
                setCollapsed(true);
            }

            collapseBtn?.addEventListener('click', function (e) {
                e.stopPropagation();
                setCollapsed(!sidebar.classList.contains('collapsed'));
            });

            sidebar.addEventListener('click', function (e) {
                if (sidebar.classList.contains('collapsed') && !e.target.closest('a')) {
                    setCollapsed(false);
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
