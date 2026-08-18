<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::get('app_name', 'ICT Asset Management') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>

<body>
    <!-- Sidebar -->
    @include('layouts.partials.sidebar')

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navbar -->
        @include('layouts.partials.navbar')

        @if(session('impersonator_id'))
            <div class="alert alert-warning rounded-0 mb-0 d-flex justify-content-between align-items-center px-4">
                <span><i class="bi bi-incognito me-2"></i>You are impersonating this workspace as {{ auth()->user()->name }}.</span>
                <form method="POST" action="{{ route('impersonation.stop') }}">
                    @csrf
                    <button class="btn btn-sm btn-dark">Stop impersonating</button>
                </form>
            </div>
        @endif

        <!-- Content -->
        <div class="content-wrapper">
            {{-- Flash Messages --}}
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
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-2"></i>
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
        // Mobile sidebar toggle
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.querySelector('.sidebar').classList.toggle('show');
        });

        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert-dismissible').forEach(el => {
                new bootstrap.Alert(el).close();
            });
        }, 5000);

        // ── Desktop sidebar collapse ─────────────────────────────────
        (function () {
            const sidebar    = document.getElementById('mainSidebar');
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

            // Restore state on load (desktop only)
            if (window.innerWidth > 768 && localStorage.getItem(STORAGE_KEY) === '1') {
                setCollapsed(true);
            }

            // Toggle button click
            collapseBtn?.addEventListener('click', function (e) {
                e.stopPropagation();
                setCollapsed(!sidebar.classList.contains('collapsed'));
            });

            // Click on collapsed sidebar to expand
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