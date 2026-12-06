@extends('layouts.app')
@section('title', $employee->display_name . ' — Employee')
@section('content')

@php $e = $employee; @endphp

{{-- Header --}}
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-1">
            {{ $e->display_name }}
            <span class="badge bg-{{ $e->status_badge }} ms-2" style="font-size:.65em;vertical-align:middle;">{{ $e->status_label }}</span>
        </h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
                <li class="breadcrumb-item active">{{ $e->employee_code }}</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-1">
        <a href="{{ route('employees.edit', $e) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        <form method="POST" action="{{ route('employees.destroy', $e) }}" class="d-inline"
              onsubmit="return confirm('Delete this employee?')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
        </form>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success py-2 mb-3">{{ session('success') }}</div>
@endif

@php
    $linkedUserRole = $e->user?->roles->pluck('name')->first() ?? \App\Models\User::getRoleLabel($e->user->role ?? 'employee');
    $linkedUserPermissionCount = $e->user?->getAllPermissions()->count() ?? 0;
@endphp

{{-- Pending Returns Alert --}}
@if($pendingReturns->count())
    <div class="alert alert-warning py-2 mb-3">
        <i class="bi bi-exclamation-triangle me-2"></i>
        <strong>{{ $pendingReturns->count() }} overdue return(s)</strong> — assets past their expected return date.
    </div>
@endif

<div class="row g-3">

    {{-- LEFT: Profile Card --}}
    <div class="col-lg-4">

        {{-- Profile Summary --}}
        <div class="card mb-3">
            <div class="card-body text-center p-4">
                @if($e->photo)
                    <img src="{{ Storage::disk('public')->url($e->photo) }}" alt="{{ $e->display_name }}" class="rounded-circle mb-3" style="width:72px;height:72px;object-fit:cover;">
                @else
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-3 fw-bold"
                         style="width:72px;height:72px;font-size:1.6rem;">
                        {{ $e->initials }}
                    </div>
                @endif
                <h5 class="fw-bold mb-1">{{ $e->display_name }}</h5>
                <p class="text-muted mb-2">{{ $e->job_title_display }}</p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <span class="badge bg-info text-nowrap">{{ $e->employee_code }}</span>
                    <span class="badge bg-{{ $e->status_badge }}">{{ $e->status_label }}</span>
                    <span class="badge bg-light text-dark border">{{ $e->employment_type_label }}</span>
                </div>
            </div>
        </div>

        {{-- Employee Info --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Employee Info</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td class="text-muted" style="width:40%">Department</td>
                            <td>{{ $e->department?->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted">Location</td>
                            <td><small>{{ $e->full_location_label }}</small></td></tr>
                        <tr><td class="text-muted">Manager</td>
                            <td>{{ $e->manager?->display_name ?? '—' }}</td></tr>
                        <tr><td class="text-muted">Team</td>
                            <td>{{ $e->team?->name ?? '—' }}</td></tr>
                        <tr><td class="text-muted">Joined</td>
                            <td>{{ $e->joining_date?->format('M d, Y') ?? '—' }}</td></tr>
                        @if($e->end_date)
                        <tr><td class="text-muted">End Date</td>
                            <td>{{ $e->end_date->format('M d, Y') }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Contact --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-telephone me-2"></i>Contact</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td class="text-muted" style="width:40%">Email</td>
                            <td>@if($e->email)<a href="mailto:{{ $e->email }}">{{ $e->email }}</a>@else —@endif</td></tr>
                        @if($e->work_email)
                        <tr><td class="text-muted">Work Email</td>
                            <td><small>{{ $e->work_email }}</small></td></tr>
                        @endif
                        <tr><td class="text-muted">Phone</td><td>{{ $e->phone ?? '—' }}</td></tr>
                        @if($e->alternate_phone)
                        <tr><td class="text-muted">Alt. Phone</td><td>{{ $e->alternate_phone }}</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Login Account --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-key me-2"></i>Login Account</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        @if($e->user)
                            <tr><td class="text-muted" style="width:40%">Status</td>
                                <td><span class="badge bg-{{ $e->user->status_badge }}">{{ $e->user->status_label }}</span></td></tr>
                            <tr><td class="text-muted">Email</td><td><small>{{ $e->user->email }}</small></td></tr>
                            <tr><td class="text-muted">Role</td>
                                <td>
                                    <span class="badge bg-primary">{{ $linkedUserRole }}</span>
                                    <small class="text-muted d-block mt-1">{{ $linkedUserPermissionCount }} effective permission(s)</small>
                                </td></tr>
                            @if($e->user->last_login_at)
                            <tr><td class="text-muted">Last Login</td>
                                <td><small>{{ $e->user->last_login_at->diffForHumans() }}</small></td></tr>
                            @endif
                        @else
                            <tr><td colspan="2" class="text-center py-3 text-muted">
                                <i class="bi bi-person-x d-block mb-1"></i>No login account
                                <a href="{{ route('employees.edit', $e) }}" class="d-block small mt-1">Create account</a>
                            </td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Emergency Contact --}}
        @if($e->emergency_contact_name || $e->emergency_contact_phone)
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-heart-pulse me-2"></i>Emergency Contact</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td class="text-muted" style="width:40%">Name</td><td>{{ $e->emergency_contact_name ?? '—' }}</td></tr>
                        <tr><td class="text-muted">Phone</td><td>{{ $e->emergency_contact_phone ?? '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        @if($e->notes)
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-journal-text me-2"></i>Notes</div>
            <div class="card-body"><p class="mb-0 small">{{ $e->notes }}</p></div>
        </div>
        @endif

    </div>

    {{-- RIGHT: Tabs --}}
    <div class="col-lg-8">

        {{-- Tab Nav --}}
        <ul class="nav nav-tabs mb-3" id="empTabs" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#tab-assets">
                    <i class="bi bi-box-seam me-1"></i>Assets
                    @if($activeAssignments->count())<span class="badge bg-primary ms-1">{{ $activeAssignments->count() }}</span>@endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab-history">
                    <i class="bi bi-clock-history me-1"></i>History
                    @if($historyAssignments->count())<span class="badge bg-secondary ms-1">{{ $historyAssignments->count() }}</span>@endif
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab-licenses">
                    <i class="bi bi-key me-1"></i>Licenses
                    @if($activeLicenses->count())<span class="badge bg-info ms-1">{{ $activeLicenses->count() }}</span>@endif
                </a>
            </li>
            @if($pendingReturns->count())
            <li class="nav-item">
                <a class="nav-link text-danger" data-bs-toggle="tab" href="#tab-overdue">
                    <i class="bi bi-exclamation-triangle me-1"></i>Overdue
                    <span class="badge bg-danger ms-1">{{ $pendingReturns->count() }}</span>
                </a>
            </li>
            @endif
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#tab-activity">
                    <i class="bi bi-activity me-1"></i>Activity
                </a>
            </li>
        </ul>

        <div class="tab-content">

            {{-- Active Assets --}}
            <div class="tab-pane fade show active" id="tab-assets">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-box-seam me-2"></i>Currently Assigned Assets ({{ $activeAssignments->count() }})</span>
                    </div>
                    <div class="card-body p-0">
                        @if($activeAssignments->count())
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Asset</th>
                                            <th>Code</th>
                                            <th>Category</th>
                                            <th>Assigned</th>
                                            <th>Due</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($activeAssignments as $a)
                                            <tr class="{{ $a->is_overdue ? 'table-warning' : '' }}">
                                                <td>
                                                    <a href="{{ route('assets.show', $a->asset) }}" class="fw-medium text-decoration-none">{{ $a->asset->name }}</a>
                                                    <br><small class="text-muted">{{ $a->asset->brand?->name }}</small>
                                                </td>
                                                <td><code class="text-nowrap">{{ $a->asset->asset_code }}</code></td>
                                                <td><small>{{ $a->asset->category?->name ?? '—' }}</small></td>
                                                <td class="text-nowrap"><small>{{ $a->assigned_date->format('M d, Y') }}</small></td>
                                                <td class="text-nowrap">
                                                    @if($a->expected_return_date)
                                                        <small class="{{ $a->is_overdue ? 'text-danger fw-bold' : '' }}">
                                                            {{ $a->expected_return_date->format('M d, Y') }}
                                                            @if($a->is_overdue)<i class="bi bi-exclamation-triangle-fill ms-1"></i>@endif
                                                        </small>
                                                    @else<small class="text-muted">—</small>@endif
                                                </td>
                                                <td><span class="badge bg-{{ $a->status_badge }}">{{ $a->status_label }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-box-seam fs-3 d-block mb-2"></i>No assets currently assigned
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- History --}}
            <div class="tab-pane fade" id="tab-history">
                <div class="card">
                    <div class="card-header"><i class="bi bi-clock-history me-2"></i>Assignment History ({{ $historyAssignments->count() }})</div>
                    <div class="card-body p-0">
                        @if($historyAssignments->count())
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Asset</th>
                                            <th>Assigned</th>
                                            <th>Returned</th>
                                            <th>By</th>
                                            <th>Status</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($historyAssignments as $a)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('assets.show', $a->asset) }}" class="text-decoration-none fw-medium">{{ $a->asset->name }}</a>
                                                    <br><code class="small">{{ $a->asset->asset_code }}</code>
                                                </td>
                                                <td class="text-nowrap"><small>{{ $a->assigned_date->format('M d, Y') }}</small></td>
                                                <td class="text-nowrap"><small>{{ $a->returned_date?->format('M d, Y') ?? '—' }}</small></td>
                                                <td><small>{{ $a->assignedByUser?->name ?? '—' }}</small></td>
                                                <td><span class="badge bg-{{ $a->status_badge }}">{{ $a->status_label }}</span></td>
                                                <td>
                                                    @if($a->notes)<small title="{{ $a->notes }}">{{ Str::limit($a->notes, 30) }}</small>@endif
                                                    @if($a->return_notes)<br><small class="text-success"><i class="bi bi-reply me-1"></i>{{ Str::limit($a->return_notes, 30) }}</small>@endif
                                                    @if(!$a->notes && !$a->return_notes)<small class="text-muted">—</small>@endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-clock-history fs-3 d-block mb-2"></i>No assignment history
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Licenses --}}
            <div class="tab-pane fade" id="tab-licenses">
                <div class="card">
                    <div class="card-header"><i class="bi bi-key me-2"></i>Software Licenses ({{ $activeLicenses->count() }})</div>
                    <div class="card-body p-0">
                        @if($activeLicenses->count())
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Software</th>
                                            <th>Publisher</th>
                                            <th>Assigned</th>
                                            <th>Expiry</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($activeLicenses as $la)
                                            <tr>
                                                <td>
                                                    <a href="{{ route('software-licenses.show', $la->softwareLicense) }}" class="fw-medium text-decoration-none">
                                                        {{ $la->softwareLicense->name }}
                                                    </a>
                                                    @if($la->softwareLicense->version)
                                                        <small class="text-muted ms-1">v{{ $la->softwareLicense->version }}</small>
                                                    @endif
                                                </td>
                                                <td><small>{{ $la->softwareLicense->publisher ?? '—' }}</small></td>
                                                <td class="text-nowrap"><small>{{ ($la->assigned_at ?? $la->assigned_date)?->format('M d, Y') ?? '—' }}</small></td>
                                                <td class="text-nowrap">
                                                    @if($la->softwareLicense->expiry_date)
                                                        <span class="badge bg-{{ $la->softwareLicense->is_expired ? 'danger' : ($la->softwareLicense->is_expiring_soon ? 'warning' : 'success') }}">
                                                            {{ $la->softwareLicense->expiry_date->format('M d, Y') }}
                                                        </span>
                                                    @else
                                                        <small class="text-muted">Perpetual</small>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-key fs-3 d-block mb-2"></i>No software licenses assigned
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Overdue Returns --}}
            @if($pendingReturns->count())
            <div class="tab-pane fade" id="tab-overdue">
                <div class="card border-danger">
                    <div class="card-header text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Overdue Returns ({{ $pendingReturns->count() }})</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Asset</th>
                                        <th>Assigned</th>
                                        <th>Due Date</th>
                                        <th>Days Overdue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($pendingReturns as $a)
                                        <tr class="table-danger">
                                            <td>
                                                <a href="{{ route('assets.show', $a->asset) }}" class="fw-medium text-decoration-none">{{ $a->asset->name }}</a>
                                                <br><code class="small">{{ $a->asset->asset_code }}</code>
                                            </td>
                                            <td class="text-nowrap"><small>{{ $a->assigned_date->format('M d, Y') }}</small></td>
                                            <td class="text-nowrap text-danger fw-bold">{{ $a->expected_return_date->format('M d, Y') }}</td>
                                            <td><span class="badge bg-danger">{{ $a->expected_return_date->diffInDays(now()) }} days</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Activity Log --}}
            <div class="tab-pane fade" id="tab-activity">
                <div class="card">
                    <div class="card-header"><i class="bi bi-activity me-2"></i>Activity Log ({{ $activityLog->count() }})</div>
                    <div class="card-body p-0">
                        @if($activityLog->count())
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                        <tr>
                                            <th>Action</th>
                                            <th>Description</th>
                                            <th>By</th>
                                            <th>When</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($activityLog as $log)
                                            <tr>
                                                <td>
                                                    @php
                                                        $actionColor = match($log->action) {
                                                            'created'  => 'success',
                                                            'updated'  => 'primary',
                                                            'deleted'  => 'danger',
                                                            'assigned' => 'info',
                                                            'returned' => 'secondary',
                                                            default    => 'secondary',
                                                        };
                                                    @endphp
                                                    <span class="badge bg-{{ $actionColor }}">{{ ucfirst($log->action) }}</span>
                                                </td>
                                                <td><small>{{ $log->description }}</small></td>
                                                <td><small>{{ $log->user?->name ?? 'System' }}</small></td>
                                                <td class="text-nowrap"><small title="{{ $log->created_at->format('M d, Y H:i') }}">{{ $log->created_at->diffForHumans() }}</small></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-activity fs-3 d-block mb-2"></i>No activity recorded
                            </div>
                        @endif
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

@endsection