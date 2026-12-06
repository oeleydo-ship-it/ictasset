@extends('layouts.app')
@section('title', 'Accessory Details')
@section('content')

    @php
        $sc = $accessory->stock_status_color;
    @endphp

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $accessory->name }}
                <span class="badge bg-{{ $sc }} ms-2" style="font-size:12px;">{{ $accessory->stock_status_label }}</span>
                @if($accessory->tracking_type === 'serialized')
                    <span class="badge bg-info ms-1" style="font-size:12px;">Serialized</span>
                @else
                    <span class="badge bg-secondary ms-1" style="font-size:12px;">Qty Only</span>
                @endif
                @if($accessory->issue_type === 'returnable')
                    <span class="badge bg-primary ms-1" style="font-size:12px;">Returnable</span>
                @else
                    <span class="badge bg-warning text-dark ms-1" style="font-size:12px;">Non-Returnable</span>
                @endif
                @php $stColor = match($accessory->status) { 'active'=>'success','inactive'=>'secondary','discontinued'=>'dark',default=>'secondary' }; @endphp
                <span class="badge bg-{{ $stColor }} ms-1" style="font-size:12px;">{{ ucfirst($accessory->status) }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.index') }}">Accessories</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()?->hasPermission('accessories.edit'))
                <a href="{{ route('accessories.edit', $accessory) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
                @if(!$accessory->is_serialized)
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#stockInModal">
                        <i class="bi bi-box-arrow-in-down me-1"></i>Add Stock
                    </button>
                @endif
            @endif
            @if($accessory->status === 'active' && $accessory->available_quantity > 0 && auth()->user()?->hasPermission('accessories.issue'))
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#issueModal">
                    <i class="bi bi-box-arrow-up me-1"></i>Issue
                </button>
            @endif
            @if($accessory->is_serialized && auth()->user()?->hasPermission('accessories.view'))
                <a href="{{ route('accessories.manage-units', $accessory) }}" class="btn btn-outline-info btn-sm">
                    <i class="bi bi-list-ul me-1"></i>Manage Units
                </a>
            @endif
            @if(auth()->user()?->hasPermission('accessories.edit'))
                <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal">
                    <i class="bi bi-sliders me-1"></i>Adjust
                </button>
            @endif
            <a href="{{ route('accessories.history', $accessory) }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-clock-history me-1"></i>History
            </a>
        </div>
    </div>

    {{-- Main body --}}
    <div class="row g-3 mb-4">

        {{-- Left: info + stock --}}
        <div class="col-lg-4">

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</h6>
                    <div class="row g-2">
                        <div class="col-6"><small class="text-muted d-block">Category</small><span>{{ $accessory->category?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Brand</small><span>{{ $accessory->brand?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Supplier</small><span>{{ $accessory->supplier?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Location</small><span>{{ $accessory->location?->full_location ?? '-' }}</span></div>
                        @if($accessory->sku)<div class="col-6"><small class="text-muted d-block">SKU</small><span class="font-monospace">{{ $accessory->sku }}</span></div>@endif
                        @if($accessory->barcode)<div class="col-6"><small class="text-muted d-block">Barcode</small><span>{{ $accessory->barcode }}</span></div>@endif
                        <div class="col-6"><small class="text-muted d-block">Unit Price</small><span>${{ number_format($accessory->unit_price, 2) }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Unit of Measure</small><span>{{ $accessory->unit_of_measure ?? 'piece' }}</span></div>
                    </div>
                    @if($accessory->description)
                        <div class="mt-2 pt-2 border-top">
                            <small class="text-muted d-block">Description</small>
                            <p class="mb-0 small">{{ $accessory->description }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-boxes me-2 text-primary"></i>Stock Overview</h6>
                    @php $pct = $accessory->total_quantity > 0 ? min(100, ($accessory->available_quantity / $accessory->total_quantity) * 100) : 0; @endphp
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Available</small>
                        <strong class="text-{{ $sc }}">{{ $accessory->available_quantity }}</strong>
                    </div>
                    <div class="progress mb-3" style="height:5px;">
                        <div class="progress-bar bg-{{ $sc }}" style="width:{{ $pct }}%"></div>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-3"><div class="bg-light rounded p-2"><div class="fw-bold small">{{ $accessory->total_quantity }}</div><div class="text-muted" style="font-size:11px;">Total</div></div></div>
                        <div class="col-3"><div class="bg-light rounded p-2"><div class="fw-bold small text-{{ $accessory->is_returnable ? 'primary' : 'warning' }}">{{ $accessory->issued_quantity }}</div><div class="text-muted" style="font-size:11px;">{{ $accessory->is_returnable ? 'Issued' : 'Consumed' }}</div></div></div>
                        <div class="col-3"><div class="bg-light rounded p-2"><div class="fw-bold small text-{{ $accessory->damaged_quantity > 0 ? 'warning' : '' }}">{{ $accessory->damaged_quantity }}</div><div class="text-muted" style="font-size:11px;">Damaged</div></div></div>
                        <div class="col-3"><div class="bg-light rounded p-2"><div class="fw-bold small text-{{ $accessory->lost_quantity > 0 ? 'danger' : '' }}">{{ $accessory->lost_quantity }}</div><div class="text-muted" style="font-size:11px;">Lost</div></div></div>
                    </div>
                    <div class="row g-2 text-center mt-1">
                        <div class="col-6"><div class="bg-light rounded p-2"><div class="fw-bold small">{{ $accessory->min_stock_level }}</div><div class="text-muted" style="font-size:11px;">Min Level</div></div></div>
                        <div class="col-6"><div class="bg-light rounded p-2"><div class="fw-bold small">{{ $accessory->reorder_point ?? '-' }}</div><div class="text-muted" style="font-size:11px;">Reorder Point</div></div></div>
                    </div>
                </div>
            </div>

            @if(isset($customFields) && $customFields->count())
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-semibold mb-2 border-bottom pb-2"><i class="bi bi-input-cursor-text me-2 text-primary"></i>Custom Fields</h6>
                        <div class="row g-2">
                            @foreach($customFields as $cf)
                                @if(isset($customFieldValues[$cf->id]) && $customFieldValues[$cf->id] !== null && $customFieldValues[$cf->id] !== '')
                                    <div class="col-6">
                                        <small class="text-muted d-block">{{ $cf->name }}</small>
                                        @if($cf->field_type === 'checkbox')
                                            <span class="badge bg-{{ $customFieldValues[$cf->id] == '1' ? 'success' : 'secondary' }}">{{ $customFieldValues[$cf->id] == '1' ? 'Yes' : 'No' }}</span>
                                        @else
                                            <span>{{ $customFieldValues[$cf->id] }}</span>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

        </div>

        {{-- Right: issue history + movement history --}}
        <div class="col-lg-8">

            {{-- Issue History --}}
            <div class="card mb-3">
                <div class="card-body p-0">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Issue History</h6>
                        <div class="d-flex align-items-center gap-2">
                            <a href="{{ route('accessories.issue-history', $accessory) }}" class="btn btn-outline-secondary btn-sm">View All</a>
                            <span class="badge bg-secondary">{{ $accessory->issues->count() }} records</span>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Issued To</th>
                                    <th>Qty</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Return By</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($accessory->issues->take(10) as $issue)
                                    @php
                                        $issuedTo = match($issue->issued_to_type) {
                                            'employee'   => \App\Models\Employee::find($issue->issued_to_id)?->name ?? 'Unknown',
                                            'department' => \App\Models\Department::find($issue->issued_to_id)?->name ?? 'Unknown',
                                            'location'   => \App\Models\Location::find($issue->issued_to_id)?->full_location ?? 'Unknown',
                                            default      => '-',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="text-nowrap">{{ $issue->issued_at->format('M d, Y') }}</td>
                                        <td>
                                            <small class="text-muted text-uppercase" style="font-size:10px;">{{ $issue->issued_to_type }}</small><br>
                                            {{ $issuedTo }}
                                            @if($issue->tracking_type === 'serialized' && $issue->accessoryUnit)
                                                <div><small class="text-muted">Serial:</small> <span class="font-monospace small">{{ $issue->accessoryUnit->serial_number ?? $issue->accessoryUnit->asset_tag ?? 'Unit #' . $issue->accessory_unit_id }}</span></div>
                                            @endif
                                        </td>
                                        <td>
                                            @if($issue->issue_type === 'returnable' && ($issue->returned_quantity ?? 0) > 0)
                                                <div><strong>{{ $issue->remaining_quantity }}</strong> remaining</div>
                                                <small class="text-muted">of {{ $issue->quantity }} issued · {{ $issue->returned_quantity }} returned</small>
                                            @else
                                                {{ $issue->quantity }}
                                            @endif
                                        </td>
                                        <td>
                                            @if($issue->issue_type === 'returnable')
                                                <span class="badge bg-primary">Returnable</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Consumed</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $issue->status_color }}">
                                                {{ ucwords(str_replace('_', ' ', $issue->status)) }}
                                            </span>
                                        </td>
                                        <td class="text-nowrap">
                                            {{ $issue->expected_return_date?->format('M d, Y') ?? '-' }}
                                        </td>
                                        <td>
                                            @if($accessory->is_returnable && $issue->has_remaining_to_return && auth()->user()?->hasPermission('accessories.return'))
                                                <button type="button" class="btn btn-xs btn-outline-success"
                                                    style="font-size:11px;padding:2px 6px;"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#returnModal{{ $issue->id }}">
                                                    Return
                                                </button>
                                            @endif
                                            @if($issue->status === 'consumed' && auth()->user()?->hasPermission('accessories.issue'))
                                                <form action="{{ route('accessories.void-issue', [$accessory, $issue]) }}" method="POST" class="d-inline" onsubmit="return confirm('Void this consumed issue and restore {{ $issue->quantity }} unit(s) to stock?')">
                                                    @csrf
                                                    <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:2px 6px;">
                                                        Void
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center py-3 text-muted">No issues recorded</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Recent Stock Movements --}}
            <div class="card">
                <div class="card-body p-0">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 fw-bold"><i class="bi bi-clock-history me-2 text-primary"></i>Recent Stock Movements</h6>
                        <a href="{{ route('accessories.history', $accessory) }}" class="btn btn-outline-secondary btn-sm">View All</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="bg-light">
                                <tr><th>Date</th><th>Type</th><th>Qty</th><th>Assigned To</th><th>By</th><th>Notes</th></tr>
                            </thead>
                            <tbody>
                                @forelse($accessory->stockMovements->take(10) as $mv)
                                    <tr>
                                        <td class="text-nowrap">{{ $mv->created_at->format('M d, Y') }}</td>
                                        <td><span class="badge bg-{{ $mv->movement_color }}">{{ ucwords(str_replace('_',' ',$mv->movement_type)) }}</span></td>
                                        <td>{{ $mv->quantity }}</td>
                                        <td>
                                            <small class="text-muted">{{ $mv->assigned_to_label ?? '-' }}</small>
                                        </td>
                                        <td>{{ $mv->performedBy?->name ?? '-' }}</td>
                                        <td><small class="text-muted">{{ Str::limit($mv->notes, 40) ?? '-' }}</small></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-3 text-muted">No movements recorded</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    @if(auth()->user()?->hasAnyPermission(['accessories.edit', 'accessories.issue', 'accessories.return']))

        {{-- Stock Adjustment Modal --}}
        <div class="modal fade" id="adjustModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-sliders me-2"></i>Stock Adjustment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('accessories.adjust', $accessory) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-secondary py-2 mb-3">
                                Current stock &mdash; Available: <strong>{{ $accessory->available_quantity }}</strong>
                                &nbsp;|&nbsp; Total: <strong>{{ $accessory->total_quantity }}</strong>
                                &nbsp;|&nbsp; Damaged: <strong>{{ $accessory->damaged_quantity }}</strong>
                                &nbsp;|&nbsp; Lost: <strong>{{ $accessory->lost_quantity }}</strong>
                            </div>
                            @if($accessory->is_serialized)
                                <div class="alert alert-info py-2 mb-3">
                                    <i class="bi bi-info-circle me-1"></i>This is a serialized accessory. To add stock, use <strong>Manage Units</strong>. Adjustments here allow removing/marking units only.
                                </div>
                            @endif

                            <div class="mb-3">
                                <label class="form-label">Adjustment Type <span class="text-danger">*</span></label>
                                <select name="adjustment_type" id="adjustType" class="form-select" required>
                                    <option value="">-- Select --</option>
                                    @if(!$accessory->is_serialized)
                                        <option value="correction_add">Correction: Add stock (e.g. miscount, found items)</option>
                                    @endif
                                    <option value="correction_remove">Correction: Remove stock (e.g. write-off, disposal)</option>
                                    <option value="damaged">Mark as Damaged (moves from Available to Damaged)</option>
                                    <option value="lost">Mark as Lost (moves from Available to Lost)</option>
                                </select>
                            </div>

                            @if($accessory->is_serialized)
                                <div class="mb-3">
                                    <label class="form-label">Select Unit (Serial Number) <span class="text-danger">*</span></label>
                                    <select name="accessory_unit_id" id="adjustUnitId" class="form-select" required>
                                        <option value="">-- Select available unit --</option>
                                        @foreach($accessory->availableUnits as $unit)
                                            <option value="{{ $unit->id }}">
                                                {{ $unit->serial_number ?? $unit->asset_tag ?? 'Unit #' . $unit->id }}
                                                ({{ ucfirst($unit->condition) }})
                                            </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Quantity is always 1 for serialized items.</div>
                                </div>
                                <input type="hidden" name="quantity" value="1">
                            @else
                                <div class="mb-3">
                                    <label class="form-label" id="adjustQtyLabel">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" id="adjustQty" class="form-control"
                                        min="1" max="{{ $accessory->available_quantity }}" value="1" required>
                                    <div class="form-text" id="adjustQtyHint"></div>
                                </div>
                            @endif
                            <div class="mb-3">
                                <label class="form-label">Reason / Notes <span class="text-danger">*</span></label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Describe the reason for this adjustment" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning">Apply Adjustment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Stock In Modal --}}
        <div class="modal fade" id="stockInModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Add Stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form action="{{ route('accessories.stock-in', $accessory) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control" min="1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="e.g. PO number, supplier"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success">Add Stock</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Issue Modal --}}
        <div class="modal fade" id="issueModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header"><h5 class="modal-title">Issue Accessory</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form action="{{ route('accessories.issue', $accessory) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                Available: <strong>{{ $accessory->available_quantity }}</strong>
                                &nbsp;|&nbsp; Issue Type: <strong>{{ $accessory->is_returnable ? 'Returnable' : 'Non-Returnable' }}</strong>
                                &nbsp;|&nbsp; Tracking: <strong>{{ $accessory->is_serialized ? 'Serialized' : 'Quantity' }}</strong>
                            </div>

                            @if($accessory->is_serialized)
                                <div class="mb-3">
                                    <label class="form-label">Select Unit (Serial Number) <span class="text-danger">*</span></label>
                                    <select name="accessory_unit_id" id="issueUnitId" class="form-select" required>
                                        <option value="">-- Select available unit --</option>
                                        @foreach($accessory->availableUnits as $unit)
                                            <option value="{{ $unit->id }}">
                                                {{ $unit->serial_number ?? $unit->asset_tag ?? 'Unit #' . $unit->id }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <div class="mb-3">
                                    <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" class="form-control" min="1" max="{{ $accessory->available_quantity }}" value="1" required>
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Issue To <span class="text-danger">*</span></label>
                                    <select name="issued_to_type" id="issuedToType" class="form-select" required>
                                        <option value="employee">Employee</option>
                                        <option value="department">Department</option>
                                        <option value="location">Location</option>
                                    </select>
                                </div>
                                <div class="col-md-8" id="issuedToIdWrap">
                                    <label class="form-label">Select <span class="text-danger">*</span></label>
                                    <select name="issued_to_id" id="issuedToId" class="form-select" required>
                                        <option value="">-- Select --</option>
                                        @foreach($employees as $e)
                                            <option value="{{ $e->id }}" data-type="employee">{{ $e->name }}</option>
                                        @endforeach
                                        @foreach($departments as $d)
                                            <option value="{{ $d->id }}" data-type="department" style="display:none">{{ $d->name }}</option>
                                        @endforeach
                                        @foreach($locations as $l)
                                            <option value="{{ $l->id }}" data-type="location" style="display:none">{{ $l->selection_label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label">Issue Date <span class="text-danger">*</span></label>
                                    <input type="date" name="issued_at" class="form-control" value="{{ date('Y-m-d') }}" required>
                                </div>
                                @if($accessory->is_returnable)
                                    <div class="col-md-6">
                                        <label class="form-label">Expected Return Date</label>
                                        <input type="date" name="expected_return_date" class="form-control">
                                    </div>
                                @endif
                            </div>

                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label">Condition on Issue</label>
                                    <select name="condition_on_issue" class="form-select">
                                        <option value="">-- Select --</option>
                                        <option value="new">New</option>
                                        <option value="good">Good</option>
                                        <option value="fair">Fair</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Remarks</label>
                                    <input type="text" name="remarks" class="form-control" placeholder="Optional">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Issue Accessory</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Return Accessory Issue Modal --}}
        @foreach($accessory->issues->filter(fn($issue) => $issue->has_remaining_to_return) as $issue)
            <div class="modal fade" id="returnModal{{ $issue->id }}" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header"><h5 class="modal-title">Return Accessory</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                        <form action="{{ route('accessories.return-issue', [$accessory, $issue]) }}" method="POST">
                            @csrf
                            <div class="modal-body">
                                <div class="alert alert-info py-2 mb-3">
                                    Originally issued: <strong>{{ $issue->quantity }}</strong> unit(s) on {{ $issue->issued_at->format('M d, Y') }}<br>
                                    <small>Already returned: <strong>{{ $issue->returned_quantity ?? 0 }}</strong> · Remaining: <strong>{{ $issue->remaining_quantity }}</strong></small>
                                </div>
                                @if(!$accessory->is_serialized)
                                    <div class="mb-3">
                                        <label class="form-label">Return Quantity</label>
                                        <input type="number" name="return_quantity" class="form-control"
                                            min="1" max="{{ $issue->remaining_quantity }}" value="{{ $issue->remaining_quantity }}">
                                    </div>
                                @endif
                                <div class="mb-3">
                                    <label class="form-label">Condition on Return</label>
                                    <select name="condition_on_return" class="form-select">
                                        <option value="">-- Select --</option>
                                        <option value="new">New</option>
                                        <option value="good">Good</option>
                                        <option value="fair">Fair</option>
                                        <option value="damaged">Damaged</option>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Return to Department</label>
                                        <select name="return_department_id" class="form-select accessory-department-location-sync">
                                            <option value="">-- Select Department --</option>
                                            @foreach($departments as $dept)
                                                <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}">{{ $dept->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Return to Location</label>
                                        <select name="return_location_id" class="form-select accessory-return-location-target">
                                            <option value="">-- Select Location --</option>
                                            @foreach($locations as $loc)
                                                <option value="{{ $loc->id }}" {{ $accessory->location_id == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Remarks</label>
                                    <textarea name="remarks" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-success">Confirm Return</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach

    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function () {

        // ── Stock Adjustment modal: dynamic qty max + hint ──────────────────
        const adjustType = document.getElementById('adjustType');
        const adjustQty  = document.getElementById('adjustQty');
        const adjustHint = document.getElementById('adjustQtyHint');
        const adjustUnitSelect = document.getElementById('adjustUnitId');
        const issueUnitSelect = document.getElementById('issueUnitId');
        const availableQty = {{ (int) $accessory->available_quantity }};

        if (adjustType && adjustQty) {
            adjustType.addEventListener('change', function () {
                const t = this.value;
                if (t === 'correction_add') {
                    adjustQty.removeAttribute('max');
                    adjustHint.textContent = 'Items to add to both Available and Total stock.';
                } else if (t === 'correction_remove') {
                    adjustQty.setAttribute('max', availableQty);
                    adjustHint.textContent = 'Items to remove from Available and Total stock. Max: ' + availableQty + '.';
                } else if (t === 'damaged') {
                    adjustQty.setAttribute('max', availableQty);
                    adjustHint.textContent = 'Items moved from Available to Damaged. Max: ' + availableQty + '.';
                } else if (t === 'lost') {
                    adjustQty.setAttribute('max', availableQty);
                    adjustHint.textContent = 'Items moved from Available to Lost. Max: ' + availableQty + '.';
                } else {
                    adjustQty.setAttribute('max', availableQty);
                    adjustHint.textContent = '';
                }
            });
        }

        if (window.TomSelect && adjustUnitSelect) {
            new TomSelect(adjustUnitSelect, {
                create: false,
                allowEmptyOption: true,
                maxOptions: 500,
                searchField: ['text'],
                sortField: { field: 'text', direction: 'asc' },
                placeholder: '-- Search serial number --',
            });
        }

        if (window.TomSelect && issueUnitSelect) {
            new TomSelect(issueUnitSelect, {
                create: false,
                allowEmptyOption: true,
                maxOptions: 500,
                searchField: ['text'],
                sortField: { field: 'text', direction: 'asc' },
                placeholder: '-- Search serial number --',
            });
        }

        // ── Issue-to type switcher (TomSelect) ──────────────────────────────
        const typeSelect = document.getElementById('issuedToType');
        const targetSelect = document.getElementById('issuedToId');
        if (!typeSelect || !targetSelect) return;

        const allOptions = Array.from(targetSelect.querySelectorAll('option')).map((opt) => ({
            value: opt.value,
            text: opt.textContent,
            type: opt.dataset.type || '',
        }));

        let targetTom = null;

        const rebuildTargetOptions = () => {
            const selectedType = typeSelect.value;
            const options = allOptions.filter((opt) => !opt.value || opt.type === selectedType);

            if (targetTom) {
                targetTom.clearOptions();
                targetTom.addOptions(options.map((opt) => ({ value: opt.value, text: opt.text })));
                targetTom.refreshOptions(false);
                targetTom.clear(true);
            } else {
                targetSelect.innerHTML = '';
                options.forEach((opt) => {
                    const option = document.createElement('option');
                    option.value = opt.value;
                    option.textContent = opt.text;
                    targetSelect.appendChild(option);
                });
            }
        };

        if (window.TomSelect) {
            targetTom = new TomSelect(targetSelect, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                allowEmptyOption: true,
            });
        }

        typeSelect.addEventListener('change', rebuildTargetOptions);
        rebuildTargetOptions();

        document.querySelectorAll('.accessory-department-location-sync').forEach(function (departmentSelect) {
            departmentSelect.addEventListener('change', function () {
                const modalBody = departmentSelect.closest('.modal-body') || departmentSelect.closest('form') || document;
                const locationSelect = modalBody.querySelector('.accessory-return-location-target');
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

@endsection