@extends('layouts.app')
@section('title', 'Consumable Details')
@section('content')
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $consumable->name }}
                @php
                    $sc = $consumable->stock_status_color;
                    $sl = $consumable->stock_status_label;
                @endphp
                <span class="badge bg-{{ $sc }} ms-2" style="font-size:12px;">{{ $sl }}</span>
                @php
                    $stColor = match($consumable->status ?? 'active') { 'active'=>'success','inactive'=>'secondary','discontinued'=>'dark',default=>'secondary' };
                @endphp
                <span class="badge bg-{{ $stColor }} ms-1" style="font-size:12px;">{{ ucfirst($consumable->status ?? 'active') }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('consumables.index') }}">Consumables</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()?->hasPermission('consumables.edit'))
                <a href="{{ route('consumables.edit', $consumable) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            @endif
            @if(auth()->user()?->hasPermission('consumables.stock'))
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#stockInModal">
                    <i class="bi bi-box-arrow-in-down me-1"></i>Stock In
                </button>
                <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#stockOutModal"
                    {{ $consumable->status !== 'active' || $consumable->available_quantity <= 0 ? 'disabled' : '' }}>
                    <i class="bi bi-box-arrow-up me-1"></i>Stock Out
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm" data-bs-toggle="modal" data-bs-target="#stockAdjustModal">
                    <i class="bi bi-sliders me-1"></i>Adjust
                </button>
            @endif
        </div>
    </div>

    <div class="row g-3 mb-4">
        {{-- Left column: image + stock overview --}}
        <div class="col-lg-4">

            @if($consumable->image)
                <div class="card mb-3">
                    <div class="card-body text-center p-3">
                        <img src="{{ Storage::disk('public')->url($consumable->image) }}" alt="{{ $consumable->name }}"
                            class="img-fluid rounded" style="max-height:180px;object-fit:contain;">
                    </div>
                </div>
            @endif

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-boxes me-2 text-primary"></i>Stock Overview</h6>
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted small">Available</span>
                        <span class="fw-bold fs-5 text-{{ $sc }}">{{ $consumable->available_quantity }}</span>
                    </div>
                    @php
                        $pct = $consumable->total_quantity > 0
                            ? min(100, ($consumable->available_quantity / $consumable->total_quantity) * 100)
                            : 0;
                    @endphp
                    <div class="progress mb-3" style="height:6px;">
                        <div class="progress-bar bg-{{ $sc }}" style="width:{{ $pct }}%"></div>
                    </div>
                    @php
                        $totalAssigned = (int) $consumable->total_quantity - (int) $consumable->available_quantity;
                    @endphp
                    <div class="row g-2 text-center">
                        <div class="col-3">
                            <div class="bg-light rounded p-2">
                                <div class="fw-bold">{{ $consumable->total_quantity }}</div>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="bg-light rounded p-2">
                                <div class="fw-bold text-warning">{{ $totalAssigned }}</div>
                                <small class="text-muted">Assigned</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="bg-light rounded p-2">
                                <div class="fw-bold">{{ $consumable->min_stock_level }}</div>
                                <small class="text-muted">Min</small>
                            </div>
                        </div>
                        <div class="col-3">
                            <div class="bg-light rounded p-2">
                                <div class="fw-bold">{{ $consumable->reorder_point ?? '-' }}</div>
                                <small class="text-muted">Reorder</small>
                            </div>
                        </div>
                    </div>
                    @if($consumable->max_stock_level)
                        <div class="mt-2 text-center">
                            <small class="text-muted">Max Stock Level: <strong>{{ $consumable->max_stock_level }}</strong></small>
                        </div>
                    @endif
                </div>
            </div>

            @if($consumable->attachment)
                <div class="card mb-3">
                    <div class="card-body p-3">
                        <h6 class="fw-semibold mb-2"><i class="bi bi-paperclip me-2 text-primary"></i>Attachment</h6>
                        <a href="{{ Storage::disk('public')->url($consumable->attachment) }}" target="_blank"
                            class="btn btn-outline-secondary btn-sm w-100">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i>Download File
                        </a>
                    </div>
                </div>
            @endif
        </div>

        {{-- Right column: details --}}
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</h6>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Name</small>
                            <span class="fw-medium">{{ $consumable->name }}</span>
                        </div>
                        @if($consumable->sku)
                            <div class="col-sm-6">
                                <small class="text-muted d-block">SKU / Item Code</small>
                                <span class="fw-medium font-monospace">{{ $consumable->sku }}</span>
                            </div>
                        @endif
                        @if($consumable->barcode)
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Barcode</small>
                                <span class="fw-medium">{{ $consumable->barcode }}</span>
                            </div>
                        @endif
                        @if($consumable->compatible_device)
                            <div class="col-sm-6">
                                <small class="text-muted d-block">Compatible Device</small>
                                <span class="fw-medium">{{ $consumable->compatible_device }}</span>
                            </div>
                        @endif
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Category</small>
                            <span class="fw-medium">{{ $consumable->category?->name ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Brand</small>
                            <span class="fw-medium">{{ $consumable->brand?->name ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Supplier</small>
                            <span class="fw-medium">{{ $consumable->supplier?->name ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Unit of Measure</small>
                            <span class="fw-medium">{{ ucfirst($consumable->unit_of_measure ?? 'piece') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-receipt me-2 text-primary"></i>Purchase Information</h6>
                    <div class="row g-3">
                        <div class="col-sm-4">
                            <small class="text-muted d-block">Unit Price</small>
                            <span class="fw-medium">${{ number_format($consumable->unit_price, 2) }}</span>
                        </div>
                        <div class="col-sm-4">
                            <small class="text-muted d-block">Last Purchase Cost</small>
                            <span class="fw-medium">{{ $consumable->last_purchase_cost ? '$' . number_format($consumable->last_purchase_cost, 2) : '-' }}</span>
                        </div>
                        <div class="col-sm-4">
                            <small class="text-muted d-block">Purchase Date</small>
                            <span class="fw-medium">{{ $consumable->purchase_date?->format('M d, Y') ?? '-' }}</span>
                        </div>
                        @if($consumable->invoice_number)
                            <div class="col-sm-4">
                                <small class="text-muted d-block">Invoice Number</small>
                                <span class="fw-medium">{{ $consumable->invoice_number }}</span>
                            </div>
                        @endif
                        @if($consumable->expiry_date)
                            <div class="col-sm-4">
                                <small class="text-muted d-block">Expiry Date</small>
                                @php $expired = $consumable->expiry_date->isPast(); @endphp
                                <span class="fw-medium {{ $expired ? 'text-danger' : '' }}">
                                    {{ $consumable->expiry_date->format('M d, Y') }}
                                    @if($expired) <span class="badge bg-danger ms-1">Expired</span> @endif
                                </span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-geo-alt me-2 text-primary"></i>Location & Storage</h6>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Location</small>
                            <span class="fw-medium">{{ $consumable->location?->full_location ?? '-' }}</span>
                        </div>
                        <div class="col-sm-6">
                            <small class="text-muted d-block">Storage Bin / Shelf</small>
                            <span class="fw-medium">{{ $consumable->storage_bin ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            @if($consumable->notes || (isset($customFields) && $customFields->count()))
                <div class="card mb-3">
                    <div class="card-body">
                        @if($consumable->notes)
                            <h6 class="fw-semibold mb-2 border-bottom pb-2"><i class="bi bi-card-text me-2 text-primary"></i>Notes</h6>
                            <p class="mb-0" style="white-space:pre-line;">{{ $consumable->notes }}</p>
                        @endif
                        @if(isset($customFields) && $customFields->count())
                            <h6 class="fw-semibold mt-3 mb-2 border-bottom pb-2"><i class="bi bi-input-cursor-text me-2 text-primary"></i>Custom Fields</h6>
                            <div class="row g-2">
                                @foreach($customFields as $cf)
                                    @if(isset($customFieldValues[$cf->id]) && $customFieldValues[$cf->id] !== null && $customFieldValues[$cf->id] !== '')
                                        <div class="col-sm-6">
                                            <small class="text-muted d-block">{{ $cf->name }}</small>
                                            <span class="fw-medium">
                                                @if($cf->field_type === 'checkbox')
                                                    <span class="badge bg-{{ $customFieldValues[$cf->id] == '1' ? 'success' : 'secondary' }}">{{ $customFieldValues[$cf->id] == '1' ? 'Yes' : 'No' }}</span>
                                                @else
                                                    {{ $customFieldValues[$cf->id] }}
                                                @endif
                                            </span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">Transaction History</h6>
                <a href="{{ route('consumables.history', $consumable) }}" class="btn btn-outline-secondary btn-sm">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Issued To</th>
                            <th>Notes</th>
                            <th>Processed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($consumable->transactions->take(10) as $tx)
                            <tr>
                                <td class="text-nowrap">{{ $tx->created_at->format('M d, Y H:i') }}</td>
                                <td>
                                    @if($tx->type === 'in')
                                        <span class="badge bg-success"><i class="bi bi-arrow-down-left me-1"></i>Stock In</span>
                                    @elseif($tx->type === 'adjustment')
                                        <span class="badge bg-dark"><i class="bi bi-sliders me-1"></i>Adjustment</span>
                                    @else
                                        <span class="badge bg-warning"><i class="bi bi-arrow-up-right me-1"></i>Stock Out</span>
                                    @endif
                                </td>
                                <td class="fw-bold">{{ $tx->quantity }}</td>
                                <td>
                                    @if($tx->employee_id)
                                        <i class="bi bi-person me-1"></i>{{ $tx->employee?->name ?? 'Deleted Employee' }}
                                    @elseif($tx->department_id)
                                        <i class="bi bi-building me-1"></i>{{ $tx->department?->name ?? 'Deleted Department' }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>{{ $tx->notes ?? '-' }}</td>
                                <td>{{ $tx->createdByUser?->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">No transactions found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if(auth()->user()?->hasPermission('consumables.stock'))
        <!-- Stock In Modal -->
        <div class="modal fade" id="stockInModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Stock (Stock In)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('consumables.stock-in', $consumable) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Quantity to Add <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control" min="1" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Update Unit Price <small class="text-muted">(Optional)</small></label>
                                <input type="number" step="0.01" name="unit_price" class="form-control"
                                    value="{{ $consumable->unit_price }}">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"
                                    placeholder="e.g., PO Number, Supplier Name"></textarea>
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

        <!-- Stock Adjustment Modal -->
        <div class="modal fade" id="stockAdjustModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Stock Adjustment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('consumables.stock-adjust', $consumable) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-secondary py-2 mb-3">
                                Current Available Stock: <strong>{{ $consumable->available_quantity }}</strong><br>
                                <small class="text-muted">Use this for reconciliation, corrections, damaged stock, or manual balance fixes.</small>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Adjustment Type <span class="text-danger">*</span></label>
                                <select name="adjustment_type" class="form-select" required>
                                    <option value="add">Add to current stock</option>
                                    <option value="remove">Remove from current stock</option>
                                    <option value="set">Set exact available stock</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Quantity <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control" min="0" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Reason / Notes <span class="text-danger">*</span></label>
                                <textarea name="notes" class="form-control" rows="3" required
                                    placeholder="e.g., Physical count correction, damaged stock removed, opening balance correction"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-dark">Save Adjustment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Stock Out Modal -->
        <div class="modal fade" id="stockOutModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Issue Stock (Stock Out)</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form action="{{ route('consumables.stock-out', $consumable) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                Available Stock: <strong>{{ $consumable->available_quantity }}</strong>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Quantity to Issue <span class="text-danger">*</span></label>
                                <input type="number" name="quantity" class="form-control" min="1"
                                    max="{{ $consumable->available_quantity }}" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Issue To (Department)</label>
                                <select name="department_id" class="form-select" id="deptSelect">
                                    <option value="">-- Select Department --</option>
                                    @foreach($departments as $dept)
                                        <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}">{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3 text-center text-muted fw-bold">OR</div>

                            <div class="mb-3">
                                <label class="form-label">Issue To (Employee)</label>
                                <select name="employee_id" class="form-select" id="empSelect">
                                    <option value="">-- Select Employee --</option>
                                    @foreach($employees as $emp)
                                        <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->employee_code }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Issue to Location</label>
                                <select name="location_id" class="form-select" id="locationSelect">
                                    <option value="">-- Select Location --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->full_location ?? $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"
                                    placeholder="e.g., Issue reason"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning">Issue Stock</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <script>
            // Simple script to ensure only one is selected
            document.addEventListener('DOMContentLoaded', function () {
                const deptSelect = document.getElementById('deptSelect');
                const empSelect = document.getElementById('empSelect');
                const locationSelect = document.getElementById('locationSelect');

                let deptTom = null;
                let empTom = null;

                if (window.TomSelect) {
                    deptTom = new TomSelect(deptSelect, {
                        create: false,
                        sortField: {
                            field: 'text',
                            direction: 'asc'
                        },
                        placeholder: '-- Select Department --'
                    });

                    empTom = new TomSelect(empSelect, {
                        create: false,
                        sortField: {
                            field: 'text',
                            direction: 'asc'
                        },
                        placeholder: '-- Select Employee --'
                    });
                }

                deptSelect.addEventListener('change', function () {
                    if (this.value) {
                        const selectedOption = this.options[this.selectedIndex];
                        const locationId = selectedOption ? selectedOption.getAttribute('data-location-id') : '';

                        if (locationSelect && locationId) {
                            locationSelect.value = locationId;
                            locationSelect.dispatchEvent(new Event('change', { bubbles: true }));
                        }

                        if (empTom) {
                            empTom.clear(true);
                        } else {
                            empSelect.value = '';
                        }
                    }
                });

                empSelect.addEventListener('change', function () {
                    if (this.value) {
                        if (deptTom) {
                            deptTom.clear(true);
                        } else {
                            deptSelect.value = '';
                        }
                    }
                });
            });
        </script>
    @endif

@endsection