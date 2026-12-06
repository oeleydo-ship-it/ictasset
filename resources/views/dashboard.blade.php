@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $authUser = auth()->user();
        $canQuickSearch = $authUser?->hasAnyPermission(['assets.view','employees.view','licenses.view','accessories.view','consumables.view','components.view','requests.view_own','requests.view_all']);
        $hasQuickActions = $canQuickSearch || $authUser?->hasAnyPermission(['assets.create', 'assignments.create', 'maintenance.create', 'licenses.create', 'reports.view']);
    @endphp
    @if($hasQuickActions)
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2 text-muted small fw-semibold text-uppercase" style="letter-spacing: 0.4px;">
                    <i class="bi bi-lightning-charge text-primary"></i> Quick Actions
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if($authUser?->hasPermission('assets.create'))
                        <a href="{{ route('assets.create') }}" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus-circle me-1"></i>Add Asset
                        </a>
                    @endif
                    @if($authUser?->hasPermission('assignments.create'))
                        <a href="{{ route('assignments.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-arrow-left-right me-1"></i>Assign Asset
                        </a>
                    @endif
                    @if($authUser?->hasPermission('maintenance.create'))
                        <a href="{{ route('maintenance.create') }}" class="btn btn-sm btn-outline-warning">
                            <i class="bi bi-tools me-1"></i>Log Maintenance
                        </a>
                    @endif
                    @if($authUser?->hasPermission('licenses.create'))
                        <a href="{{ route('software-licenses.create') }}" class="btn btn-sm btn-outline-info">
                            <i class="bi bi-key me-1"></i>Add License
                        </a>
                    @endif
                    @if($authUser?->hasPermission('reports.view'))
                        <a href="{{ route('reports.licenses') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-file-earmark-bar-graph me-1"></i>Licenses Report
                        </a>
                    @endif
                    @if($authUser?->hasPermission('assets.view'))
                        <a href="{{ route('assets.scan') }}" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-qr-code-scan me-1"></i>Scan Asset
                        </a>
                    @endif
                    @if($canQuickSearch)
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="dashboardQuickSearchBtn"
                                onclick="var s = document.getElementById('globalSearchInput'); if (s) { s.focus(); s.select(); }">
                            <i class="bi bi-search me-1"></i>Search <kbd class="ms-1">Ctrl+K</kbd>
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if(\App\Models\PlatformSetting::isSaas() && ($dashWs = \App\Support\WorkspaceContext::current()))
        @php
            $dashSub = $dashWs->currentSubscription();
            $dashUsage = app(\App\Services\WorkspaceQuotaService::class)->usage($dashWs);
            $dashKeys = ['assets', 'users', 'employees', 'licenses', 'storage_mb'];
        @endphp
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-body py-3 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div>
                        <span class="fw-semibold"><i class="bi bi-award text-primary me-1"></i>Plan: {{ $dashSub?->plan?->name ?? 'Workspace Plan' }}</span>
                        <span class="badge bg-{{ $dashWs->status_badge }} ms-2">{{ ucfirst($dashWs->status) }}</span>
                        @if($dashWs->status === 'trial' && $dashWs->trial_ends_at)
                            <small class="text-muted ms-2">Trial ends {{ $dashWs->trial_ends_at->format('M d, Y') }}</small>
                        @endif
                    </div>
                    @if($authUser?->isAdmin())
                        <a href="{{ route('billing.index') }}" class="btn btn-sm btn-outline-primary">Manage Plan & Quotas</a>
                    @endif
                </div>
                <div class="row g-3">
                    @foreach($dashKeys as $rk)
                        @php $res = $dashUsage['resources'][$rk] ?? null; @endphp
                        @if($res)
                            <div class="col-6 col-md">
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="text-muted">{{ $res['label'] }}</span>
                                    <span class="fw-semibold">{{ $res['used'] }}{{ $res['unit'] ? ' '.$res['unit'] : '' }} / {{ $res['limit'] !== null ? $res['limit'].($res['unit'] ? ' '.$res['unit'] : '') : '∞' }}</span>
                                </div>
                                @if($res['limit'])
                                    <div class="progress" style="height:5px;">
                                        <div class="progress-bar {{ $res['percent'] >= 90 ? 'bg-danger' : ($res['percent'] >= 75 ? 'bg-warning' : 'bg-primary') }}" style="width:{{ $res['percent'] }}%"></div>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Stats Cards Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-primary">
                <div class="stat-icon"><i class="bi bi-box-seam"></i></div>
                <div class="stat-value">{{ $stats['total_assets'] }}</div>
                <div class="stat-label">Total Assets</div>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-info">
                <div class="stat-icon"><i class="bi bi-person-check"></i></div>
                <div class="stat-value">{{ $stats['assigned_assets'] }}</div>
                <div class="stat-label">Assigned</div>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-success">
                <div class="stat-icon"><i class="bi bi-check-circle"></i></div>
                <div class="stat-value">{{ $stats['available_assets'] }}</div>
                <div class="stat-label">Available</div>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-warning">
                <div class="stat-icon"><i class="bi bi-tools"></i></div>
                <div class="stat-value">{{ $stats['maintenance_assets'] }}</div>
                <div class="stat-label">Maintenance</div>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-danger">
                <div class="stat-icon"><i class="bi bi-trash3"></i></div>
                <div class="stat-value">{{ $stats['disposed_assets'] }}</div>
                <div class="stat-label">Disposed</div>
            </div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card bg-gradient-dark">
                <div class="stat-icon"><i class="bi bi-people"></i></div>
                <div class="stat-value">{{ $stats['total_employees'] }}</div>
                <div class="stat-label">Employees</div>
            </div>
        </div>
    </div>

    <!-- Portfolio Value & Operations KPI Strip -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Portfolio Value</small>
                        <div class="fw-bold fs-4 text-primary">${{ number_format($stats['total_asset_value'] ?? 0, 2) }}</div>
                    </div>
                    <i class="bi bi-currency-dollar fs-2 text-primary opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Overdue Maintenance</small>
                        <div class="fw-bold fs-4 {{ $overdueMaintenance->count() > 0 ? 'text-danger' : 'text-success' }}">{{ $overdueMaintenance->count() }}</div>
                    </div>
                    <i class="bi bi-wrench-adjustable-circle fs-2 text-warning opacity-50"></i>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body d-flex align-items-center justify-content-between py-3">
                    <div>
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Low Stock Components</small>
                        <div class="fw-bold fs-4 {{ $lowStockComponents->count() > 0 ? 'text-warning' : 'text-success' }}">{{ $lowStockComponents->count() }}</div>
                    </div>
                    <i class="bi bi-motherboard fs-2 text-info opacity-50"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Stats Row -->
    @if(auth()->user()->hasAnyPermission(['requests.view_all', 'requests.approve', 'requests.fulfill']))
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-semibold mb-0"><i class="bi bi-file-earmark-text me-2 text-primary"></i>Request Overview</h6>
                        <a href="{{ route('item-requests.index') }}" class="btn btn-outline-primary btn-sm">View All</a>
                    </div>
                    <div class="row g-3">
                        <div class="col-6 col-lg-3">
                            <a href="{{ route('item-requests.pending') }}" class="text-decoration-none">
                                <div class="text-center p-2 rounded bg-light">
                                    <div class="fw-bold fs-4 text-warning">{{ $requestStats['pending'] }}</div>
                                    <small class="text-muted">Pending Approval</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-6 col-lg-3">
                            <a href="{{ route('item-requests.fulfillment') }}" class="text-decoration-none">
                                <div class="text-center p-2 rounded bg-light">
                                    <div class="fw-bold fs-4 text-success">{{ $requestStats['approved'] }}</div>
                                    <small class="text-muted">Awaiting Fulfillment</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="text-center p-2 rounded bg-light">
                                <div class="fw-bold fs-4 text-info">{{ $requestStats['fulfilled'] }}</div>
                                <small class="text-muted">Fulfilled This Month</small>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="text-center p-2 rounded bg-light">
                                <div class="fw-bold fs-4 text-danger">{{ $requestStats['urgent'] }}</div>
                                <small class="text-muted">Urgent Open</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card p-3 h-100">
                <h6 class="fw-semibold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Assets by Status</h6>
                @if($assetsByStatus->isNotEmpty())
                    <canvas id="statusChart" height="250"></canvas>
                @else
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-pie-chart fs-2 d-block mb-2 opacity-50"></i>
                        <small>No asset status data available yet.</small>
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card p-3 h-100">
                <h6 class="fw-semibold mb-3"><i class="bi bi-bar-chart me-2 text-primary"></i>Assets by Category</h6>
                @if($assetsByCategory->isNotEmpty())
                    <canvas id="categoryChart" height="250"></canvas>
                @else
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-bar-chart fs-2 d-block mb-2 opacity-50"></i>
                        <small>No categorized assets available yet.</small>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Alerts Row -->
    <div class="row g-3 mb-4">
        {{-- Warranty Expiring --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-shield-exclamation me-2 text-warning"></i>Upcoming Warranty Expirations</h6>
                    @if($warrantyExpiring->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Asset</th>
                                        <th>Code</th>
                                        <th>Expires</th>
                                        <th>Days Left</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($warrantyExpiring as $asset)
                                        @php $warrantyDays = (int) now()->startOfDay()->diffInDays($asset->warranty_end->startOfDay(), false); @endphp
                                        <tr>
                                            <td><a href="{{ route('assets.show', $asset) }}" class="text-decoration-none">{{ $asset->name }}</a></td>
                                            <td><code>{{ $asset->asset_code }}</code></td>
                                            <td>{{ $asset->warranty_end->format('M d, Y') }}</td>
                                            <td><span class="badge bg-warning">{{ max(0, $warrantyDays) }} days</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>No upcoming warranty expirations</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Overdue Maintenance --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-tools me-2 text-danger"></i>Overdue Maintenance</h6>
                    @if($overdueMaintenance->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Asset</th>
                                        <th>Type</th>
                                        <th>Due Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($overdueMaintenance as $m)
                                        <tr>
                                            <td><a href="{{ route('maintenance.show', $m) }}" class="text-decoration-none">{{ $m->asset?->name ?? 'Asset' }}</a></td>
                                            <td>{{ ucfirst($m->type) }}</td>
                                            <td>{{ $m->due_date?->format('M d, Y') ?? '—' }}</td>
                                            <td><span class="badge bg-danger">{{ ucfirst($m->status) }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>No overdue maintenance records</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Low Stock Accessories --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Low Stock Accessories</h6>
                    @if($lowStockItems->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Avail / Min</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowStockItems as $item)
                                        <tr>
                                            <td><a href="{{ route('accessories.show', $item) }}" class="text-decoration-none">{{ $item->name }}</a></td>
                                            <td>{{ $item->available_quantity }} / {{ $item->min_stock_level }}</td>
                                            <td><span class="badge bg-danger">Low Stock</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>All accessories are well stocked</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Low Stock Consumables --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock Consumables</h6>
                    @if($lowStockConsumables->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Avail / Min</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowStockConsumables as $item)
                                        <tr>
                                            <td><a href="{{ route('consumables.show', $item) }}" class="text-decoration-none">{{ $item->name }}</a></td>
                                            <td>{{ $item->available_quantity }} / {{ $item->min_stock_level }}</td>
                                            <td>
                                                @if($item->available_quantity == 0)
                                                    <span class="badge bg-dark">Out of Stock</span>
                                                @else
                                                    <span class="badge bg-warning">Low Stock</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>All consumables are well stocked</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Low Stock Components --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-motherboard me-2 text-info"></i>Low Stock Components</h6>
                    @if($lowStockComponents->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Avail / Min</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowStockComponents as $item)
                                        <tr>
                                            <td><a href="{{ route('components.show', $item) }}" class="text-decoration-none">{{ $item->name }}</a></td>
                                            <td>{{ $item->available_quantity }} / {{ $item->min_stock_level }}</td>
                                            <td><span class="badge bg-warning">Low Stock</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-muted mb-0"><i class="bi bi-check-circle me-1"></i>All components are well stocked</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    @if(auth()->user()->isAdmin() || auth()->user()->hasPermission('audit-logs.view'))
    <div class="card">
        <div class="card-body">
            <h6 class="fw-semibold mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Activity</h6>
            @if($recentActivity->count())
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>Description</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentActivity as $log)
                                <tr>
                                    <td>{{ $log->user?->name ?? 'System' }}</td>
                                    <td><span class="badge bg-info">{{ $log->action }}</span></td>
                                    <td>{{ Str::limit($log->description, 60) }}</td>
                                    <td class="text-muted">{{ $log->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-muted mb-0">No recent activity</p>
            @endif
        </div>
    </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const statusCanvas = document.getElementById('statusChart');
            const statusData = @json($assetsByStatus);
            if (statusCanvas && Object.keys(statusData).length > 0) {
                new Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: Object.keys(statusData).map(s => s.charAt(0).toUpperCase() + s.slice(1).replaceAll('_', ' ')),
                        datasets: [{
                            data: Object.values(statusData),
                            backgroundColor: ['#2ec4b6', '#4361ee', '#ff9f1c', '#e63946', '#6c757d', '#1d3557'],
                            borderWidth: 2,
                            borderColor: '#fff',
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { position: 'bottom' } },
                        cutout: '65%',
                    }
                });
            }

            const categoryCanvas = document.getElementById('categoryChart');
            const categoryData = @json($assetsByCategory);
            if (categoryCanvas && Object.keys(categoryData).length > 0) {
                new Chart(categoryCanvas, {
                    type: 'bar',
                    data: {
                        labels: Object.keys(categoryData),
                        datasets: [{
                            label: 'Assets',
                            data: Object.values(categoryData),
                            backgroundColor: '#4361ee',
                            borderRadius: 6,
                            barThickness: 35,
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, ticks: { stepSize: 1 } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        });
    </script>
@endpush
