@extends('layouts.app')
@section('title', 'Manage Units')
@section('content')

    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">Manage Units — {{ $accessory->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.index') }}">Accessories</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('accessories.show', $accessory) }}">{{ $accessory->name }}</a></li>
                    <li class="breadcrumb-item active">Manage Units</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()?->hasPermission('accessories.create'))
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addUnitModal">
                    <i class="bi bi-plus-lg me-1"></i>Add Unit
                </button>
            @endif
            <a href="{{ route('accessories.show', $accessory) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back
            </a>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row g-3 mb-3">
        @php
            $statusCounts = $units->getCollection()->countBy('status');
        @endphp
        <div class="col-6 col-md-2">
            <div class="card text-center border-success">
                <div class="card-body p-2">
                    <div class="fw-bold fs-5 text-success">{{ $accessory->available_quantity }}</div>
                    <small class="text-muted">Available</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center border-primary">
                <div class="card-body p-2">
                    <div class="fw-bold fs-5 text-primary">{{ $accessory->issued_quantity }}</div>
                    <small class="text-muted">Assigned</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center border-warning">
                <div class="card-body p-2">
                    <div class="fw-bold fs-5 text-warning">{{ $accessory->damaged_quantity }}</div>
                    <small class="text-muted">Damaged</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center border-danger">
                <div class="card-body p-2">
                    <div class="fw-bold fs-5 text-danger">{{ $accessory->lost_quantity }}</div>
                    <small class="text-muted">Lost</small>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card text-center">
                <div class="card-body p-2">
                    <div class="fw-bold fs-5">{{ $accessory->total_quantity }}</div>
                    <small class="text-muted">Total</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Units table --}}
    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>#</th>
                            <th>Serial / Asset Tag</th>
                            <th>Status</th>
                            <th>Condition</th>
                            <th>Location</th>
                            <th>Assigned To</th>
                            <th>Warranty</th>
                            <th>Notes</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($units as $unit)
                            <tr>
                                <td class="text-muted small">{{ $unit->id }}</td>
                                <td>
                                    @if($unit->serial_number)
                                        <span class="font-monospace">{{ $unit->serial_number }}</span><br>
                                    @endif
                                    @if($unit->asset_tag)
                                        <small class="text-muted">Tag: {{ $unit->asset_tag }}</small>
                                    @endif
                                    @if(!$unit->serial_number && !$unit->asset_tag)
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-{{ $unit->status_color }}">{{ ucfirst($unit->status) }}</span></td>
                                <td><span class="badge bg-{{ $unit->condition_color }}">{{ ucfirst($unit->condition) }}</span></td>
                                <td>
                                    <small>{{ $unit->location?->selection_label ?? $unit->location?->full_location ?? $unit->location?->name ?? '-' }}</small>
                                </td>
                                <td>
                                    @if($unit->assignedEmployee)
                                        <small><i class="bi bi-person me-1"></i>{{ $unit->assignedEmployee->name }}</small>
                                    @elseif($unit->assignedDepartment)
                                        <small><i class="bi bi-building me-1"></i>{{ $unit->assignedDepartment->name }}</small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($unit->warranty_expiry)
                                        @php $expired = $unit->warranty_expiry->isPast(); @endphp
                                        <small class="{{ $expired ? 'text-danger' : '' }}">
                                            {{ $unit->warranty_expiry->format('M d, Y') }}
                                            @if($expired) <span class="badge bg-danger">Expired</span> @endif
                                        </small>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ Str::limit($unit->notes, 30) ?? '-' }}</small></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        @if(auth()->user()?->hasPermission('accessories.edit'))
                                            <button type="button" class="btn btn-xs btn-outline-primary"
                                                style="font-size:11px;padding:2px 8px;"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editUnitModal{{ $unit->id }}">
                                                Edit
                                            </button>
                                        @endif
                                        @if(auth()->user()?->hasPermission('accessories.delete'))
                                            <form action="{{ route('accessories.delete-unit', [$accessory, $unit]) }}" method="POST"
                                                onsubmit="return confirm('Delete this unit? This action cannot be undone.');"
                                                class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-outline-danger" style="font-size:11px;padding:2px 8px;">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-3 d-block mb-2"></i>No units added yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($units->hasPages())
                <div class="p-3 border-top">{{ $units->links() }}</div>
            @endif
        </div>
    </div>

    {{-- Add Unit Modal --}}
    <div class="modal fade" id="addUnitModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('accessories.add-unit', $accessory) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Serial Number</label>
                                <input type="text" name="serial_number" class="form-control" placeholder="e.g. SN12345">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Asset Tag</label>
                                <input type="text" name="asset_tag" class="form-control" placeholder="e.g. TAG-001">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Barcode</label>
                                <input type="text" name="barcode" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Condition <span class="text-danger">*</span></label>
                                <select name="condition" class="form-select" required>
                                    <option value="new">New</option>
                                    <option value="good">Good</option>
                                    <option value="fair">Fair</option>
                                    <option value="damaged">Damaged</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Location</label>
                                <select name="location_id" class="form-select">
                                    <option value="">Select</option>
                                    @foreach($locations as $l)
                                        <option value="{{ $l->id }}">{{ $l->selection_label ?? $l->full_location ?? $l->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Purchase Date</label>
                                <input type="date" name="purchase_date" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Warranty Expiry</label>
                                <input type="date" name="warranty_expiry" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Unit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Edit Unit Modals --}}
    @foreach($units as $unit)
        <div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Unit #{{ $unit->id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('accessories.update-unit', [$accessory, $unit]) }}" method="POST">
                        @csrf @method('PUT')
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Serial Number</label>
                                    <input type="text" name="serial_number" class="form-control" value="{{ $unit->serial_number }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Asset Tag</label>
                                    <input type="text" name="asset_tag" class="form-control" value="{{ $unit->asset_tag }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Barcode</label>
                                    <input type="text" name="barcode" class="form-control" value="{{ $unit->barcode }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Status <span class="text-danger">*</span></label>
                                    <select name="status" class="form-select" required>
                                        @foreach(['available','assigned','returned','damaged','lost','disposed'] as $s)
                                            <option value="{{ $s }}" {{ $unit->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Condition <span class="text-danger">*</span></label>
                                    <select name="condition" class="form-select" required>
                                        @foreach(['new','good','fair','damaged'] as $c)
                                            <option value="{{ $c }}" {{ $unit->condition === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Location</label>
                                    <select name="location_id" class="form-select">
                                        <option value="">Select</option>
                                        @foreach($locations as $l)
                                            <option value="{{ $l->id }}" {{ $unit->location_id == $l->id ? 'selected' : '' }}>{{ $l->selection_label ?? $l->full_location ?? $l->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Warranty Expiry</label>
                                    <input type="date" name="warranty_expiry" class="form-control"
                                        value="{{ $unit->warranty_expiry?->format('Y-m-d') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Notes</label>
                                    <textarea name="notes" class="form-control" rows="2">{{ $unit->notes }}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Update Unit</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

@endsection
