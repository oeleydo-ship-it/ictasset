@extends('layouts.app')
@section('title', 'Software Licenses')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Software Licenses</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Licenses</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('software-licenses.export','pdf').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-pdf me-2 text-danger"></i>PDF</a></li>
                    <li><a class="dropdown-item" href="{{ route('software-licenses.export','csv').'?'.http_build_query(request()->query()) }}"><i class="bi bi-filetype-csv me-2 text-success"></i>CSV</a></li>
                    <li><a class="dropdown-item" href="{{ route('software-licenses.export','excel').'?'.http_build_query(request()->query()) }}"><i class="bi bi-file-earmark-excel me-2 text-success"></i>Excel</a></li>
                </ul>
            </div>
            @if(auth()->user()?->hasPermission('licenses.create'))
                <a href="{{ route('software-licenses.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Add License</a>
            @endif
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-primary">{{ $summary['total'] }}</div>
                <small class="text-muted">Total Licenses</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-success">{{ $summary['active'] }}</div>
                <small class="text-muted">Active</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-warning">{{ $summary['expiring_soon'] }}</div>
                <small class="text-muted">Expiring Soon</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-danger">{{ $summary['expired'] }}</div>
                <small class="text-muted">Expired</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-danger">{{ $summary['overused'] }}</div>
                <small class="text-muted">Overused</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-info">{{ $summary['total_seats'] }}</div>
                <small class="text-muted">Total Seats</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-secondary">{{ $summary['used_seats'] }}</div>
                <small class="text-muted">Used Seats</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3 col-xl">
            <div class="card text-center"><div class="card-body py-3">
                <div class="fs-4 fw-bold text-success">{{ max(0, $summary['available_seats']) }}</div>
                <small class="text-muted">Available</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body py-2">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['active','expired','expiring_soon','partially_expired','inactive','suspended','exhausted','overused'] as $s)
                            <option value="{{ $s }}" {{ request('status') == $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">License Type</label>
                    <select name="license_type" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['perpetual','subscription','trial','annual','monthly','volume','oem','enterprise'] as $t)
                            <option value="{{ $t }}" {{ request('license_type') == $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Assignment Type</label>
                    <select name="assignment_type" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['per_user','per_device','concurrent','site_license'] as $a)
                            <option value="{{ $a }}" {{ request('assignment_type') == $a ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$a)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Compliance</label>
                    <select name="compliance_status" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach(['compliant','underutilized','fully_utilized','overutilized','expired'] as $c)
                            <option value="{{ $c }}" {{ request('compliance_status') == $c ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$c)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-0">Supplier</label>
                    <select name="supplier_id" class="form-select form-select-sm">
                        <option value="">All</option>
                        @foreach($suppliers as $sup)
                            <option value="{{ $sup->id }}" {{ request('supplier_id') == $sup->id ? 'selected' : '' }}>{{ $sup->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <label class="form-label small mb-0">Expiry</label>
                    <select name="expiry_filter" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="expiring_soon" {{ request('expiry_filter') == 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                        <option value="expired" {{ request('expiry_filter') == 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i></button>
                    <a href="{{ route('software-licenses.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-key me-2"></i>Licenses ({{ $licenses->total() }})</h5>
            <form class="search-box" method="GET">
                @foreach(request()->except('search', 'page') as $k => $v)
                    @if(is_scalar($v) && $v !== '')
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endif
                @endforeach
                <i class="bi bi-search"></i><input type="text" name="search"
                    class="form-control" placeholder="Search..." value="{{ request('search') }}">
            </form>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Publisher</th>
                        <th>Type</th>
                        <th>Seats</th>
                        <th>Usage</th>
                        <th>Compliance</th>
                        <th>Supplier</th>
                        <th>Expiry</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($licenses as $lic)
                        <tr>
                            <td>
                                <a href="{{ route('software-licenses.show', $lic) }}" class="fw-medium text-decoration-none">{{ $lic->name }}</a>
                                @if($lic->version) <small class="text-muted d-block">v{{ $lic->version }}</small> @endif
                            </td>
                            <td>{{ $lic->publisher ?? '-' }}</td>
                            <td>
                                <small class="badge bg-light text-dark border">{{ $lic->license_type_label }}</small>
                                <small class="d-block text-muted" style="font-size:10px;">{{ $lic->assignment_type_label }}</small>
                            </td>
                            <td class="text-center">{{ $lic->total_seats }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height:6px;max-width:80px">
                                        @php $pct = $lic->total_seats > 0 ? min(100, ($lic->used_seats / $lic->total_seats * 100)) : 0; @endphp
                                        <div class="progress-bar {{ $pct >= 100 ? 'bg-danger' : ($pct >= 80 ? 'bg-warning' : 'bg-success') }}"
                                            style="width:{{ $pct }}%"></div>
                                    </div>
                                    <small>{{ $lic->used_seats }}/{{ $lic->total_seats }}</small>
                                </div>
                            </td>
                            <td><span class="badge bg-{{ $lic->compliance_badge }}">{{ ucfirst(str_replace('_',' ',$lic->compliance_status)) }}</span></td>
                            <td>{{ $lic->supplier?->name ?? '-' }}</td>
                            <td>
                                @if($lic->expiry_date)
                                    <span class="badge bg-{{ $lic->is_expired ? 'danger' : ($lic->is_expiring_soon ? 'warning' : 'success') }}">
                                        {{ $lic->expiry_date->format('M d, Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">Perpetual</span>
                                @endif
                            </td>
                            <td><span class="badge bg-{{ $lic->status_badge }}">{{ ucfirst(str_replace('_',' ',$lic->status)) }}</span></td>
                            <td>
                                <div class="action-btns">
                                    <a href="{{ route('software-licenses.show', $lic) }}" class="btn btn-icon btn-outline-info btn-sm"><i class="bi bi-eye"></i></a>
                                    @if(auth()->user()?->hasPermission('licenses.edit'))
                                        <a href="{{ route('software-licenses.edit', $lic) }}" class="btn btn-icon btn-outline-primary btn-sm"><i class="bi bi-pencil"></i></a>
                                    @endif
                                    @if(auth()->user()?->hasPermission('licenses.delete'))
                                        <form method="POST" action="{{ route('software-licenses.destroy', $lic) }}" class="d-inline" onsubmit="return confirm('Delete this license?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-4 text-muted">No licenses found</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($licenses->hasPages())
            <div class="p-3 border-top d-flex justify-content-end">
                {{ $licenses->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection