@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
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
            <div class="card p-3">
                <h6 class="fw-semibold mb-3"><i class="bi bi-pie-chart me-2 text-primary"></i>Assets by Status</h6>
                <canvas id="statusChart" height="250"></canvas>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card p-3">
                <h6 class="fw-semibold mb-3"><i class="bi bi-bar-chart me-2 text-primary"></i>Assets by Category</h6>
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>

    <!-- Alerts Row -->
    <div class="row g-3 mb-4">
        {{-- Warranty Expiring --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-shield-exclamation me-2 text-warning"></i>Upcoming Warranty
                        Expirations</h6>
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
                                        <tr>
                                            <td>{{ $asset->name }}</td>
                                            <td><code>{{ $asset->asset_code }}</code></td>
                                            <td>{{ $asset->warranty_end->format('M d, Y') }}</td>
                                            <td><span class="badge bg-warning">{{ now()->diffInDays($asset->warranty_end) }}
                                                    days</span></td>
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

        {{-- Low Stock Accessories --}}
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-exclamation-triangle me-2 text-danger"></i>Low Stock
                        Accessories</h6>
                    @if($lowStockItems->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Available</th>
                                        <th>Min Level</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowStockItems as $item)
                                        <tr>
                                            <td>{{ $item->name }}</td>
                                            <td>{{ $item->available_quantity }}</td>
                                            <td>{{ $item->min_stock_level }}</td>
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
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low Stock
                        Consumables</h6>
                    @if($lowStockConsumables->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Available</th>
                                        <th>Min Level</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($lowStockConsumables as $item)
                                        <tr>
                                            <td><a href="{{ route('consumables.show', $item) }}">{{ $item->name }}</a></td>
                                            <td>{{ $item->available_quantity }}</td>
                                            <td>{{ $item->min_stock_level }}</td>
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
    </div>

    <!-- Recent Activity -->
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
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Assets by Status - Doughnut Chart
            const statusData = @json($assetsByStatus);
            new Chart(document.getElementById('statusChart'), {
                type: 'doughnut',
                data: {
                    labels: Object.keys(statusData).map(s => s.charAt(0).toUpperCase() + s.slice(1)),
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

            // Assets by Category - Bar Chart
            const categoryData = @json($assetsByCategory);
            new Chart(document.getElementById('categoryChart'), {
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
        });
    </script>
@endpush