@extends('layouts.app')
@section('title', 'License Details')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $software_license->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('software-licenses.index') }}">Licenses</a></li>
                    <li class="breadcrumb-item active">{{ $software_license->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()?->hasPermission('licenses.edit'))
                <a href="{{ route('software-licenses.edit', $software_license) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            @if(auth()->user()?->hasPermission('licenses.delete'))
                <form method="POST" action="{{ route('software-licenses.destroy', $software_license) }}" class="d-inline" onsubmit="return confirm('Delete this license?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Summary Cards Row --}}
    <div class="row g-3 mb-3">
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <span class="badge bg-{{ $software_license->status_badge }} fs-6">{{ ucfirst(str_replace('_',' ',$software_license->status)) }}</span>
                <small class="d-block text-muted mt-1">Overall Status</small>
            </div></div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <span class="badge bg-{{ $software_license->compliance_badge }} fs-6">{{ ucfirst(str_replace('_',' ',$software_license->compliance_status)) }}</span>
                <small class="d-block text-muted mt-1">Compliance</small>
            </div></div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <div class="fw-bold text-primary fs-5">{{ $software_license->total_seats }}</div>
                <small class="text-muted">Total Seats</small>
            </div></div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <div class="fw-bold text-info fs-5">{{ $software_license->used_seats }}</div>
                <small class="text-muted">Used</small>
            </div></div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <div class="fw-bold text-success fs-5">{{ $software_license->usable_available_seats }}</div>
                <small class="text-muted">Usable Available</small>
            </div></div>
        </div>
        <div class="col-lg-2 col-md-4 col-6">
            <div class="card text-center h-100"><div class="card-body py-2">
                <div class="fw-bold fs-5">{{ $software_license->utilization_percent }}%</div>
                <small class="text-muted">Utilization</small>
            </div></div>
        </div>
    </div>

    {{-- Warnings --}}
    @if($software_license->has_mismatched_key_expiry)
        <div class="alert alert-warning py-2 small mb-3"><i class="bi bi-exclamation-triangle me-1"></i><strong>Warning:</strong> One or more keys expire earlier than the contract expiry.</div>
    @endif
    @if($software_license->partially_expired)
        <div class="alert alert-danger py-2 small mb-3"><i class="bi bi-exclamation-circle me-1"></i>This license is partially expired. Some keys are no longer usable.</div>
    @endif
    @if($software_license->expired_seats > 0)
        <div class="alert alert-secondary py-2 small mb-3"><i class="bi bi-info-circle me-1"></i>{{ $software_license->expired_seats }} seat(s) on expired keys are not counted as usable available.</div>
    @endif

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-details"><i class="bi bi-info-circle me-1"></i>Details</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-keys"><i class="bi bi-key me-1"></i>Keys ({{ $software_license->keys->count() }})</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-assignments"><i class="bi bi-people me-1"></i>Assignments ({{ $software_license->activeAssignments->count() }})</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-renewals"><i class="bi bi-arrow-repeat me-1"></i>Renewals ({{ $software_license->renewals->count() }})</a></li>
        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-audits"><i class="bi bi-clipboard-check me-1"></i>Audits ({{ $software_license->audits->count() }})</a></li>
    </ul>

    <div class="tab-content">
        {{-- ══ DETAILS TAB ══ --}}
        <div class="tab-pane fade show active" id="tab-details">
            <div class="row g-3">
                <div class="col-lg-6">
                    <div class="card mb-3">
                        <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>License Info</div>
                        <div class="card-body p-0">
                            <table class="table mb-0" style="font-size:13px;">
                                <tbody>
                                    <tr><td class="text-muted" style="width:40%;">Name</td><td class="fw-medium">{{ $software_license->name }}</td></tr>
                                    <tr><td class="text-muted">Publisher</td><td>{{ $software_license->publisher ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Category</td><td>{{ $software_license->category?->name ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Version</td><td>{{ $software_license->version ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Edition</td><td>{{ $software_license->edition ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">License Type</td><td><span class="badge bg-light text-dark border">{{ $software_license->license_type_label }}</span></td></tr>
                                    <tr><td class="text-muted">Assignment Type</td><td>{{ $software_license->assignment_type_label }}</td></tr>
                                    <tr><td class="text-muted">Billing Cycle</td><td>{{ $software_license->billing_cycle ? ucfirst(str_replace('_',' ',$software_license->billing_cycle)) : '-' }}</td></tr>
                                    <tr><td class="text-muted">Platform</td><td>{{ $software_license->platform ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Deployment</td><td>{{ $software_license->deployment_method ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Auto Renew</td><td>{!! $software_license->auto_renew ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td></tr>
                                    <tr><td class="text-muted">Grace Period</td><td>{{ $software_license->grace_period_days }} days</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header fw-semibold"><i class="bi bi-calendar-event me-2 text-primary"></i>Dates & Expiry</div>
                        <div class="card-body p-0">
                            <table class="table mb-0" style="font-size:13px;">
                                <tbody>
                                    <tr><td class="text-muted" style="width:40%;">Purchase Date</td><td>{{ $software_license->purchase_date?->format('M d, Y') ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Activation Date</td><td>{{ $software_license->activation_date?->format('M d, Y') ?? '-' }}</td></tr>
                                    <tr>
                                        <td class="text-muted fw-semibold">Contract Expiry</td>
                                        <td>
                                            @if($software_license->expiry_date)
                                                <span class="badge bg-{{ $software_license->is_expired ? 'danger' : ($software_license->is_expiring_soon ? 'warning' : 'success') }}">
                                                    {{ $software_license->expiry_date->format('M d, Y') }}
                                                </span>
                                                @if($software_license->days_until_expiry !== null)
                                                    <small class="text-muted ms-1">({{ $software_license->days_until_expiry > 0 ? $software_license->days_until_expiry . ' days left' : abs($software_license->days_until_expiry) . ' days ago' }})</small>
                                                @endif
                                            @else
                                                <span class="text-muted">Perpetual</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="text-muted fw-semibold">Next Key Expiry</td>
                                        <td>
                                            @if($software_license->next_key_expiry_date)
                                                <span class="badge bg-{{ $software_license->days_until_next_key_expiry !== null && $software_license->days_until_next_key_expiry <= 30 ? 'warning' : 'info' }}">
                                                    {{ $software_license->next_key_expiry_date->format('M d, Y') }}
                                                </span>
                                                @if($software_license->days_until_next_key_expiry !== null)
                                                    <small class="text-muted ms-1">({{ $software_license->days_until_next_key_expiry > 0 ? $software_license->days_until_next_key_expiry . ' days' : 'expired' }})</small>
                                                @endif
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                    <tr><td class="text-muted fw-semibold">Renewal Due</td><td>{{ $software_license->renewal_due_date?->format('M d, Y') ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Contract Start</td><td>{{ $software_license->contract_start_date?->format('M d, Y') ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Contract End</td><td>{{ $software_license->contract_end_date?->format('M d, Y') ?? '-' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header fw-semibold"><i class="bi bi-key me-2 text-primary"></i>Key Summary</div>
                        <div class="card-body p-0">
                            <table class="table mb-0" style="font-size:13px;">
                                <tbody>
                                    <tr><td class="text-muted" style="width:40%;">Active Keys</td><td><span class="badge bg-success">{{ $software_license->active_keys_count }}</span></td></tr>
                                    <tr><td class="text-muted">Expiring Soon Keys</td><td><span class="badge bg-warning text-dark">{{ $software_license->expiring_soon_keys_count }}</span></td></tr>
                                    <tr><td class="text-muted">Expired Keys</td><td><span class="badge bg-danger">{{ $software_license->expired_keys_count }}</span></td></tr>
                                    <tr><td class="text-muted">Usable Available Seats</td><td class="fw-bold text-success">{{ $software_license->usable_available_seats }}</td></tr>
                                    <tr><td class="text-muted">Expired Seats</td><td class="text-danger">{{ $software_license->expired_seats }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="card mb-3">
                        <div class="card-header fw-semibold"><i class="bi bi-cash-stack me-2 text-primary"></i>Vendor & Financial</div>
                        <div class="card-body p-0">
                            <table class="table mb-0" style="font-size:13px;">
                                <tbody>
                                    <tr><td class="text-muted" style="width:40%;">Supplier</td><td>{{ $software_license->supplier?->name ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Reseller</td><td>{{ $software_license->reseller ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Cost</td><td>{{ $software_license->currency ?? 'USD' }} {{ number_format($software_license->cost ?? 0, 2) }}</td></tr>
                                    <tr><td class="text-muted">Renewal Cost</td><td>{{ $software_license->renewal_cost ? ($software_license->currency ?? 'USD') . ' ' . number_format($software_license->renewal_cost, 2) : '-' }}</td></tr>
                                    <tr><td class="text-muted">PO #</td><td>{{ $software_license->purchase_order_number ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Invoice #</td><td>{{ $software_license->invoice_number ?? '-' }}</td></tr>
                                    <tr><td class="text-muted">Contract #</td><td>{{ $software_license->contract_number ?? '-' }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($software_license->notes)
                    <div class="card mb-3">
                        <div class="card-header fw-semibold"><i class="bi bi-text-paragraph me-2 text-primary"></i>Notes</div>
                        <div class="card-body"><p class="mb-0" style="font-size:13px;">{{ $software_license->notes }}</p></div>
                    </div>
                    @endif

                    @if(isset($customFields) && $customFields->count() && $customFieldValues->count())
                        <div class="card mb-3">
                            <div class="card-header fw-semibold"><i class="bi bi-input-cursor-text me-2 text-primary"></i>Custom Fields</div>
                            <div class="card-body p-0">
                                <table class="table mb-0" style="font-size:13px;">
                                    <tbody>
                                    @foreach($customFields as $cf)
                                        @if(isset($customFieldValues[$cf->id]) && $customFieldValues[$cf->id] !== null && $customFieldValues[$cf->id] !== '')
                                            <tr>
                                                <td class="text-muted" style="width:40%;">{{ $cf->name }}</td>
                                                <td>
                                                    @if($cf->field_type === 'checkbox')
                                                        {!! $customFieldValues[$cf->id] == '1' ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}
                                                    @else
                                                        {{ $customFieldValues[$cf->id] }}
                                                    @endif
                                                </td>
                                            </tr>
                                        @endif
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ KEYS TAB ══ --}}
        <div class="tab-pane fade" id="tab-keys">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-key me-2 text-primary"></i>License Keys</span>
                    @if(auth()->user()?->hasPermission('licenses.keys'))
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addKeyModal"><i class="bi bi-plus-lg me-1"></i>Add Key</button>
                    @endif
                </div>
                <div class="card-body p-0">
                    <div class="px-3 py-2 border-bottom bg-light small text-muted d-flex justify-content-between">
                        <span>Total: <strong>{{ $software_license->total_seats }}</strong> seats / Used: <strong>{{ $software_license->used_seats }}</strong> / Usable Available: <strong>{{ $software_license->usable_available_seats }}</strong></span>
                        <span>Active: <span class="text-success fw-bold">{{ $software_license->active_keys_count }}</span> | Expiring: <span class="text-warning fw-bold">{{ $software_license->expiring_soon_keys_count }}</span> | Expired: <span class="text-danger fw-bold">{{ $software_license->expired_keys_count }}</span></span>
                    </div>
                    @if($software_license->keys->count())
                        <div class="table-responsive">
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Label</th><th>Key</th><th>Seats</th><th>Used</th><th>Available</th><th>Activation</th><th>Expiry</th><th>Renewal Due</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach($software_license->keys as $key)
                                    <tr class="{{ $key->status === 'expired' ? 'table-danger' : ($key->status === 'expiring_soon' ? 'table-warning' : '') }}">
                                        <td>
                                            {{ $key->key_label ?? 'Key #' . $key->id }}
                                            @if($key->is_primary) <span class="badge bg-primary" style="font-size:9px;">PRIMARY</span> @endif
                                            @if($key->is_overridden_expiry) <span class="badge bg-info text-white" style="font-size:9px;" title="Custom expiry overrides contract">OVERRIDE</span> @endif
                                        </td>
                                        <td>
                                            <code class="masked-key" id="key-{{ $key->id }}">{{ $key->masked_key }}</code>
                                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 toggle-key" data-id="{{ $key->id }}" data-full="{{ $key->license_key }}" data-masked="{{ $key->masked_key }}" title="Show/Hide"><i class="bi bi-eye"></i></button>
                                            <button type="button" class="btn btn-sm btn-link p-0 ms-1 copy-key" data-key="{{ $key->license_key }}" title="Copy"><i class="bi bi-clipboard"></i></button>
                                        </td>
                                        <td>{{ $key->seat_count }}</td>
                                        <td>{{ $key->used_count }}</td>
                                        <td>
                                            @if($key->status === 'expired')
                                                <span class="text-danger">{{ $key->available_seats }} <small>(unusable)</small></span>
                                            @else
                                                {{ $key->available_seats }}
                                            @endif
                                        </td>
                                        <td>{{ $key->activation_date?->format('M d, Y') ?? '-' }}</td>
                                        <td>
                                            @if($key->expiry_date)
                                                <span class="badge bg-{{ $key->status === 'expired' ? 'danger' : ($key->status === 'expiring_soon' ? 'warning' : 'success') }}">{{ $key->expiry_date->format('M d, Y') }}</span>
                                                @if($key->days_until_expiry !== null)
                                                    <br><small class="text-muted">{{ $key->days_until_expiry > 0 ? $key->days_until_expiry . 'd left' : abs($key->days_until_expiry) . 'd ago' }}</small>
                                                @endif
                                            @else
                                                <span class="text-muted">Perpetual</span>
                                            @endif
                                        </td>
                                        <td>{{ $key->renewal_due_date?->format('M d, Y') ?? '-' }}</td>
                                        <td><span class="badge bg-{{ $key->status_badge }}">{{ ucfirst(str_replace('_', ' ', $key->status)) }}</span></td>
                                        <td class="text-end text-nowrap">
                                            @if(auth()->user()?->hasPermission('licenses.keys'))
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editKeyModal-{{ $key->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                                            @endif
                                            @if(auth()->user()?->hasPermission('licenses.renew'))
                                                <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#renewKeyModal-{{ $key->id }}" title="Renew"><i class="bi bi-arrow-repeat"></i></button>
                                            @endif
                                            @if(auth()->user()?->hasPermission('licenses.keys'))
                                                <form method="POST" action="{{ route('software-licenses.keys.destroy', [$software_license, $key]) }}" class="d-inline" onsubmit="return confirm('Remove this key?')">
                                                    @csrf @method('DELETE')
                                                    <button class="btn btn-outline-danger btn-sm" title="Delete"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-key d-block fs-4 mb-1"></i>No license keys added yet.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ ASSIGNMENTS TAB ══ --}}
        <div class="tab-pane fade" id="tab-assignments">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-people me-2 text-primary"></i>Seat Assignments</span>
                    @if($software_license->usable_available_seats > 0)
                        @if(auth()->user()?->hasPermission('licenses.assign'))
                            <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignSeatModal"><i class="bi bi-plus-lg me-1"></i>Assign Seat</button>
                        @endif
                    @else
                        <span class="badge bg-danger">No usable seats available</span>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($software_license->activeAssignments->count())
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Target</th><th>Type</th><th>Seats</th><th>License Key</th><th>Key Status</th><th>Assigned By</th><th>Assigned At</th><th>Device</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                @foreach($software_license->activeAssignments as $assign)
                                    <tr>
                                        <td class="fw-medium">{{ $assign->target_name }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ ucfirst($assign->assignment_target_type) }}</span></td>
                                        <td>{{ $assign->seat_count }}</td>
                                        <td>{{ $assign->licenseKey?->key_label ?? ($assign->licenseKey ? 'Key #' . $assign->licenseKey->id : '-') }}</td>
                                        <td>
                                            @if($assign->licenseKey)
                                                <span class="badge bg-{{ $assign->licenseKey->status_badge }}">{{ ucfirst(str_replace('_', ' ', $assign->licenseKey->status)) }}</span>
                                            @else
                                                -
                                            @endif
                                        </td>
                                        <td>{{ $assign->assignedByUser?->name ?? '-' }}</td>
                                        <td>{{ $assign->assigned_at->format('M d, Y H:i') }}</td>
                                        <td><small>{{ $assign->device_name ?? '-' }}</small></td>
                                        <td><span class="badge bg-{{ $assign->status_badge }}">{{ ucfirst($assign->status) }}</span></td>
                                        <td>
                                            @if($assign->status === 'assigned' && auth()->user()?->hasPermission('licenses.revoke'))
                                                <form method="POST" action="{{ route('software-licenses.assignments.revoke', [$software_license, $assign]) }}" class="d-inline" onsubmit="return confirm('Revoke this assignment?')">
                                                    @csrf @method('PATCH')
                                                    <button class="btn btn-outline-warning btn-sm"><i class="bi bi-x-circle me-1"></i>Revoke</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-people d-block fs-4 mb-1"></i>No active assignments.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ RENEWALS TAB ══ --}}
        <div class="tab-pane fade" id="tab-renewals">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-arrow-repeat me-2 text-primary"></i>Renewal History</span>
                    @if(auth()->user()?->hasPermission('licenses.renew'))
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#renewModal"><i class="bi bi-plus-lg me-1"></i>Record Renewal</button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($software_license->renewals->count())
                        <div class="table-responsive">
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Type</th><th>Renewal Date</th><th>Previous Expiry</th><th>New Expiry</th><th>Key</th><th>Strategy</th><th>Cost</th><th>Invoice #</th><th>Processed By</th><th>Notes</th></tr></thead>
                            <tbody>
                                @foreach($software_license->renewals as $renewal)
                                    <tr>
                                        <td><span class="badge bg-{{ $renewal->renewal_type_badge }}">{{ $renewal->renewal_type_label }}</span></td>
                                        <td>{{ $renewal->renewal_date->format('M d, Y') }}</td>
                                        <td>{{ $renewal->previous_expiry_date?->format('M d, Y') ?? '-' }}</td>
                                        <td>{{ $renewal->new_expiry_date?->format('M d, Y') ?? '-' }}</td>
                                        <td>{{ $renewal->licenseKey?->key_label ?? '-' }}</td>
                                        <td>{{ $renewal->key_update_strategy ? ucfirst(str_replace('_', ' ', $renewal->key_update_strategy)) : '-' }}</td>
                                        <td>{{ $renewal->renewal_cost ? number_format($renewal->renewal_cost, 2) : '-' }}</td>
                                        <td>{{ $renewal->invoice_number ?? '-' }}</td>
                                        <td>{{ $renewal->processedBy?->name ?? '-' }}</td>
                                        <td><small>{{ Str::limit($renewal->notes, 40) ?? '-' }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-arrow-repeat d-block fs-4 mb-1"></i>No renewals recorded.</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ══ AUDITS TAB ══ --}}
        <div class="tab-pane fade" id="tab-audits">
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span class="fw-semibold"><i class="bi bi-clipboard-check me-2 text-primary"></i>Compliance Audits</span>
                    @if(auth()->user()?->hasPermission('licenses.audit'))
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#auditModal"><i class="bi bi-plus-lg me-1"></i>Record Audit</button>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if($software_license->audits->count())
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Audit Date</th><th>Detected Usage</th><th>Licensed Seats</th><th>Compliance</th><th>Audited By</th><th>Notes</th></tr></thead>
                            <tbody>
                                @foreach($software_license->audits as $audit)
                                    <tr>
                                        <td>{{ $audit->audit_date->format('M d, Y') }}</td>
                                        <td>{{ $audit->detected_usage }}</td>
                                        <td>{{ $audit->licensed_seats }}</td>
                                        <td>
                                            @php $cb = match($audit->compliance_status) { 'compliant'=>'success','underutilized'=>'info','fully_utilized'=>'warning','overutilized'=>'danger', default=>'secondary' }; @endphp
                                            <span class="badge bg-{{ $cb }}">{{ ucfirst(str_replace('_',' ',$audit->compliance_status)) }}</span>
                                        </td>
                                        <td>{{ $audit->auditedBy?->name ?? '-' }}</td>
                                        <td><small>{{ Str::limit($audit->notes, 40) ?? '-' }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-clipboard-check d-block fs-4 mb-1"></i>No compliance audits recorded.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ══════════ MODALS ══════════ --}}

    {{-- Add Key Modal --}}
    <div class="modal fade" id="addKeyModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-key me-2"></i>Add License Key</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.keys.store', $software_license) }}">
            @csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Label</label><input type="text" name="key_label" class="form-control" placeholder="e.g. Volume Key 1"></div>
                <div class="mb-3"><label class="form-label">License Key <span class="text-danger">*</span></label><textarea name="license_key" class="form-control" rows="2" required></textarea></div>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Seats</label><input type="number" name="seat_count" class="form-control" value="1" min="1"></div>
                    <div class="col-6"><label class="form-label">Expiry Date</label><input type="date" name="expiry_date" class="form-control"></div>
                </div>
                <div class="mt-3"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_primary" value="1" id="keyPrimary"><label class="form-check-label" for="keyPrimary">Primary Key</label></div></div>
                <div class="mt-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Key</button></div>
        </form>
    </div></div></div>

    {{-- Assign Seat Modal --}}
    <div class="modal fade" id="assignSeatModal" tabindex="-1"><div class="modal-dialog modal-lg"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Assign Seat</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.assignments.store', $software_license) }}">
            @csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Assign To <span class="text-danger">*</span></label>
                        <select name="assignment_target_type" class="form-select" id="assignTargetType" required>
                            <option value="employee">Employee</option>
                            <option value="user">User</option>
                            <option value="asset">Asset</option>
                            <option value="department">Department</option>
                            <option value="location">Location</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Target <span class="text-danger">*</span></label>
                        <input type="hidden" name="assignment_target_id" id="assignTargetId" required>
                        <div class="position-relative">
                            <input type="text" class="form-control" id="assignTargetSearch" placeholder="Type to search target..." autocomplete="off" required>
                            <div id="assignTargetResults" class="list-group position-absolute w-100 shadow-sm d-none" style="z-index: 1056; max-height: 220px; overflow-y: auto;"></div>
                        </div>
                        <div class="form-text">Start typing to search and select a target.</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Seats <span class="text-danger">*</span></label>
                        <input type="number" name="seat_count" class="form-control" value="1" min="1" max="{{ max(1, $software_license->usable_available_seats) }}">
                    </div>
                    @if($software_license->keys->count())
                    <div class="col-md-6">
                        <label class="form-label">License Key</label>
                        <select name="software_license_key_id" class="form-select">
                            <option value="">None</option>
                            @foreach($software_license->activeKeys as $k)
                                <option value="{{ $k->id }}">{{ $k->key_label ?? 'Key #'.$k->id }} ({{ $k->available_seats }} available)</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="col-md-3"><label class="form-label">Device Name</label><input type="text" name="device_name" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Hostname</label><input type="text" name="hostname" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Installation Path</label><input type="text" name="installation_path" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Version Installed</label><input type="text" name="version_installed" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Assign</button></div>
        </form>
    </div></div></div>

    {{-- Renewal Modal --}}
    <div class="modal fade" id="renewModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Record Renewal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.renewals.store', $software_license) }}">
            @csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Renewal Date <span class="text-danger">*</span></label><input type="date" name="renewal_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
                    <div class="col-6"><label class="form-label">New Expiry Date <span class="text-danger">*</span></label><input type="date" name="new_expiry_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">New Renewal Due Date</label><input type="date" name="new_renewal_due_date" class="form-control"></div>
                    <div class="col-6">
                        <label class="form-label">Key Update Strategy</label>
                        <select name="key_update_strategy" class="form-select">
                            <option value="no_keys">Don't update keys</option>
                            <option value="all_keys">Update all keys</option>
                            <option value="matching_keys">Only keys matching old expiry</option>
                        </select>
                        <div class="form-text">Choose how key expiry dates should be updated.</div>
                    </div>
                    <div class="col-6"><label class="form-label">Renewal Cost</label><input type="number" name="renewal_cost" class="form-control" step="0.01" min="0"></div>
                    <div class="col-6"><label class="form-label">Invoice #</label><input type="text" name="invoice_number" class="form-control"></div>
                    <div class="col-6"><label class="form-label">PO #</label><input type="text" name="purchase_order_number" class="form-control"></div>
                    <div class="col-6">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">Same</option>
                            @foreach(\App\Models\Supplier::where('is_active', true)->get() as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Record Renewal</button></div>
        </form>
    </div></div></div>

    {{-- Audit Modal --}}
    <div class="modal fade" id="auditModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-clipboard-check me-2"></i>Record Compliance Audit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.audits.store', $software_license) }}">
            @csrf
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Audit Date <span class="text-danger">*</span></label><input type="date" name="audit_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
                    <div class="col-6"><label class="form-label">Detected Usage <span class="text-danger">*</span></label><input type="number" name="detected_usage" class="form-control" min="0" required></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
                <div class="alert alert-info py-2 small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i>Licensed seats: <strong>{{ $software_license->total_seats }}</strong>. Compliance status will be calculated automatically.</div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-clipboard-check me-1"></i>Record Audit</button></div>
        </form>
    </div></div></div>

    {{-- Per-Key Edit & Renew Modals --}}
    @foreach($software_license->keys as $key)
    <div class="modal fade" id="editKeyModal-{{ $key->id }}" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-pencil me-2"></i>Edit Key: {{ $key->key_label ?? 'Key #'.$key->id }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.keys.update', [$software_license, $key]) }}">
            @csrf @method('PATCH')
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Label</label><input type="text" name="key_label" class="form-control" value="{{ $key->key_label }}"></div>
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Seats <span class="text-danger">*</span></label><input type="number" name="seat_count" class="form-control" value="{{ $key->seat_count }}" min="1" required></div>
                    <div class="col-6"><label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ $key->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="expiring_soon" {{ $key->status === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                            <option value="expired" {{ $key->status === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="suspended" {{ $key->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="inactive" {{ $key->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-6"><label class="form-label">Expiry Date</label><input type="date" name="expiry_date" class="form-control" value="{{ $key->expiry_date?->format('Y-m-d') }}"></div>
                    <div class="col-6"><label class="form-label">Activation Date</label><input type="date" name="activation_date" class="form-control" value="{{ $key->activation_date?->format('Y-m-d') }}"></div>
                    <div class="col-6"><label class="form-label">Grace Period (days)</label><input type="number" name="grace_period_days" class="form-control" value="{{ $key->grace_period_days }}" min="0"></div>
                    <div class="col-6 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="auto_renew" value="1" id="autoRenew-{{ $key->id }}" {{ $key->auto_renew ? 'checked' : '' }}><label class="form-check-label" for="autoRenew-{{ $key->id }}">Auto Renew</label></div></div>
                </div>
                <div class="mt-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2">{{ $key->notes }}</textarea></div>
                @if($key->used_count > 0)
                    <div class="alert alert-warning py-2 small mt-3 mb-0"><i class="bi bi-exclamation-triangle me-1"></i>This key has {{ $key->used_count }} active assignment(s). Seats cannot be reduced below this.</div>
                @endif
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Changes</button></div>
        </form>
    </div></div></div>

    <div class="modal fade" id="renewKeyModal-{{ $key->id }}" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-arrow-repeat me-2"></i>Renew Key: {{ $key->key_label ?? 'Key #'.$key->id }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('software-licenses.keys.renew', [$software_license, $key]) }}">
            @csrf
            <div class="modal-body">
                @if($key->expiry_date)
                    <div class="alert alert-info py-2 small mb-3"><i class="bi bi-info-circle me-1"></i>Current expiry: <strong>{{ $key->expiry_date->format('M d, Y') }}</strong>
                        @if($key->days_until_expiry !== null) ({{ $key->days_until_expiry > 0 ? $key->days_until_expiry . ' days left' : abs($key->days_until_expiry) . ' days ago' }}) @endif
                    </div>
                @endif
                <div class="row g-3">
                    <div class="col-6"><label class="form-label">Renewal Date <span class="text-danger">*</span></label><input type="date" name="renewal_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required></div>
                    <div class="col-6"><label class="form-label">New Expiry Date <span class="text-danger">*</span></label><input type="date" name="new_expiry_date" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">New Renewal Due</label><input type="date" name="new_renewal_due_date" class="form-control"></div>
                    <div class="col-6"><label class="form-label">Renewal Cost</label><input type="number" name="renewal_cost" class="form-control" step="0.01" min="0"></div>
                    <div class="col-6"><label class="form-label">Invoice #</label><input type="text" name="invoice_number" class="form-control"></div>
                    <div class="col-6"><label class="form-label">PO #</label><input type="text" name="purchase_order_number" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Notes</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Renew Key</button></div>
        </form>
    </div></div></div>
    @endforeach

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Toggle key visibility
    document.querySelectorAll('.toggle-key').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const el = document.getElementById('key-' + id);
            const icon = this.querySelector('i');
            if (el.textContent === this.dataset.masked) {
                el.textContent = this.dataset.full;
                icon.className = 'bi bi-eye-slash';
            } else {
                el.textContent = this.dataset.masked;
                icon.className = 'bi bi-eye';
            }
        });
    });

    // Copy key
    document.querySelectorAll('.copy-key').forEach(btn => {
        btn.addEventListener('click', function() {
            navigator.clipboard.writeText(this.dataset.key);
            const icon = this.querySelector('i');
            icon.className = 'bi bi-check-lg text-success';
            setTimeout(() => icon.className = 'bi bi-clipboard', 1500);
        });
    });

    // Dynamic target options
    const targetData = {
        employee: @json($employees->map(fn($e) => ['id' => $e->id, 'name' => $e->name . ' (' . $e->employee_code . ')'])),
        user: @json($users->map(fn($u) => ['id' => $u->id, 'name' => $u->name . ' (' . $u->email . ')'])),
        asset: @json($assets->map(fn($a) => ['id' => $a->id, 'name' => $a->name . ' (' . $a->asset_code . ')'])),
        department: @json($departments->map(fn($d) => ['id' => $d->id, 'name' => $d->name])),
        location: @json($locations->map(fn($l) => ['id' => $l->id, 'name' => $l->name])),
    };

    const typeSelect = document.getElementById('assignTargetType');
    const targetInput = document.getElementById('assignTargetId');
    const targetSearch = document.getElementById('assignTargetSearch');
    const targetResults = document.getElementById('assignTargetResults');

    if (typeSelect && targetInput && targetSearch && targetResults) {
        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function clearTargetSelection() {
            targetInput.value = '';
        }

        function renderTargets(searchTerm = '') {
            const type = typeSelect.value;
            const term = searchTerm.trim().toLowerCase();
            const items = (targetData[type] || []).filter(item => item.name.toLowerCase().includes(term));

            if (!items.length) {
                targetResults.innerHTML = '<div class="list-group-item text-muted small">No matching targets found.</div>';
                targetResults.classList.remove('d-none');
                return;
            }

            targetResults.innerHTML = items.map(item =>
                '<button type="button" class="list-group-item list-group-item-action target-option" data-id="' + item.id + '" data-name="' + escapeHtml(item.name) + '">' + escapeHtml(item.name) + '</button>'
            ).join('');

            targetResults.classList.remove('d-none');

            targetResults.querySelectorAll('.target-option').forEach(option => {
                option.addEventListener('click', function () {
                    targetInput.value = this.dataset.id;
                    targetSearch.value = this.dataset.name;
                    targetResults.classList.add('d-none');
                });
            });
        }

        typeSelect.addEventListener('change', function () {
            clearTargetSelection();
            targetSearch.value = '';
            renderTargets('');
        });

        targetSearch.addEventListener('focus', function () {
            renderTargets(this.value);
        });

        targetSearch.addEventListener('input', function () {
            clearTargetSelection();
            renderTargets(this.value);
        });

        document.addEventListener('click', function (event) {
            if (!targetResults.contains(event.target) && event.target !== targetSearch) {
                targetResults.classList.add('d-none');
            }
        });

        targetSearch.closest('form')?.addEventListener('submit', function (event) {
            if (!targetIdInput.value) {
                event.preventDefault();
                targetSearch.focus();
                renderTargets(targetSearch.value);
            }
        });
    }
});
</script>
@endsection