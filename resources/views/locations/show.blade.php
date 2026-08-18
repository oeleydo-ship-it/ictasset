@extends('layouts.app')
@section('title', 'Location Details')
@section('content')

    @php $sc = $location->status_color; @endphp

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $location->name }}
                @if($location->code)
                    <span class="text-muted fw-normal font-monospace" style="font-size:14px;">{{ $location->code }}</span>
                @endif
                <span class="badge bg-{{ $location->type_color }} ms-2" style="font-size:12px;">{{ $location->type_label }}</span>
                <span class="badge bg-{{ $sc }} ms-1" style="font-size:12px;">{{ ucfirst($location->status) }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('locations.index') }}">Locations</a></li>
                    @if($location->parent)
                        <li class="breadcrumb-item">
                            <a href="{{ route('locations.show', $location->parent) }}">{{ $location->parent->name }}</a>
                        </li>
                    @endif
                    <li class="breadcrumb-item active">{{ $location->name }}</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()->role !== 'employee')
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('locations.edit', $location) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#transferModal">
                    <i class="bi bi-arrow-left-right me-1"></i>Transfer
                </button>
                @if($location->status !== 'inactive')
                    <form action="{{ route('locations.archive', $location) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('Archive this location?');">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-outline-warning btn-sm">
                            <i class="bi bi-archive me-1"></i>Archive
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="row g-3 mb-3">

        {{-- Left: Info card --}}
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-info-circle me-2 text-primary"></i>Location Details</h6>
                    <div class="row g-2">
                        @if($location->parent)
                            <div class="col-6"><small class="text-muted d-block">Parent</small>
                                <a href="{{ route('locations.show', $location->parent) }}" class="text-decoration-none small">{{ $location->parent->name }}</a>
                            </div>
                        @endif
                        @if($location->full_address)
                            <div class="col-12"><small class="text-muted d-block">Address</small><span class="small">{{ $location->full_address }}</span></div>
                        @endif
                        @if($location->physical_path)
                            <div class="col-12"><small class="text-muted d-block">Physical</small><span class="small">{{ $location->physical_path }}</span></div>
                        @endif
                        @if($location->section)
                            <div class="col-4"><small class="text-muted d-block">Section</small><span>{{ $location->section }}</span></div>
                        @endif
                        @if($location->rack)
                            <div class="col-4"><small class="text-muted d-block">Rack</small><span>{{ $location->rack }}</span></div>
                        @endif
                        @if($location->shelf)
                            <div class="col-2"><small class="text-muted d-block">Shelf</small><span>{{ $location->shelf }}</span></div>
                        @endif
                        @if($location->bin)
                            <div class="col-2"><small class="text-muted d-block">Bin</small><span>{{ $location->bin }}</span></div>
                        @endif
                        @if($location->contact_person)
                            <div class="col-12 mt-1 pt-1 border-top">
                                <small class="text-muted d-block">Contact Person</small>
                                <span>{{ $location->contact_person }}</span>
                            </div>
                        @endif
                        @if($location->phone)
                            <div class="col-6"><small class="text-muted d-block">Phone</small><span>{{ $location->phone }}</span></div>
                        @endif
                        @if($location->email)
                            <div class="col-6"><small class="text-muted d-block">Email</small>
                                <a href="mailto:{{ $location->email }}" class="small">{{ $location->email }}</a>
                            </div>
                        @endif
                        @if($location->capacity)
                            <div class="col-6"><small class="text-muted d-block">Capacity</small><span>{{ $location->capacity }}</span></div>
                        @endif
                    </div>
                    @if($location->notes)
                        <div class="mt-3 pt-2 border-top">
                            <small class="text-muted d-block">Notes</small>
                            <p class="mb-0 small">{{ $location->notes }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right: Count cards --}}
        <div class="col-lg-8">
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card text-center border-primary">
                        <div class="card-body p-3">
                            <div class="fw-bold fs-3 text-primary">{{ $counts['assets'] }}</div>
                            <small class="text-muted">Assets</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-info">
                        <div class="card-body p-3">
                            <div class="fw-bold fs-3 text-info">{{ $counts['accessories'] }}</div>
                            <small class="text-muted">Accessories</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-secondary">
                        <div class="card-body p-3">
                            <div class="fw-bold fs-3 text-secondary">{{ $counts['consumables'] }}</div>
                            <small class="text-muted">Consumables</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card text-center border-success">
                        <div class="card-body p-3">
                            <div class="fw-bold fs-3 text-success">{{ $counts['employees'] }}</div>
                            <small class="text-muted">Employees</small>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Child locations --}}
            @if($location->children->count())
                <div class="card">
                    <div class="card-body p-3">
                        <h6 class="fw-semibold mb-2"><i class="bi bi-diagram-3 me-2 text-primary"></i>Sub-Locations</h6>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($location->children as $child)
                                <a href="{{ route('locations.show', $child) }}"
                                   class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-geo-alt me-1"></i>{{ $child->name }}
                                    @if($child->code)<small>({{ $child->code }})</small>@endif
                                    <span class="badge bg-{{ $child->status_color }} ms-1">{{ ucfirst($child->status) }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabbed detail section --}}
    <div class="card">
        <div class="card-header p-0 border-bottom">
            <ul class="nav nav-tabs border-0" id="locationTabs">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#tab-assets">
                        <i class="bi bi-pc-display me-1"></i>Assets
                        <span class="badge bg-primary ms-1">{{ $counts['assets'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-accessories">
                        <i class="bi bi-mouse2 me-1"></i>Accessories
                        <span class="badge bg-info ms-1">{{ $counts['accessories'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-consumables">
                        <i class="bi bi-bag me-1"></i>Consumables
                        <span class="badge bg-secondary ms-1">{{ $counts['consumables'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-employees">
                        <i class="bi bi-people me-1"></i>Employees
                        <span class="badge bg-success ms-1">{{ $counts['employees'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-transfers">
                        <i class="bi bi-arrow-left-right me-1"></i>Transfers
                        <span class="badge bg-warning text-dark ms-1">{{ $counts['transfers'] }}</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#tab-audit">
                        <i class="bi bi-clock-history me-1"></i>Audit Logs
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content">

            {{-- Assets Tab --}}
            <div class="tab-pane fade show active" id="tab-assets">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Name</th><th>Tag</th><th>Category</th><th>Model</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse($assets as $a)
                                <tr>
                                    <td><a href="{{ route('assets.show', $a) }}" class="text-decoration-none fw-medium">{{ $a->name }}</a></td>
                                    <td><small class="font-monospace text-muted">{{ $a->asset_tag ?? '-' }}</small></td>
                                    <td>{{ $a->category?->name ?? '-' }}</td>
                                    <td>{{ $a->assetModel?->name ?? '-' }}</td>
                                    <td>
                                        @php $sColor = match($a->status ?? '') { 'active','deployed'=>'success','in_maintenance'=>'warning','retired','disposed'=>'danger',default=>'secondary' }; @endphp
                                        <span class="badge bg-{{ $sColor }}">{{ ucwords(str_replace('_',' ',$a->status ?? 'N/A')) }}</span>
                                    </td>
                                    <td><a href="{{ route('assets.show', $a) }}" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:2px 7px;">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No assets at this location</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($assets->hasPages())
                    <div class="p-3 border-top">{{ $assets->links() }}</div>
                @endif
            </div>

            {{-- Accessories Tab --}}
            <div class="tab-pane fade" id="tab-accessories">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Name</th><th>SKU</th><th>Category</th><th>Available</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse($accessories as $acc)
                                <tr>
                                    <td><a href="{{ route('accessories.show', $acc) }}" class="text-decoration-none fw-medium">{{ $acc->name }}</a></td>
                                    <td><small class="font-monospace text-muted">{{ $acc->sku ?? '-' }}</small></td>
                                    <td>{{ $acc->category?->name ?? '-' }}</td>
                                    <td><span class="badge bg-{{ $acc->stock_status_color }}">{{ $acc->available_quantity }}</span></td>
                                    <td><span class="badge bg-{{ $acc->stock_status_color }}">{{ $acc->stock_status_label }}</span></td>
                                    <td><a href="{{ route('accessories.show', $acc) }}" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:2px 7px;">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No accessories at this location</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($accessories->hasPages())
                    <div class="p-3 border-top">{{ $accessories->links() }}</div>
                @endif
            </div>

            {{-- Consumables Tab --}}
            <div class="tab-pane fade" id="tab-consumables">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Name</th><th>Category</th><th>Available</th><th>UOM</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse($consumables as $con)
                                <tr>
                                    <td><a href="{{ route('consumables.show', $con) }}" class="text-decoration-none fw-medium">{{ $con->name }}</a></td>
                                    <td>{{ $con->category?->name ?? '-' }}</td>
                                    <td><span class="badge bg-{{ $con->stock_status_color ?? 'secondary' }}">{{ $con->available_quantity }}</span></td>
                                    <td><small class="text-muted">{{ $con->unit_of_measure ?? '-' }}</small></td>
                                    <td><span class="badge bg-{{ $con->stock_status_color ?? 'secondary' }}">{{ $con->stock_status_label ?? 'N/A' }}</span></td>
                                    <td><a href="{{ route('consumables.show', $con) }}" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:2px 7px;">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No consumables at this location</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($consumables->hasPages())
                    <div class="p-3 border-top">{{ $consumables->links() }}</div>
                @endif
            </div>

            {{-- Employees Tab --}}
            <div class="tab-pane fade" id="tab-employees">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Name</th><th>Employee ID</th><th>Department</th><th>Position</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $emp)
                                <tr>
                                    <td><a href="{{ route('employees.show', $emp) }}" class="text-decoration-none fw-medium">{{ $emp->name }}</a></td>
                                    <td><small class="font-monospace text-muted">{{ $emp->employee_id ?? '-' }}</small></td>
                                    <td>{{ $emp->department?->name ?? '-' }}</td>
                                    <td><small class="text-muted">{{ $emp->position ?? '-' }}</small></td>
                                    <td>
                                        <span class="badge bg-{{ $emp->is_active ? 'success' : 'secondary' }}">
                                            {{ $emp->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td><a href="{{ route('employees.show', $emp) }}" class="btn btn-xs btn-outline-secondary" style="font-size:11px;padding:2px 7px;">View</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center py-4 text-muted">No employees at this location</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($employees->hasPages())
                    <div class="p-3 border-top">{{ $employees->links() }}</div>
                @endif
            </div>

            {{-- Transfer History Tab --}}
            <div class="tab-pane fade" id="tab-transfers">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Date</th><th>Item</th><th>Type</th><th>Qty</th><th>From</th><th>To</th><th>Transferred By</th><th>Remarks</th></tr>
                        </thead>
                        <tbody>
                            @forelse($transfers as $tr)
                                <tr>
                                    <td class="text-nowrap">{{ $tr->transfer_date->format('M d, Y') }}</td>
                                    <td>
                                        <strong class="small">{{ $tr->transferable_name }}</strong><br>
                                        <span class="badge bg-secondary" style="font-size:10px;">{{ $tr->transferable_type_short }}</span>
                                    </td>
                                    <td>
                                        @if($tr->to_location_id === $location->id)
                                            <span class="badge bg-success">IN</span>
                                        @else
                                            <span class="badge bg-warning text-dark">OUT</span>
                                        @endif
                                    </td>
                                    <td>{{ $tr->quantity }}</td>
                                    <td><small>{{ $tr->fromLocation?->full_location ?? $tr->fromLocation?->name ?? 'N/A' }}</small></td>
                                    <td><small>{{ $tr->toLocation?->full_location ?? $tr->toLocation?->name ?? 'N/A' }}</small></td>
                                    <td><small>{{ $tr->transferredBy?->name ?? '-' }}</small></td>
                                    <td><small class="text-muted">{{ Str::limit($tr->remarks, 40) ?? '-' }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center py-4 text-muted">No transfers recorded</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($transfers->hasPages())
                    <div class="p-3 border-top">{{ $transfers->links() }}</div>
                @endif
            </div>

            {{-- Audit Logs Tab --}}
            <div class="tab-pane fade" id="tab-audit">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="bg-light">
                            <tr><th>Date</th><th>Action</th><th>User</th><th>Description</th></tr>
                        </thead>
                        <tbody>
                            @forelse($auditLogs as $log)
                                <tr>
                                    <td class="text-nowrap">{{ $log->created_at->format('M d, Y H:i') }}</td>
                                    <td>
                                        @php
                                            $ac = match($log->action) { 'created'=>'success','updated'=>'primary','deleted'=>'danger','archived'=>'warning',default=>'secondary' };
                                        @endphp
                                        <span class="badge bg-{{ $ac }}">{{ ucfirst($log->action) }}</span>
                                    </td>
                                    <td><small>{{ $log->user?->name ?? 'System' }}</small></td>
                                    <td><small class="text-muted">{{ $log->description }}</small></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center py-4 text-muted">No audit logs found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($auditLogs->hasPages())
                    <div class="p-3 border-top">{{ $auditLogs->links() }}</div>
                @endif
            </div>

        </div>
    </div>

    {{-- Transfer Modal --}}
    @if(auth()->user()->role !== 'employee')
        <div class="modal fade" id="transferModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Record Transfer</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('locations.transfer', $location) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Item Type <span class="text-danger">*</span></label>
                                    <select name="transferable_type" id="transferType" class="form-select" required>
                                        <option value="asset">Asset</option>
                                        <option value="accessory">Accessory</option>
                                        <option value="consumable">Consumable</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Item ID <span class="text-danger">*</span></label>
                                    <input type="number" name="transferable_id" class="form-control" min="1" required
                                           placeholder="Enter the item database ID">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Transfer To <span class="text-danger">*</span></label>
                                    <select name="to_location_id" class="form-select" required>
                                        <option value="">-- Select destination --</option>
                                        @foreach(\App\Models\Location::where('id','!=',$location->id)->where('status','active')->orderBy('name')->get() as $dest)
                                            <option value="{{ $dest->id }}">{{ $dest->name }}{{ $dest->code ? ' ('.$dest->code.')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                    <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Transfer Date <span class="text-danger">*</span></label>
                                    <input type="date" name="transfer_date" class="form-control"
                                           value="{{ date('Y-m-d') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Received By (User)</label>
                                    <select name="received_by" class="form-select">
                                        <option value="">-- Optional --</option>
                                        @foreach(\App\Models\User::orderBy('name')->get() as $u)
                                            <option value="{{ $u->id }}">{{ $u->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Remarks</label>
                                    <textarea name="remarks" class="form-control" rows="2"
                                              placeholder="Reason, PO number, etc."></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Record Transfer</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if(request('tab'))
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tab = document.querySelector('#locationTabs a[href="#tab-{{ request('tab') }}"]');
            if (tab) { new bootstrap.Tab(tab).show(); }
        });
        </script>
    @endif

@endsection
