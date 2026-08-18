@extends('layouts.app')
@section('title', 'Locations')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Locations</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Locations</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()->role !== 'employee')
            <a href="{{ route('locations.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>Add Location
            </a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div>
                    <small class="text-muted">Total Locations</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-success">{{ $summary['active'] }}</div>
                    <small class="text-muted">Active</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-secondary">{{ $summary['empty'] }}</div>
                    <small class="text-muted">Empty Locations</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center">
                <div class="card-body p-3">
                    <div class="fw-bold fs-4 text-info">{{ $summary['total_assets'] }}</div>
                    <small class="text-muted">Assets Placed</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('locations.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm"
                        placeholder="Search name, code, city, building..." value="{{ request('search') }}">
                </div>
                <div class="col-md-2">
                    <select name="type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(['headquarters','branch','warehouse','office','server_room','store','remote_site'] as $t)
                            <option value="{{ $t }}" {{ request('type') === $t ? 'selected' : '' }}>
                                {{ ucwords(str_replace('_', ' ', $t)) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="active"      {{ request('status') === 'active'      ? 'selected' : '' }}>Active</option>
                        <option value="inactive"    {{ request('status') === 'inactive'    ? 'selected' : '' }}>Inactive</option>
                        <option value="maintenance" {{ request('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="building" class="form-select form-select-sm">
                        <option value="">All Buildings</option>
                        @foreach($buildings as $b)
                            <option value="{{ $b }}" {{ request('building') === $b ? 'selected' : '' }}>{{ $b }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm flex-fill">
                        <i class="bi bi-funnel me-1"></i>Filter
                    </button>
                    <a href="{{ route('locations.index') }}" class="btn btn-outline-secondary btn-sm" title="Clear">
                        <i class="bi bi-x-lg"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Name / Code</th>
                        <th>Type</th>
                        <th>Address</th>
                        <th>Building / Floor / Room</th>
                        <th>Contact</th>
                        <th class="text-center">Assets</th>
                        <th class="text-center">Acc.</th>
                        <th class="text-center">Con.</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($locations as $loc)
                        <tr>
                            <td>
                                <a href="{{ route('locations.show', $loc) }}"
                                   class="fw-semibold text-decoration-none">{{ $loc->name }}</a>
                                @if($loc->code)
                                    <br><small class="text-muted font-monospace">{{ $loc->code }}</small>
                                @endif
                                @if($loc->parent)
                                    <br><small class="text-muted"><i class="bi bi-diagram-2 me-1"></i>{{ $loc->parent->name }}</small>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $loc->type_color }}">
                                    {{ $loc->type_label }}
                                </span>
                            </td>
                            <td>
                                <small>
                                    {{ $loc->address ?? '' }}
                                    @if($loc->city) <br>{{ $loc->city }}{{ $loc->country ? ', ' . $loc->country : '' }} @endif
                                </small>
                            </td>
                            <td>
                                <small class="text-muted">
                                    @if($loc->physical_path)
                                        {{ $loc->physical_path }}
                                    @else
                                        -
                                    @endif
                                </small>
                            </td>
                            <td>
                                @if($loc->contact_person)
                                    <small>{{ $loc->contact_person }}</small>
                                    @if($loc->phone)<br><small class="text-muted">{{ $loc->phone }}</small>@endif
                                @else
                                    -
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary">{{ $loc->assets_count }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-info">{{ $loc->accessories_count }}</span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary">{{ $loc->consumables_count }}</span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $loc->status_color }}">
                                    {{ ucfirst($loc->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="btn-group">
                                    <a href="{{ route('locations.show', $loc) }}"
                                       class="btn btn-sm btn-outline-secondary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if(auth()->user()->role !== 'employee')
                                        <a href="{{ route('locations.edit', $loc) }}"
                                           class="btn btn-sm btn-outline-primary" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        @if($loc->status !== 'inactive')
                                            <form action="{{ route('locations.archive', $loc) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Archive this location?');">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-warning" title="Archive">
                                                    <i class="bi bi-archive"></i>
                                                </button>
                                            </form>
                                        @endif
                                        <form action="{{ route('locations.destroy', $loc) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Delete this location permanently? This cannot be undone.');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"
                                                {{ ($loc->assets_count + $loc->accessories_count + $loc->consumables_count) > 0 ? 'disabled' : '' }}>
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-geo-alt fs-3 d-block mb-2"></i>
                                No locations found.
                                @if(request()->hasAny(['search','type','status','building']))
                                    <a href="{{ route('locations.index') }}" class="ms-1">Clear filters</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($locations->hasPages())
            <div class="p-3 border-top">{{ $locations->links() }}</div>
        @endif
    </div>

@endsection