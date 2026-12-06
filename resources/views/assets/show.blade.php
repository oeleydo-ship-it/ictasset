@extends('layouts.app')
@section('title', 'Asset Details')

@section('content')

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $asset->name }}
                <code class="ms-2" style="font-size:14px;">{{ $asset->asset_code }}</code>
                <span class="badge bg-{{ $asset->status_badge }} ms-2" style="font-size:12px;">{{ $asset->status_label }}</span>
                <span class="badge bg-{{ $asset->condition_badge }} ms-1" style="font-size:12px;">{{ ucfirst($asset->condition) }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assets.index') }}">Assets</a></li>
                    <li class="breadcrumb-item active">{{ $asset->asset_code }}</li>
                </ol>
            </nav>
        </div>
        @php
            $authUser = auth()->user();
            $activeAssignment = $asset->activeAssignment;
            $isLocationDeployed = $activeAssignment && $activeAssignment->assignment_type === 'location';
            $isActivelyAssigned = in_array($asset->status, ['assigned', 'deployed']);
            $canAssignState = in_array($asset->status, ['available', 'in_stock'], true)
                && ($asset->category?->inheritedDefaults()['allow_assignment'] ?? true);
            $canTransferState = ! in_array($asset->status, ['retired', 'disposed', 'lost', 'stolen', 'maintenance', 'in_repair'], true);
            $canStartMaintState = ! in_array($asset->status, ['retired', 'disposed', 'lost', 'stolen', 'maintenance', 'in_repair'], true);
            $canRetireState = ! in_array($asset->status, ['assigned', 'deployed', 'maintenance', 'in_repair', 'retired', 'disposed'], true);
        @endphp
        <div class="d-flex gap-1 flex-wrap">
            @if($authUser?->hasPermission('assets.edit'))
                <a href="{{ route('assets.edit', $asset) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            @if($authUser?->hasPermission('assets.create'))
                <form method="POST" action="{{ route('assets.duplicate', $asset) }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="Duplicate Asset">
                        <i class="bi bi-copy me-1"></i>Duplicate
                    </button>
                </form>
            @endif
            <a href="{{ route('assets.print-label', $asset) }}" class="btn btn-outline-dark btn-sm" target="_blank"><i class="bi bi-printer me-1"></i>Label</a>
            @if($authUser?->hasPermission('assets.assign'))
                @if($canAssignState)
                    <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#assignModal"><i class="bi bi-person-plus me-1"></i>Assign</button>
                @elseif($isLocationDeployed)
                    <button class="btn btn-outline-secondary btn-sm" disabled title="Asset is deployed to a location. Return it first before reassigning."><i class="bi bi-person-plus me-1"></i>Assign</button>
                @endif
            @endif
            @if($isActivelyAssigned && $authUser?->hasPermission('assets.return'))
                <button class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#returnModal"><i class="bi bi-box-arrow-in-left me-1"></i>Return</button>
            @endif
            @if($canTransferState && $authUser?->hasPermission('assets.transfer'))
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal"><i class="bi bi-arrow-left-right me-1"></i>Transfer</button>
            @endif
            @if($canStartMaintState && $authUser?->hasPermission('maintenance.create'))
                <button class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#maintenanceModal"><i class="bi bi-tools me-1"></i>Maintenance</button>
            @endif
            @if($canRetireState && $authUser?->hasPermission('assets.retire'))
                <button class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#retireModal"><i class="bi bi-archive me-1"></i>Retire</button>
            @endif
            @if($authUser?->hasPermission('assets.edit'))
                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadDocModal"><i class="bi bi-upload me-1"></i>Upload</button>
            @endif
            @if($authUser?->hasPermission('assets.audit'))
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#auditModal"><i class="bi bi-clipboard-check me-1"></i>Audit</button>
            @endif
            @if($authUser?->hasPermission('assets.delete') && !in_array($asset->status, ['assigned','deployed','maintenance','in_repair']))
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAssetModal"><i class="bi bi-trash me-1"></i>Delete</button>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Left: Info Cards --}}
        <div class="col-lg-4">
            {{-- Asset Information --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Asset Information</h6>
                    @if($asset->image)
                        <div class="text-center mb-3">
                            <img src="{{ Storage::disk('public')->url($asset->image) }}" alt="{{ $asset->name }}" class="img-fluid rounded" style="max-height:150px;">
                        </div>
                    @endif
                    <div class="row g-2">
                        <div class="col-6"><small class="text-muted d-block">Category</small><span class="small">{{ $asset->category?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Brand</small><span class="small">{{ $asset->brand?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Model</small><span class="small">{{ $asset->assetModel?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Serial</small><span class="small font-monospace">{{ $asset->serial_number ?? '-' }}</span></div>
                        @if($asset->service_tag)<div class="col-6"><small class="text-muted d-block">Service Tag</small><span class="small">{{ $asset->service_tag }}</span></div>@endif
                        @if($asset->asset_type)<div class="col-6"><small class="text-muted d-block">Type</small><span class="small">{{ $asset->asset_type }}</span></div>@endif
                        <div class="col-6"><small class="text-muted d-block">Ownership</small><span class="badge bg-{{ $asset->ownership_badge }}">{{ ucfirst($asset->ownership_type) }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Criticality</small><span class="badge bg-{{ $asset->criticality_badge }}">{{ ucfirst($asset->criticality_level) }}</span></div>
                    </div>
                    @if($asset->description)
                        <div class="mt-2 pt-2 border-top"><small class="text-muted d-block">Description</small><p class="small mb-0">{{ $asset->description }}</p></div>
                    @endif
                </div>
            </div>

            {{-- Assignment --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-person-check me-2 text-primary"></i>Assignment</h6>
                    @if($asset->assigned_employee)
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div class="user-avatar" style="width:40px;height:40px;font-size:15px;">{{ strtoupper(substr($asset->assigned_employee->name, 0, 1)) }}</div>
                            <div>
                                <div class="fw-medium small">{{ $asset->assigned_employee->name }}</div>
                                @if($asset->assigned_at)<small class="text-muted">Since {{ $asset->assigned_at->format('M d, Y') }}</small>@endif
                            </div>
                        </div>
                    @elseif($activeAssignment && $activeAssignment->assignment_type === 'location' && $asset->location)
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div style="width:40px;height:40px;background:linear-gradient(135deg,#4361ee,#4895ef);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-geo-alt-fill text-white" style="font-size:17px;"></i>
                            </div>
                            <div>
                                <div class="fw-medium small">Assigned to Location</div>
                                <small class="text-muted">See Location below for details</small>
                            </div>
                        </div>
                    @elseif($activeAssignment && $activeAssignment->assignment_type === 'department' && $asset->department)
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div style="width:40px;height:40px;background:linear-gradient(135deg,#2ec4b6,#20a39e);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-building-fill text-white" style="font-size:17px;"></i>
                            </div>
                            <div>
                                <div class="fw-medium small">{{ $asset->department->name }}</div>
                                <small class="text-muted">Assigned to Department</small>
                            </div>
                        </div>
                    @elseif($asset->status === 'deployed')
                        <div class="d-flex align-items-center gap-3 mb-2">
                            <div style="width:40px;height:40px;background:linear-gradient(135deg,#f59e0b,#d97706);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                                <i class="bi bi-exclamation-triangle-fill text-white" style="font-size:17px;"></i>
                            </div>
                            <div>
                                <div class="fw-medium small text-warning">Deployed / Unassigned</div>
                                <small class="text-muted">Status is deployed but no target is linked</small>
                            </div>
                        </div>
                    @else
                        <p class="text-muted small mb-2"><i class="bi bi-dash-circle me-1"></i>Not assigned</p>
                    @endif
                    <div class="row g-2 mt-1">
                        <div class="col-6"><small class="text-muted d-block">Location</small><span class="small">{{ $asset->location?->full_location ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Department</small><span class="small">{{ $asset->department?->name ?? '-' }}</span></div>
                    </div>
                </div>
            </div>

            {{-- QR Code --}}
            <div class="card mb-3">
                <div class="card-body text-center">
                    <div class="img-fluid mb-2" style="max-width:180px;display:inline-block;">{!! QrCode::size(180)->generate(route('assets.show', $asset)) !!}</div>
                    <p class="text-muted small mb-0">Scan to view asset</p>
                </div>
            </div>
        </div>

        {{-- Right: Finance + Tech + Security --}}
        <div class="col-lg-8">
            <div class="row g-3 mb-3">
                {{-- Financial summary cards --}}
                <div class="col-6 col-md-3">
                    <div class="card text-center border-primary"><div class="card-body p-2">
                        <div class="fw-bold fs-5 text-primary">${{ number_format($asset->purchase_cost ?? 0, 2) }}</div>
                        <small class="text-muted">Purchase Cost</small>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-success"><div class="card-body p-2">
                        <div class="fw-bold fs-5 text-success">${{ number_format($asset->book_value, 2) }}</div>
                        <small class="text-muted">Book Value</small>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-{{ $asset->warranty_status_color }}"><div class="card-body p-2">
                        <div class="fw-bold fs-6 text-{{ $asset->warranty_status_color }}">{{ $asset->warranty_status_label }}</div>
                        <small class="text-muted">Warranty</small>
                    </div></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-secondary"><div class="card-body p-2">
                        <div class="fw-bold fs-5 text-secondary">{{ $asset->age_in_months !== null ? $asset->age_in_months . 'm' : '-' }}</div>
                        <small class="text-muted">Age</small>
                    </div></div>
                </div>
            </div>

            {{-- Purchase & Warranty --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-cart me-2 text-primary"></i>Purchase & Warranty</h6>
                    <div class="row g-2">
                        <div class="col-4"><small class="text-muted d-block">Supplier</small><span class="small">{{ $asset->supplier?->name ?? '-' }}</span></div>
                        <div class="col-4"><small class="text-muted d-block">Purchase Date</small><span class="small">{{ $asset->purchase_date?->format('M d, Y') ?? '-' }}</span></div>
                        <div class="col-4"><small class="text-muted d-block">Delivery Date</small><span class="small">{{ $asset->delivery_date?->format('M d, Y') ?? '-' }}</span></div>
                        @if($asset->invoice_number)<div class="col-4"><small class="text-muted d-block">Invoice</small><span class="small">{{ $asset->invoice_number }}</span></div>@endif
                        @if($asset->po_number)<div class="col-4"><small class="text-muted d-block">PO</small><span class="small">{{ $asset->po_number }}</span></div>@endif
                        <div class="col-4"><small class="text-muted d-block">Warranty</small><span class="small">{{ $asset->warranty_start?->format('M d, Y') ?? '-' }} — {{ $asset->warranty_end?->format('M d, Y') ?? '-' }}</span></div>
                        @if($asset->warranty_type)<div class="col-4"><small class="text-muted d-block">Warranty Type</small><span class="small">{{ $asset->warranty_type }}</span></div>@endif
                    </div>
                </div>
            </div>

            {{-- Technical Specs (only if any set) --}}
            @if($asset->operating_system || $asset->processor || $asset->ram || $asset->hostname || $asset->ip_address)
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-cpu me-2 text-primary"></i>Technical Specs</h6>
                    <div class="row g-2">
                        @if($asset->operating_system)<div class="col-4"><small class="text-muted d-block">OS</small><span class="small">{{ $asset->operating_system }} {{ $asset->os_version }}</span></div>@endif
                        @if($asset->processor)<div class="col-4"><small class="text-muted d-block">Processor</small><span class="small">{{ $asset->processor }}</span></div>@endif
                        @if($asset->ram)<div class="col-4"><small class="text-muted d-block">RAM</small><span class="small">{{ $asset->ram }}</span></div>@endif
                        @if($asset->storage_capacity)<div class="col-4"><small class="text-muted d-block">Storage</small><span class="small">{{ $asset->storage_capacity }}</span></div>@endif
                        @if($asset->graphics)<div class="col-4"><small class="text-muted d-block">Graphics</small><span class="small">{{ $asset->graphics }}</span></div>@endif
                        @if($asset->hostname)<div class="col-4"><small class="text-muted d-block">Hostname</small><span class="small font-monospace">{{ $asset->hostname }}</span></div>@endif
                        @if($asset->ip_address)<div class="col-4"><small class="text-muted d-block">IP</small><span class="small font-monospace">{{ $asset->ip_address }}</span></div>@endif
                        @if($asset->mac_address)<div class="col-4"><small class="text-muted d-block">MAC</small><span class="small font-monospace">{{ $asset->mac_address }}</span></div>@endif
                        @if($asset->bios_version)<div class="col-4"><small class="text-muted d-block">BIOS</small><span class="small">{{ $asset->bios_version }}</span></div>@endif
                    </div>
                </div>
            </div>
            @endif

            {{-- Security --}}
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-shield-check me-2 text-primary"></i>Security & Compliance</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge bg-{{ $asset->encrypted ? 'success' : 'secondary' }}"><i class="bi bi-lock me-1"></i>{{ $asset->encrypted ? 'Encrypted' : 'Not Encrypted' }}</span>
                        <span class="badge bg-{{ $asset->antivirus_installed ? 'success' : 'secondary' }}"><i class="bi bi-shield me-1"></i>{{ $asset->antivirus_installed ? 'AV Installed' : 'No AV' }}</span>
                        <span class="badge bg-{{ $asset->domain_joined ? 'success' : 'secondary' }}"><i class="bi bi-diagram-3 me-1"></i>{{ $asset->domain_joined ? 'Domain Joined' : 'Not Joined' }}</span>
                        <span class="badge bg-{{ $asset->mdm_enrolled ? 'success' : 'secondary' }}"><i class="bi bi-phone me-1"></i>{{ $asset->mdm_enrolled ? 'MDM Enrolled' : 'No MDM' }}</span>
                        @if($asset->compliance_status)<span class="badge bg-info">{{ $asset->compliance_status }}</span>@endif
                    </div>
                </div>
            </div>

            @if(isset($customFields) && $customFields->count() && $customFieldValues->count())
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-input-cursor-text me-2 text-primary"></i>Additional info</h6>
                        <div class="row g-2">
                            @foreach($customFields as $cf)
                                @if(isset($customFieldValues[$cf->id]) && $customFieldValues[$cf->id] !== null && $customFieldValues[$cf->id] !== '')
                                    <div class="col-md-4">
                                        <small class="text-muted d-block">{{ $cf->name }}</small>
                                        @if($cf->field_type === 'checkbox')
                                            <span class="badge bg-{{ $customFieldValues[$cf->id] == '1' ? 'success' : 'secondary' }}">{{ $customFieldValues[$cf->id] == '1' ? 'Yes' : 'No' }}</span>
                                        @else
                                            <span class="small">{{ $customFieldValues[$cf->id] }}</span>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabbed History Section --}}
    <div class="card">
        <div class="card-header p-0 border-bottom">
            <ul class="nav nav-tabs border-0" id="assetTabs">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-assignments"><i class="bi bi-people me-1"></i>Assignments <span class="badge bg-primary ms-1">{{ $asset->assignments->count() }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-maintenance"><i class="bi bi-tools me-1"></i>Maintenance <span class="badge bg-warning text-dark ms-1">{{ $asset->maintenanceRecords->count() }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-transfers"><i class="bi bi-arrow-left-right me-1"></i>Transfers <span class="badge bg-info ms-1">{{ $asset->transfers->count() }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-audits"><i class="bi bi-clipboard-check me-1"></i>Audits <span class="badge bg-secondary ms-1">{{ $asset->audits->count() }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-accessories"><i class="bi bi-mouse2 me-1"></i>Accessories <span class="badge bg-dark ms-1">{{ $asset->accessories->count() }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-components"><i class="bi bi-motherboard me-1"></i>Components <span class="badge bg-info ms-1">{{ $activeComponentInstallations->sum('remaining_quantity') }}</span></a></li>
                <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-documents"><i class="bi bi-file-earmark me-1"></i>Documents <span class="badge bg-secondary ms-1">{{ $asset->documents->count() }}</span></a></li>
            </ul>
        </div>
        <div class="tab-content">

            {{-- Assignments --}}
            <div class="tab-pane fade show active" id="tab-assignments">
                <div class="p-3 pb-0 d-flex justify-content-end">
                    <a href="{{ route('assets.assignment-history', $asset) }}" class="btn btn-outline-secondary btn-sm">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Assigned To</th><th>Assigned By</th><th>Assigned</th><th>Returned</th><th>Notes</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($asset->assignments as $a)
                                <tr>
                                    <td>
                                        <span class="small text-dark">{!! $a->assigned_to_label !!}</span>
                                    </td>
                                    <td><small>{{ $a->assignedByUser->name ?? '-' }}</small></td>
                                    <td>{{ $a->assigned_date->format('M d, Y') }}</td>
                                    <td>{{ $a->returned_date?->format('M d, Y') ?? '-' }}</td>
                                    <td>
                                        @if($a->notes)<span title="{{ $a->notes }}">{{ Str::limit($a->notes, 30) }}</span>@else - @endif
                                        @if($a->return_notes)<br><small class="text-success"><i class="bi bi-reply me-1"></i>{{ Str::limit($a->return_notes, 30) }}</small>@endif
                                    </td>
                                    <td><span class="badge bg-{{ $a->status_badge }}">{{ ucfirst($a->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No assignments</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Maintenance --}}
            <div class="tab-pane fade" id="tab-maintenance">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Type</th><th>Description</th><th>Provider</th><th>Cost</th><th>Start</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($asset->maintenanceRecords as $m)
                                <tr>
                                    <td>{{ ucfirst($m->type) }}</td>
                                    <td><small>{{ Str::limit($m->description, 40) }}</small></td>
                                    <td><small>{{ $m->service_provider ?? '-' }}</small></td>
                                    <td>${{ number_format($m->cost, 2) }}</td>
                                    <td>{{ $m->start_date->format('M d, Y') }}</td>
                                    <td><span class="badge bg-{{ $m->status_badge }}">{{ ucfirst($m->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No maintenance records</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Transfers --}}
            <div class="tab-pane fade" id="tab-transfers">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Date</th><th>From</th><th>To</th><th>Reason</th><th>By</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($asset->transfers as $tr)
                                <tr>
                                    <td class="text-nowrap">{{ $tr->transfer_date->format('M d, Y') }}</td>
                                    <td><small>{{ $tr->fromLocation?->full_location ?? '-' }}</small></td>
                                    <td><small>{{ $tr->toLocation?->full_location ?? '-' }}</small></td>
                                    <td><small>{{ Str::limit($tr->reason, 30) ?? '-' }}</small></td>
                                    <td><small>{{ $tr->transferredBy?->name ?? '-' }}</small></td>
                                    <td><span class="badge bg-{{ $tr->status_color }}">{{ ucfirst($tr->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No transfers</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Audits --}}
            <div class="tab-pane fade" id="tab-audits">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Date</th><th>Status</th><th>Condition Found</th><th>Location</th><th>Audited By</th><th>Notes</th></tr></thead>
                        <tbody>
                            @forelse($asset->audits as $au)
                                <tr>
                                    <td class="text-nowrap">{{ $au->audit_date->format('M d, Y') }}</td>
                                    <td><span class="badge bg-{{ $au->status_color }}">{{ ucfirst($au->audit_status) }}</span></td>
                                    <td>{{ $au->condition_found ? ucfirst($au->condition_found) : '-' }}</td>
                                    <td><small>{{ $au->location?->full_location ?? '-' }}</small></td>
                                    <td><small>{{ $au->auditedBy?->name ?? '-' }}</small></td>
                                    <td><small>{{ Str::limit($au->notes, 40) ?? '-' }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No audits</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Accessories --}}
            <div class="tab-pane fade" id="tab-accessories">
                <div class="p-3">
                    @if(auth()->user()?->hasPermission('assets.edit'))
                        <button class="btn btn-sm btn-outline-primary mb-3" data-bs-toggle="modal" data-bs-target="#linkAccessoryModal"><i class="bi bi-plus me-1"></i>Link Accessory</button>
                    @endif
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Accessory</th><th>Qty</th><th>Linked</th><th>Notes</th></tr></thead>
                        <tbody>
                            @forelse($asset->accessories as $acc)
                                <tr>
                                    <td><a href="{{ route('accessories.show', $acc) }}" class="text-decoration-none">{{ $acc->name }}</a></td>
                                    <td>{{ $acc->pivot->quantity }}</td>
                                    <td>{{ $acc->pivot->linked_at ? \Carbon\Carbon::parse($acc->pivot->linked_at)->format('M d, Y') : '-' }}</td>
                                    <td><small>{{ $acc->pivot->notes ?? '-' }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4 text-muted">No accessories linked</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Installed Components --}}
            <div class="tab-pane fade" id="tab-components">
                @if(auth()->user()->hasPermission('components.install') && isset($allComponents) && $allComponents->count())
                    <div class="p-3">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#installComponentModal"><i class="bi bi-plus me-1"></i>Install Component</button>
                    </div>
                @endif
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>Date</th><th>Action</th><th>Component</th><th>Unit</th><th>Qty</th><th>Replacement</th><th>By</th><th>Notes</th><th></th></tr></thead>
                        <tbody>
                            @forelse($activeComponentInstallations as $ci)
                                <tr>
                                    <td class="text-nowrap">{{ $ci->performed_at->format('M d, Y H:i') }}</td>
                                    <td><span class="badge bg-{{ $ci->action_badge }}">{{ ucfirst($ci->action) }}</span></td>
                                    <td>
                                        @if($ci->component)
                                            <a href="{{ route('components.show', $ci->component) }}" class="text-decoration-none">{{ $ci->component->name }}</a>
                                        @else - @endif
                                    </td>
                                    <td>
                                        @if($ci->componentUnit)
                                            <small class="font-monospace">{{ $ci->componentUnit->serial_number ?? '#' . $ci->componentUnit->id }}</small>
                                        @else - @endif
                                    </td>
                                    <td>{{ $ci->remaining_quantity ?? $ci->quantity }}</td>
                                    <td>
                                        @if($ci->replacedByComponent)
                                            <a href="{{ route('components.show', $ci->replacedByComponent) }}" class="text-decoration-none small">{{ $ci->replacedByComponent->name }}</a>
                                        @else - @endif
                                    </td>
                                    <td><small>{{ $ci->performedByUser?->name ?? '-' }}</small></td>
                                    <td><small>{{ Str::limit($ci->notes, 25) ?? '-' }}</small></td>
                                    <td>
                                        @if(auth()->user()->hasPermission('components.install') && $ci->component)
                                            <button type="button" class="btn btn-xs btn-outline-warning" style="font-size:11px;padding:2px 7px;" title="Remove" data-bs-toggle="modal" data-bs-target="#removeComponentModal{{ $ci->id }}"><i class="bi bi-arrow-up"></i></button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center py-4 text-muted">No components installed</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Documents --}}
            <div class="tab-pane fade" id="tab-documents">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light"><tr><th>File</th><th>Type</th><th>Description</th><th>Uploaded By</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                            @forelse($asset->documents as $doc)
                                <tr>
                                    <td><i class="bi bi-file-earmark me-1"></i>{{ $doc->file_name }}</td>
                                    <td><span class="badge bg-secondary">{{ ucfirst($doc->type) }}</span></td>
                                    <td><small>{{ $doc->description ?? '-' }}</small></td>
                                    <td><small>{{ $doc->uploadedByUser?->name ?? '-' }}</small></td>
                                    <td><small>{{ $doc->created_at->format('M d, Y') }}</small></td>
                                    <td><a href="{{ Storage::disk('public')->url($doc->file_path) }}" target="_blank" class="btn btn-xs btn-outline-primary" style="font-size:11px;padding:2px 7px;">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No documents</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    {{-- ═══ MODALS ═══ --}}

    {{-- Assign Modal --}}
    <div class="modal fade" id="assignModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Assign Asset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.assign', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Assignment Type <span class="text-danger">*</span></label>
                    <select name="assignment_type" id="assetAssignType" class="form-select" required>
                        <option value="employee">Employee Assignment</option>
                        <option value="location">Location Deployment</option>
                        <option value="department">Department Deployment</option>
                    </select></div>
                <div class="mb-3 asset-assign-target" data-type="employee"><label class="form-label">Employee <span class="text-danger">*</span></label>
                    <select name="employee_id" id="assetAssignEmployee" class="form-select searchable-select"><option value="">Select Employee</option>
                        @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach
                    </select></div>
                <div id="assetEmpInfo" class="alert alert-light border small py-2 mb-3" style="display:none;">
                    <div class="row g-1">
                        <div class="col-6"><i class="bi bi-building me-1 text-primary"></i><strong>Department:</strong> <span id="assetEmpDept">-</span></div>
                        <div class="col-6"><i class="bi bi-geo-alt me-1 text-info"></i><strong>Location:</strong> <span id="assetEmpLoc">-</span></div>
                    </div>
                </div>
                <div class="mb-3 asset-assign-target" data-type="location" style="display:none;"><label class="form-label">Location <span class="text-danger">*</span></label>
                    <select name="location_id" class="form-select searchable-select"><option value="">Select Location</option>
                        @foreach($locations as $loc)<option value="{{ $loc->id }}">{{ $loc->selection_label }}</option>@endforeach
                    </select></div>
                <div class="mb-3 asset-assign-target" data-type="location" style="display:none;">
                    <label class="form-label">Department <span class="text-danger">*</span></label>
                    <select name="loc_department_id" id="assetAssignLocDept" class="form-select">
                        <option value="">Select Department</option>
                        @foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                    </select>
                    <div class="form-text">Required when deploying to a location.</div>
                </div>
                <div class="mb-3 asset-assign-target" data-type="department" style="display:none;"><label class="form-label">Department <span class="text-danger">*</span></label>
                    <select name="department_id" id="assetAssignDepartment" class="form-select searchable-select"><option value="">Select Department</option>
                        @foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                    </select></div>
                <div id="assetDeptInfo" class="alert alert-light border small py-2 mb-3" style="display:none;">
                    <div><i class="bi bi-geo-alt me-1 text-info"></i><strong>Location:</strong> <span id="assetDeptLoc">-</span></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Assigned Date <span class="text-danger">*</span></label>
                        <input type="date" name="assigned_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Expected Return Date</label>
                        <input type="date" name="expected_return_date" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Condition on Issue</label>
                        <select name="condition_on_issue" class="form-select">
                            <option value="">Select condition</option>
                            @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                                <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Purpose</label>
                        <input type="text" name="purpose" class="form-control" placeholder="e.g. Daily use, deployment"></div>
                    <div class="col-12"><label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Assign</button></div>
        </form>
    </div></div></div>

    {{-- Return Modal --}}
    <div class="modal fade" id="returnModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-box-arrow-in-left me-2"></i>Return Asset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.return', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Condition on Return</label>
                    <select name="return_condition" class="form-select">
                        <option value="">No change</option>
                        @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                            <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                        @endforeach
                    </select></div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Return to Department</label>
                        <select name="return_department_id" class="form-select department-location-sync">
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}" {{ $asset->department_id == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Return to Location</label>
                        <select name="return_location_id" class="form-select location-target">
                            <option value="">-- Select Location --</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ $asset->location_id == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label">Return Notes</label>
                    <textarea name="return_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-info">Return</button></div>
        </form>
    </div></div></div>

    {{-- Transfer Modal --}}
    <div class="modal fade" id="transferModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Transfer Asset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.transfer', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">To Location</label>
                        <select name="to_location_id" class="form-select searchable-select"><option value="">Same</option>
                            @foreach($locations as $loc)<option value="{{ $loc->id }}">{{ $loc->selection_label }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">To Department</label>
                        <select name="to_department_id" class="form-select searchable-select"><option value="">Same</option>
                            @foreach($departments as $dept)<option value="{{ $dept->id }}">{{ $dept->name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">To Employee</label>
                        <select name="to_employee_id" class="form-select searchable-select"><option value="">None</option>
                            @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->name }}</option>@endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Transfer Date <span class="text-danger">*</span></label>
                        <input type="date" name="transfer_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-12"><label class="form-label">Reason</label>
                        <input type="text" name="reason" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Transfer</button></div>
        </form>
    </div></div></div>

    {{-- Maintenance Modal --}}
    <div class="modal fade" id="maintenanceModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-tools me-2"></i>Start Maintenance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.maintenance', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" placeholder="Brief maintenance title"></div>
                    <div class="col-md-6"><label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            @foreach(['preventive','corrective','repair','inspection','upgrade','cleaning','replacement'] as $t)
                                <option value="{{ $t }}">{{ ucfirst($t) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4"><label class="form-label">Priority</label>
                        <select name="priority" class="form-select">
                            @foreach(['low','medium','high','critical'] as $p)
                                <option value="{{ $p }}" {{ $p === 'medium' ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-4"><label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-md-4"><label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="2" required></textarea></div>
                    <div class="col-12"><label class="form-label">Issue Reported</label>
                        <textarea name="issue_reported" class="form-control" rows="2"></textarea></div>
                    <div class="col-md-6"><label class="form-label">Service Provider</label>
                        <input type="text" name="service_provider" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Technician</label>
                        <input type="text" name="technician" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Estimated Cost</label>
                        <input type="number" name="cost" class="form-control" step="0.01" min="0"></div>
                    <div class="col-md-6"><label class="form-label">Claim Number</label>
                        <input type="text" name="claim_number" class="form-control"></div>
                    <div class="col-12"><div class="form-check">
                        <input class="form-check-input" type="checkbox" name="warranty_claim" value="1" id="assetWarrantyClaim">
                        <label class="form-check-label" for="assetWarrantyClaim">Warranty Claim</label>
                    </div></div>
                    <div class="col-12"><label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning">Start Maintenance</button></div>
        </form>
    </div></div></div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const assignType = document.getElementById('assetAssignType');
            const empInfo = document.getElementById('assetEmpInfo');
            const empDept = document.getElementById('assetEmpDept');
            const empLoc = document.getElementById('assetEmpLoc');
            const deptInfo = document.getElementById('assetDeptInfo');
            const deptLoc = document.getElementById('assetDeptLoc');
            const empSelect = document.getElementById('assetAssignEmployee');
            const deptSelect = document.getElementById('assetAssignDepartment');

            if (assignType) {
                const toggleAssignTargets = () => {
                    const type = assignType.value;
                    document.querySelectorAll('.asset-assign-target').forEach((el) => {
                        el.style.display = el.dataset.type === type ? '' : 'none';
                    });
                    if (empInfo) empInfo.style.display = 'none';
                    if (deptInfo) deptInfo.style.display = 'none';
                };
                assignType.addEventListener('change', toggleAssignTargets);
                toggleAssignTargets();
            }

            // Auto-fill employee department + location
            if (empSelect) {
                const fetchEmployee = () => {
                    const id = empSelect.value;
                    if (!id) { if (empInfo) empInfo.style.display = 'none'; return; }
                    fetch('{{ url('assignments/lookup/employee') }}/' + encodeURIComponent(id))
                        .then(r => r.json())
                        .then(data => {
                            if (empDept) empDept.textContent = data.department_name || '-';
                            if (empLoc) empLoc.textContent = data.location_full || data.location_name || '-';
                            if (empInfo) empInfo.style.display = '';
                        })
                        .catch(() => { if (empInfo) empInfo.style.display = 'none'; });
                };
                empSelect.addEventListener('change', fetchEmployee);
            }

            // Auto-fill department location
            if (deptSelect) {
                const fetchDepartment = () => {
                    const id = deptSelect.value;
                    if (!id) { if (deptInfo) deptInfo.style.display = 'none'; return; }
                    fetch('{{ url('assignments/lookup/department') }}/' + encodeURIComponent(id))
                        .then(r => r.json())
                        .then(data => {
                            if (deptLoc) deptLoc.textContent = data.location_full || data.location_name || '-';
                            if (deptInfo) deptInfo.style.display = '';
                        })
                        .catch(() => { if (deptInfo) deptInfo.style.display = 'none'; });
                };
                deptSelect.addEventListener('change', fetchDepartment);
            }

            document.querySelectorAll('.searchable-select').forEach((el) => {
                if (window.TomSelect && !el.tomselect) {
                    new TomSelect(el, {
                        create: false,
                        sortField: { field: 'text', direction: 'asc' },
                        allowEmptyOption: true,
                    });
                }
            });
        });
    </script>

    {{-- Retire Modal --}}
    <div class="modal fade" id="retireModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-archive me-2"></i>Retire Asset</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.retire', $asset) }}" method="POST">@csrf @method('PATCH')
            <div class="modal-body">
                <p class="text-muted">This will mark the asset as retired.</p>
                <div class="mb-3"><label class="form-label">Reason</label>
                    <textarea name="disposal_reason" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-dark">Retire</button></div>
        </form>
    </div></div></div>

    {{-- Upload Document Modal --}}
    <div class="modal fade" id="uploadDocModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-upload me-2"></i>Upload Document</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.upload-document', $asset) }}" method="POST" enctype="multipart/form-data">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">File <span class="text-danger">*</span></label>
                    <input type="file" name="document" class="form-control" required></div>
                <div class="mb-3"><label class="form-label">Type <span class="text-danger">*</span></label>
                    <select name="doc_type" class="form-select" required>
                        <option value="document">Document</option><option value="invoice">Invoice</option><option value="image">Image</option>
                    </select></div>
                <div class="mb-3"><label class="form-label">Description</label>
                    <input type="text" name="description" class="form-control"></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Upload</button></div>
        </form>
    </div></div></div>

    {{-- Record Audit Modal --}}
    <div class="modal fade" id="auditModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-clipboard-check me-2"></i>Record Audit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.record-audit', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Audit Date <span class="text-danger">*</span></label>
                        <input type="date" name="audit_date" class="form-control" value="{{ date('Y-m-d') }}" required></div>
                    <div class="col-md-6"><label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="audit_status" class="form-select" required>
                            @foreach(['verified','missing','damaged','relocated','pending'] as $s)
                                <option value="{{ $s }}">{{ ucfirst($s) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-md-6"><label class="form-label">Condition Found</label>
                        <select name="condition_found" class="form-select">
                            <option value="">No change</option>
                            @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                                <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                            @endforeach
                        </select></div>
                    <div class="col-12"><label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Record Audit</button></div>
        </form>
    </div></div></div>

    {{-- Link Accessory Modal --}}
    <div class="modal fade" id="linkAccessoryModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-mouse2 me-2"></i>Link Accessory</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('assets.link-accessory', $asset) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Accessory <span class="text-danger">*</span></label>
                    <select name="accessory_id" class="form-select" required><option value="">Select Accessory</option>
                        @foreach($allAccessories as $acc)<option value="{{ $acc->id }}">{{ $acc->name }}</option>@endforeach
                    </select></div>
                <div class="mb-3"><label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" value="1" min="1"></div>
                <div class="mb-3"><label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Link</button></div>
        </form>
    </div></div></div>

    {{-- Install Component Modal --}}
    @if(isset($allComponents) && $allComponents->count())
    <div class="modal fade" id="installComponentModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-motherboard me-2"></i>Install Component</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form id="installComponentForm" method="POST">@csrf
            <input type="hidden" name="asset_id" value="{{ $asset->id }}">
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Component <span class="text-danger">*</span></label>
                    <select name="component_id" id="installCompSelect" class="form-select" required>
                        <option value="">Select Component</option>
                        @foreach($allComponents as $comp)
                            <option value="{{ $comp->id }}" data-tracking="{{ $comp->tracking_type }}" data-available="{{ $comp->available_quantity }}">{{ $comp->name }}{{ $comp->sku ? ' (' . $comp->sku . ')' : '' }} — Avail: {{ $comp->available_quantity }}</option>
                        @endforeach
                    </select></div>
                <div class="mb-3" id="installCompUnitWrap" style="display:none;">
                    <label class="form-label">Select Unit <span class="text-danger">*</span></label>
                    <select name="component_unit_id" id="installCompUnitSelect" class="form-select">
                        <option value="">Select available unit...</option>
                    </select>
                </div>
                <div class="mb-3" id="installCompQtyWrap"><label class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" min="1" value="1" id="installCompQty"></div>
                <div class="mb-3"><label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Install</button></div>
        </form>
    </div></div></div>
    @php
        $componentUnitsMap = $allComponents->mapWithKeys(function ($c) {
            return [
                $c->id => $c->availableUnits->map(function ($u) {
                    return [
                        'id' => $u->id,
                        'label' => $u->serial_number ?: ($u->asset_tag ?: 'Unit #'.$u->id),
                    ];
                })->values(),
            ];
        });
    @endphp
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sel = document.getElementById('installCompSelect');
            const form = document.getElementById('installComponentForm');
            const qtyWrap = document.getElementById('installCompQtyWrap');
            const qtyInput = document.getElementById('installCompQty');
            const unitWrap = document.getElementById('installCompUnitWrap');
            const unitSelect = document.getElementById('installCompUnitSelect');
            const installUrlBase = @json(url('components'));
            const unitsByComponent = @json($componentUnitsMap);

            if (sel && form) {
                sel.addEventListener('change', function() {
                    const opt = sel.options[sel.selectedIndex];
                    const compId = sel.value;
                    if (compId) {
                        form.action = installUrlBase + '/' + encodeURIComponent(compId) + '/install';
                        const isSerialized = opt.dataset.tracking === 'serialized';
                        const avail = parseInt(opt.dataset.available) || 1;
                        qtyInput.max = avail;
                        qtyWrap.style.display = isSerialized ? 'none' : '';
                        qtyInput.value = isSerialized ? 1 : Math.min(parseInt(qtyInput.value) || 1, avail);

                        if (unitWrap && unitSelect) {
                            unitSelect.innerHTML = '<option value="">Select available unit...</option>';
                            if (isSerialized) {
                                (unitsByComponent[compId] || []).forEach(function (u) {
                                    unitSelect.add(new Option(u.label, u.id));
                                });
                                unitWrap.style.display = '';
                                unitSelect.required = true;
                            } else {
                                unitWrap.style.display = 'none';
                                unitSelect.required = false;
                            }
                        }
                    }
                });
            }
        });
    </script>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.department-location-sync').forEach(function (departmentSelect) {
                departmentSelect.addEventListener('change', function () {
                    const modalBody = departmentSelect.closest('.modal-body') || departmentSelect.closest('form') || document;
                    const locationSelect = modalBody.querySelector('.location-target');
                    const selectedOption = departmentSelect.options[departmentSelect.selectedIndex];
                    const locationId = selectedOption ? selectedOption.getAttribute('data-location-id') : '';

                    if (locationSelect && locationId) {
                        locationSelect.value = locationId;
                        locationSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            });
        });
    </script>

    @if($asset->notes)
        <div class="card mt-3"><div class="card-body">
            <h6 class="fw-semibold mb-2"><i class="bi bi-sticky me-2 text-primary"></i>Notes</h6>
            <p class="mb-0 small">{{ $asset->notes }}</p>
        </div></div>
    @endif

    {{-- Component Remove Modals --}}
    @foreach($activeComponentInstallations as $ci)
        @if($ci->component)
            <div class="modal fade" id="removeComponentModal{{ $ci->id }}" tabindex="-1">
                <div class="modal-dialog"><div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-arrow-up me-2"></i>Remove Component</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('components.remove', $ci->component) }}" method="POST">
                        @csrf
                        <input type="hidden" name="asset_id" value="{{ $asset->id }}">
                        <input type="hidden" name="quantity" value="{{ $ci->remaining_quantity ?? $ci->quantity }}">
                        @if($ci->component_unit_id)
                            <input type="hidden" name="component_unit_id" value="{{ $ci->component_unit_id }}">
                        @endif
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                <strong>{{ $ci->component->name }}</strong> — {{ $ci->remaining_quantity ?? $ci->quantity }} unit(s)<br>
                                <small>Installed on {{ $ci->performed_at?->format('M d, Y') ?? '-' }}</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Condition</label>
                                <select name="condition" class="form-select">
                                    <option value="good">Good — return to stock</option>
                                    <option value="damaged">Damaged</option>
                                    <option value="lost">Lost</option>
                                </select>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Return to Department</label>
                                    <select name="return_department_id" class="form-select department-location-sync">
                                        <option value="">-- Select Department --</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Return to Location</label>
                                    <select name="return_location_id" class="form-select location-target">
                                        <option value="">-- Select Location --</option>
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" {{ ($ci->component->location_id ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning">Remove Component</button>
                        </div>
                    </form>
                </div></div>
            </div>
        @endif
    @endforeach

    {{-- Delete Confirmation Modal --}}
    @if(auth()->user()->hasPermission('assets.delete') && !in_array($asset->status, ['assigned','deployed','maintenance','in_repair']))
    <div class="modal fade" id="deleteAssetModal" tabindex="-1" aria-labelledby="deleteAssetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-danger">
                    <h5 class="modal-title text-danger" id="deleteAssetModalLabel"><i class="bi bi-exclamation-triangle me-2"></i>Delete Asset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong>{{ $asset->name }} ({{ $asset->asset_code }})</strong>?</p>
                    <div class="alert alert-warning small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        This asset will be soft-deleted. All related history (assignments, maintenance, transfers, audits) will be preserved. The asset will no longer appear in active lists or counts.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <form method="POST" action="{{ route('assets.destroy', $asset) }}" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete Asset</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

@endsection
