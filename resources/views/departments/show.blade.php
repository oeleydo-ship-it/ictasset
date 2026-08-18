@extends('layouts.app')
@section('title', $department->name . ' — Department')
@section('content')

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $department->name }}
                <span class="badge bg-{{ $department->status_badge }} ms-2" style="font-size:.65em;vertical-align:middle;">{{ $department->status_label }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('departments.index') }}">Departments</a></li>
                    <li class="breadcrumb-item active">{{ $department->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-1 flex-wrap">
            <a href="{{ route('departments.edit', $department) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            <form method="POST" action="{{ route('departments.destroy', $department) }}" class="d-inline"
                  onsubmit="return confirm('Delete this department? This action cannot be undone.')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
            </form>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success py-2 mb-3">{{ session('success') }}</div>
    @endif

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $department->employees_count }}</div>
                <small class="text-muted">Employees</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $department->assets_count }}</div>
                <small class="text-muted">Assets</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $department->manager?->name ?? '—' }}</div>
                <small class="text-muted">Manager</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-dark">{{ $department->location?->full_location ?? '—' }}</div>
                <small class="text-muted">Location</small>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column — Department Information --}}
        <div class="col-lg-5">

            {{-- Basic Information --}}
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-info-circle me-2"></i>Department Information</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><td class="text-muted" style="width:40%">Name</td><td class="fw-medium">{{ $department->name }}</td></tr>
                            <tr><td class="text-muted">Code</td><td>{{ $department->code ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Status</td><td><span class="badge bg-{{ $department->status_badge }}">{{ $department->status_label }}</span></td></tr>
                            <tr><td class="text-muted">Location</td><td>{{ $department->location?->full_location ?? $department->location?->name ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Manager</td><td>{{ $department->manager?->name ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Description</td><td>{{ $department->description ?? '—' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Contact Details --}}
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-telephone me-2"></i>Contact Details</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><td class="text-muted" style="width:40%">Phone</td><td>{{ $department->phone ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Email</td><td>
                                @if($department->email)
                                    <a href="mailto:{{ $department->email }}">{{ $department->email }}</a>
                                @else —
                                @endif
                            </td></tr>
                            <tr><td class="text-muted">Extension</td><td>{{ $department->extension ?? '—' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Location Details --}}
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Location Details</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><td class="text-muted" style="width:40%">Full Location</td><td>{{ $department->location?->full_location ?? $department->location?->name ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Building</td><td>{{ $department->location?->building ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Floor</td><td>{{ $department->location?->floor ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Room</td><td>{{ $department->location?->room ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Section</td><td>{{ $department->location?->section ?? '—' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Organization --}}
            <div class="card mb-3">
                <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Organization</div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <tbody>
                            <tr><td class="text-muted" style="width:40%">Cost Center</td><td>{{ $department->cost_center ?? '—' }}</td></tr>
                            <tr><td class="text-muted">Budget Code</td><td>{{ $department->budget_code ?? '—' }}</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Notes & Meta --}}
            @if($department->notes)
                <div class="card mb-3">
                    <div class="card-header"><i class="bi bi-journal-text me-2"></i>Notes</div>
                    <div class="card-body"><p class="mb-0">{{ $department->notes }}</p></div>
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-body py-2">
                    <small class="text-muted">
                        Created {{ $department->created_at?->format('M d, Y H:i') }}
                        @if($department->createdBy) by {{ $department->createdBy->name }} @endif
                        @if($department->updated_at && $department->updated_at->ne($department->created_at))
                            <br>Updated {{ $department->updated_at->format('M d, Y H:i') }}
                            @if($department->updatedBy) by {{ $department->updatedBy->name }} @endif
                        @endif
                    </small>
                </div>
            </div>
        </div>

        {{-- Right Column — Employees & Assets --}}
        <div class="col-lg-7">

            {{-- Employees Tab --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-people me-2"></i>Employees ({{ $department->employees->count() }})</span>
                </div>
                <div class="card-body p-0">
                    @if($department->employees->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Code</th>
                                        <th>Designation</th>
                                        <th>Email</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($department->employees as $emp)
                                        <tr>
                                            <td class="fw-medium">{{ $emp->name }}</td>
                                            <td><small class="text-muted font-monospace">{{ $emp->employee_code ?? '—' }}</small></td>
                                            <td><small>{{ $emp->designation ?? '—' }}</small></td>
                                            <td><small>{{ $emp->email ?? '—' }}</small></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-people fs-3 d-block mb-1"></i>No employees in this department
                        </div>
                    @endif
                </div>
            </div>

            {{-- Assets Tab --}}
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-box-seam me-2"></i>Assets ({{ $department->assets->count() }})</span>
                </div>
                <div class="card-body p-0">
                    @if($department->assets->count())
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Brand</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($department->assets as $asset)
                                        <tr>
                                            <td><code class="text-nowrap">{{ $asset->asset_code }}</code></td>
                                            <td>
                                                <a href="{{ route('assets.show', $asset) }}" class="text-decoration-none fw-medium">{{ $asset->name }}</a>
                                            </td>
                                            <td><small>{{ $asset->category?->name ?? '—' }}</small></td>
                                            <td><small>{{ $asset->brand?->name ?? '—' }}</small></td>
                                            <td><span class="badge bg-{{ $asset->status_badge }}">{{ $asset->status_label }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-box-seam fs-3 d-block mb-1"></i>No assets assigned to this department
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>

@endsection
