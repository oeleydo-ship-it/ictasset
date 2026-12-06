@extends('layouts.app')
@section('title', 'Reports')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">Reports</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Reports</li>
            </ol>
        </nav>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <a href="{{ route('reports.assets') }}" class="card text-decoration-none"
                style="border-left: 4px solid var(--primary);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-gradient-primary rounded p-3"><i class="bi bi-box-seam text-white fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Asset Report</h6><small class="text-muted">Complete asset
                            inventory list</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.assignments') }}" class="card text-decoration-none"
                style="border-left: 4px solid var(--info);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-gradient-info rounded p-3"><i
                            class="bi bi-arrow-left-right text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Assignment Report</h6><small class="text-muted">Asset assignment
                            history</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.maintenance') }}" class="card text-decoration-none"
                style="border-left: 4px solid var(--warning);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-gradient-warning rounded p-3"><i class="bi bi-tools text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Maintenance Report</h6><small class="text-muted">Maintenance cost
                            and history</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.warranty') }}" class="card text-decoration-none"
                style="border-left: 4px solid var(--danger);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-gradient-danger rounded p-3"><i
                            class="bi bi-shield-exclamation text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Warranty Report</h6><small class="text-muted">Warranty expiration
                            tracking</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.departments') }}" class="card text-decoration-none"
                style="border-left: 4px solid var(--success);">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-gradient-success rounded p-3"><i class="bi bi-building text-white fs-4"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Department Report</h6><small class="text-muted">Assets by
                            department</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.consumables') }}" class="card text-decoration-none"
                style="border-left: 4px solid #6f42c1;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon rounded p-3" style="background: linear-gradient(135deg, #6f42c1, #9b59b6);"><i class="bi bi-box2 text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Consumables Report</h6><small class="text-muted">Stock levels and inventory value</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.licenses') }}" class="card text-decoration-none"
                style="border-left: 4px solid #0d9488;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon rounded p-3" style="background: linear-gradient(135deg, #0d9488, #14b8a6);"><i class="bi bi-key text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Software Licenses Report</h6><small class="text-muted">Seat utilization, compliance, and expirations</small>
                    </div>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('reports.depreciation') }}" class="card text-decoration-none"
                style="border-left: 4px solid #2563eb;">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon rounded p-3" style="background: linear-gradient(135deg, #2563eb, #3b82f6);"><i class="bi bi-graph-down-arrow text-white fs-4"></i></div>
                    <div>
                        <h6 class="fw-bold mb-1 text-dark">Depreciation &amp; Valuation</h6><small class="text-muted">Purchase cost, book value, and depreciation</small>
                    </div>
                </div>
            </a>
        </div>
    </div>

    {{-- Quick Export --}}
    <h5 class="fw-bold mb-2 mt-4"><i class="bi bi-download me-2"></i>Quick Export</h5>
    <div class="card mb-4">
        <div class="card-body">
            <p class="text-muted small mb-3">Export any report directly in your preferred format.</p>
            <div class="row g-3">
                @php
                    $exportTypes = [
                        'assets'       => ['icon' => 'bi-box-seam',           'label' => 'Assets'],
                        'assignments'  => ['icon' => 'bi-arrow-left-right',   'label' => 'Assignments'],
                        'maintenance'  => ['icon' => 'bi-tools',              'label' => 'Maintenance'],
                        'warranty'     => ['icon' => 'bi-shield-exclamation', 'label' => 'Warranty'],
                        'departments'  => ['icon' => 'bi-building',           'label' => 'Departments'],
                        'consumables'  => ['icon' => 'bi-box2',               'label' => 'Consumables'],
                        'accessories'  => ['icon' => 'bi-headset',            'label' => 'Accessories'],
                        'components'   => ['icon' => 'bi-cpu',                'label' => 'Components'],
                        'licenses'     => ['icon' => 'bi-key',                'label' => 'Software Licenses'],
                        'depreciation' => ['icon' => 'bi-graph-down-arrow',   'label' => 'Depreciation'],
                    ];
                @endphp
                @foreach($exportTypes as $type => $info)
                    <div class="col-md-3 col-sm-6">
                        <div class="card h-100">
                            <div class="card-body p-3 text-center">
                                <i class="bi {{ $info['icon'] }} fs-4 text-primary d-block mb-2"></i>
                                <h6 class="fw-semibold mb-2">{{ $info['label'] }}</h6>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('reports.export', $type) }}?format=csv" class="btn btn-outline-success" title="CSV"><i class="bi bi-filetype-csv"></i></a>
                                    <a href="{{ route('reports.export', $type) }}?format=excel" class="btn btn-outline-primary" title="Excel"><i class="bi bi-file-earmark-excel"></i></a>
                                    <a href="{{ route('reports.export', $type) }}?format=pdf" class="btn btn-outline-danger" title="PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Bulk Import --}}
    <h5 class="fw-bold mb-2"><i class="bi bi-upload me-2"></i>Bulk Import</h5>
    <div class="card">
        <div class="card-body">
            <p class="text-muted small mb-3">Import data from CSV files. Download a template first to ensure correct field mapping.</p>
            <div class="row g-3">
                @php
                    $importTypes = [
                        'assets'       => ['icon' => 'bi-box-seam',  'label' => 'Assets',       'color' => 'primary'],
                        'accessories'  => ['icon' => 'bi-headset',   'label' => 'Accessories',   'color' => 'info'],
                        'consumables'  => ['icon' => 'bi-box2',      'label' => 'Consumables',   'color' => 'success'],
                        'components'   => ['icon' => 'bi-cpu',       'label' => 'Components',    'color' => 'warning'],
                    ];
                @endphp
                @foreach($importTypes as $type => $info)
                    <div class="col-md-3 col-sm-6">
                        <div class="card border-{{ $info['color'] }} h-100">
                            <div class="card-body p-3 text-center">
                                <i class="bi {{ $info['icon'] }} fs-4 text-{{ $info['color'] }} d-block mb-2"></i>
                                <h6 class="fw-semibold mb-2">{{ $info['label'] }}</h6>
                                <a href="{{ route('import.template', $type) }}" class="btn btn-outline-secondary btn-sm mb-2 d-block">
                                    <i class="bi bi-file-earmark-arrow-down me-1"></i>Download Template
                                </a>
                                <button type="button" class="btn btn-{{ $info['color'] }} btn-sm d-block w-100"
                                        data-bs-toggle="modal" data-bs-target="#importModal{{ ucfirst($type) }}">
                                    <i class="bi bi-upload me-1"></i>Import CSV
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Import Modals --}}
    @foreach($importTypes as $type => $info)
        <div class="modal fade" id="importModal{{ ucfirst($type) }}" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('import.process', $type) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi {{ $info['icon'] }} me-2"></i>Import {{ $info['label'] }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-info small py-2">
                                <i class="bi bi-info-circle me-1"></i>
                                <a href="{{ route('import.template', $type) }}">Download the CSV template</a> first to ensure your data matches the required format.
                            </div>
                            <div class="mb-3">
                                <label class="form-label">CSV File <span class="text-danger">*</span></label>
                                <input type="file" name="csv_file" class="form-control" accept=".csv,.txt" required>
                                <small class="text-muted">Max 10MB. UTF-8 encoded CSV with headers.</small>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="skip_duplicates" value="1" id="skip{{ ucfirst($type) }}" checked>
                                <label class="form-check-label small" for="skip{{ ucfirst($type) }}">Skip duplicate records</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-{{ $info['color'] }} btn-sm"><i class="bi bi-upload me-1"></i>Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

@endsection