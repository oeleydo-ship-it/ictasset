@extends('layouts.app')
@section('title', 'Component Details')
@section('content')

    @php $sc = $component->stock_status_color; @endphp

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-start mb-3">
        <div>
            <h5 class="fw-bold mb-1">
                {{ $component->name }}
                <span class="badge bg-{{ $sc }} ms-2" style="font-size:12px;">{{ $component->stock_status_label }}</span>
                @if($component->tracking_type === 'serialized')
                    <span class="badge bg-info ms-1" style="font-size:12px;">Serialized</span>
                @else
                    <span class="badge bg-secondary ms-1" style="font-size:12px;">Qty Only</span>
                @endif
                @php $stColor = match($component->status) { 'active'=>'success','inactive'=>'secondary','discontinued'=>'dark',default=>'secondary' }; @endphp
                <span class="badge bg-{{ $stColor }} ms-1" style="font-size:12px;">{{ ucfirst($component->status) }}</span>
            </h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('components.index') }}">Components</a></li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            @if(auth()->user()?->hasPermission('components.edit'))
                <a href="{{ route('components.edit', $component) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#stockInModal"><i class="bi bi-box-arrow-in-down me-1"></i>Add Stock</button>
                <button type="button" class="btn btn-outline-warning btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal"><i class="bi bi-sliders me-1"></i>Adjust</button>
            @endif
            @if(auth()->user()?->hasPermission('components.install') && $component->status === 'active' && $component->available_quantity > 0)
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#installModal"><i class="bi bi-download me-1"></i>Install</button>
            @endif
            <a href="{{ route('components.history', $component) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-clock-history me-1"></i>History</a>
            @if(auth()->user()?->hasPermission('components.delete') && $component->installed_quantity === 0)
                <form action="{{ route('components.destroy', $component) }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Delete this component? This cannot be undone.');">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Delete</button>
                </form>
            @endif
        </div>
    </div>

    {{-- Main body --}}
    <div class="row g-3 mb-3">

        {{-- Left: info + stock --}}
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</h6>
                    @if($component->image)
                        <div class="text-center mb-3"><img src="{{ Storage::disk('public')->url($component->image) }}" alt="" class="img-fluid rounded" style="max-height:120px;"></div>
                    @endif
                    <div class="row g-2">
                        <div class="col-6"><small class="text-muted d-block">Category</small><span>{{ $component->category?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Brand</small><span>{{ $component->brand?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Model</small><span>{{ $component->assetModel?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Supplier</small><span>{{ $component->supplier?->name ?? '-' }}</span></div>
                        <div class="col-6"><small class="text-muted d-block">Location</small><span>{{ $component->location?->full_location ?? $component->location?->name ?? '-' }}</span></div>
                        @if($component->sku)<div class="col-6"><small class="text-muted d-block">SKU</small><span class="font-monospace">{{ $component->sku }}</span></div>@endif
                        @if($component->barcode)<div class="col-6"><small class="text-muted d-block">Barcode</small><span>{{ $component->barcode }}</span></div>@endif
                        @if($component->part_number)<div class="col-6"><small class="text-muted d-block">Part Number</small><span>{{ $component->part_number }}</span></div>@endif
                        @if($component->serial_number)<div class="col-6"><small class="text-muted d-block">Serial Number</small><span class="font-monospace">{{ $component->serial_number }}</span></div>@endif
                        @if($component->compatible_with)<div class="col-12"><small class="text-muted d-block">Compatible With</small><span class="small">{{ $component->compatible_with }}</span></div>@endif
                        <div class="col-6"><small class="text-muted d-block">Unit Price</small><span>${{ number_format($component->unit_price, 2) }}</span></div>
                        @if($component->purchase_date)<div class="col-6"><small class="text-muted d-block">Purchase Date</small><span>{{ $component->purchase_date->format('M d, Y') }}</span></div>@endif
                        @if($component->warranty_expiry)<div class="col-6"><small class="text-muted d-block">Warranty Expiry</small><span>{{ $component->warranty_expiry->format('M d, Y') }}</span></div>@endif
                    </div>
                    @if($component->specification)
                        <div class="mt-2 pt-2 border-top"><small class="text-muted d-block">Specification</small><p class="mb-0 small">{{ $component->specification }}</p></div>
                    @endif
                    @if($component->description)
                        <div class="mt-2 pt-2 border-top"><small class="text-muted d-block">Description</small><p class="mb-0 small">{{ $component->description }}</p></div>
                    @endif
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-boxes me-2 text-primary"></i>Stock Overview</h6>
                    @php $pct = $component->total_quantity > 0 ? min(100, ($component->available_quantity / $component->total_quantity) * 100) : 0; @endphp
                    <div class="d-flex justify-content-between mb-1">
                        <small class="text-muted">Available</small>
                        <strong class="text-{{ $sc }}">{{ $component->available_quantity }}</strong>
                    </div>
                    <div class="progress mb-3" style="height:5px;">
                        <div class="progress-bar bg-{{ $sc }}" style="width:{{ $pct }}%"></div>
                    </div>
                    <div class="row g-2 text-center">
                        <div class="col-4"><small class="text-muted d-block">Total</small><strong>{{ $component->total_quantity }}</strong></div>
                        <div class="col-4"><small class="text-muted d-block">Installed</small><strong class="text-primary">{{ $component->installed_quantity }}</strong></div>
                        <div class="col-4"><small class="text-muted d-block">Available</small><strong class="text-{{ $sc }}">{{ $component->available_quantity }}</strong></div>
                        <div class="col-4"><small class="text-muted d-block">Damaged</small><strong class="text-warning">{{ $component->damaged_quantity }}</strong></div>
                        <div class="col-4"><small class="text-muted d-block">Lost</small><strong class="text-danger">{{ $component->lost_quantity }}</strong></div>
                        <div class="col-4"><small class="text-muted d-block">Min Stock</small><strong>{{ $component->min_stock_level }}</strong></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Tabs --}}
        <div class="col-lg-8">

            {{-- Custom Fields --}}
            @if(isset($customFields) && $customFields->count() && $customFieldValues->count())
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="fw-semibold border-bottom pb-2 mb-3"><i class="bi bi-input-cursor-text me-2 text-primary"></i>Custom Fields</h6>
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

            {{-- Tabbed Section --}}
            <div class="card">
                <div class="card-header p-0 border-bottom">
                    <ul class="nav nav-tabs border-0" id="componentTabs">
                        @if($component->is_serialized)
                            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-units"><i class="bi bi-list-ul me-1"></i>Units <span class="badge bg-info ms-1">{{ $component->units->count() }}</span></a></li>
                            <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-installations"><i class="bi bi-download me-1"></i>Installations <span class="badge bg-primary ms-1">{{ $component->installations->count() }}</span></a></li>
                        @else
                            <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tab-installations"><i class="bi bi-download me-1"></i>Installations <span class="badge bg-primary ms-1">{{ $component->installations->count() }}</span></a></li>
                        @endif
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tab-movements"><i class="bi bi-arrow-left-right me-1"></i>Stock Movements <span class="badge bg-secondary ms-1">{{ $component->stockMovements->count() }}</span></a></li>
                    </ul>
                </div>
                <div class="tab-content">

                    {{-- Units Tab (serialized only) --}}
                    @if($component->is_serialized)
                    <div class="tab-pane fade show active" id="tab-units">
                        @if(auth()->user()->hasPermission('components.create'))
                            <div class="p-3">
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addUnitModal"><i class="bi bi-plus me-1"></i>Add Unit</button>
                            </div>
                        @endif
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="bg-light"><tr><th>#</th><th>Serial Number</th><th>Asset Tag</th><th>Status</th><th>Installed In</th><th>Condition</th></tr></thead>
                                <tbody>
                                    @forelse($component->units as $unit)
                                        <tr>
                                            <td>{{ $unit->id }}</td>
                                            <td><span class="font-monospace">{{ $unit->serial_number ?? '-' }}</span></td>
                                            <td>{{ $unit->asset_tag ?? '-' }}</td>
                                            <td><span class="badge bg-{{ $unit->status_badge }}">{{ ucfirst($unit->status) }}</span></td>
                                            <td>
                                                @if($unit->installedInAsset)
                                                    <a href="{{ route('assets.show', $unit->installedInAsset) }}" class="text-decoration-none">{{ $unit->installedInAsset->name }} ({{ $unit->installedInAsset->asset_code }})</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $unit->condition ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center py-4 text-muted">No units</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif

                    {{-- Installations Tab --}}
                    <div class="tab-pane fade {{ !$component->is_serialized ? 'show active' : '' }}" id="tab-installations">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="bg-light"><tr><th>Date</th><th>Action</th><th>Asset</th><th>Qty</th><th>Replacement</th><th>By</th><th>Notes</th></tr></thead>
                                <tbody>
                                    @forelse($component->installations as $inst)
                                        <tr>
                                            <td class="text-nowrap">{{ $inst->performed_at->format('M d, Y H:i') }}</td>
                                            <td><span class="badge bg-{{ $inst->action_badge }}">{{ ucfirst($inst->action) }}</span></td>
                                            <td>
                                                @if($inst->asset)
                                                    <a href="{{ route('assets.show', $inst->asset) }}" class="text-decoration-none">{{ $inst->asset->name }}</a>
                                                @else - @endif
                                            </td>
                                            <td>{{ $inst->quantity }}</td>
                                            <td>
                                                @if($inst->replacedByComponent)
                                                    <a href="{{ route('components.show', $inst->replacedByComponent) }}" class="text-decoration-none">{{ $inst->replacedByComponent->name }}</a>
                                                @else - @endif
                                            </td>
                                            <td><small>{{ $inst->performedByUser?->name ?? '-' }}</small></td>
                                            <td><small>{{ Str::limit($inst->notes, 30) ?? '-' }}</small></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="7" class="text-center py-4 text-muted">No installations</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Stock Movements Tab --}}
                    <div class="tab-pane fade" id="tab-movements">
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead class="bg-light"><tr><th>Date</th><th>Type</th><th>Qty</th><th>Before</th><th>After</th><th>Asset</th><th>By</th><th>Reason</th></tr></thead>
                                <tbody>
                                    @forelse($component->stockMovements->take(50) as $mv)
                                        <tr>
                                            <td class="text-nowrap">{{ $mv->created_at->format('M d, Y H:i') }}</td>
                                            <td><span class="badge bg-{{ $mv->type_badge }}">{{ $mv->type_label }}</span></td>
                                            <td class="{{ $mv->quantity >= 0 ? 'text-success' : 'text-danger' }}">{{ $mv->quantity >= 0 ? '+' : '' }}{{ $mv->quantity }}</td>
                                            <td>{{ $mv->stock_before }}</td>
                                            <td>{{ $mv->stock_after }}</td>
                                            <td>
                                                @if($mv->asset)
                                                    <a href="{{ route('assets.show', $mv->asset) }}" class="text-decoration-none small">{{ $mv->asset->name }}</a>
                                                @else - @endif
                                            </td>
                                            <td><small>{{ $mv->performedBy?->name ?? '-' }}</small></td>
                                            <td><small>{{ Str::limit($mv->reason, 30) ?? '-' }}</small></td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="8" class="text-center py-4 text-muted">No movements</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    @if($component->notes)
        <div class="card mt-3"><div class="card-body">
            <h6 class="fw-semibold mb-2"><i class="bi bi-sticky me-2 text-primary"></i>Notes</h6>
            <p class="mb-0 small">{{ $component->notes }}</p>
        </div></div>
    @endif

    {{-- ═══ MODALS ═══ --}}

    {{-- Stock In Modal --}}
    <div class="modal fade" id="stockInModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-box-arrow-in-down me-2"></i>Add Stock</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('components.stock-in', $component) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" min="1" value="1" required></div>
                <div class="mb-3"><label class="form-label">Reason / Reference</label>
                    <input type="text" name="reason" class="form-control" placeholder="e.g. Purchase order #123"></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Add Stock</button></div>
        </form>
    </div></div></div>

    {{-- Adjust Modal --}}
    <div class="modal fade" id="adjustModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-sliders me-2"></i>Stock Adjustment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('components.stock-adjust', $component) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Adjustment Type <span class="text-danger">*</span></label>
                    <select name="adjustment_type" class="form-select" required>
                        @unless($component->is_serialized)
                        <option value="correction_add">Correction — Add</option>
                        @endunless
                        <option value="correction_remove">Correction — Remove</option>
                        <option value="damaged">Mark as Damaged</option>
                        <option value="lost">Mark as Lost</option>
                    </select></div>
                @if($component->is_serialized)
                <div class="mb-3"><label class="form-label">Unit <span class="text-danger">*</span></label>
                    <select name="component_unit_id" class="form-select" required>
                        <option value="">Select Unit</option>
                        @foreach($component->units->where('status', 'available') as $unit)
                        <option value="{{ $unit->id }}">{{ $unit->serial_number ?: $unit->asset_tag ?: 'Unit #'.$unit->id }}</option>
                        @endforeach
                    </select></div>
                @endif
                <div class="mb-3"><label class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="quantity" class="form-control" min="1" value="1" @if($component->is_serialized) max="1" readonly @endif required></div>
                <div class="mb-3"><label class="form-label">Reason</label>
                    <input type="text" name="reason" class="form-control"></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning">Adjust</button></div>
        </form>
    </div></div></div>

    {{-- Install Modal --}}
    <div class="modal fade" id="installModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-download me-2"></i>Install Component</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('components.install', $component) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Target Asset <span class="text-danger">*</span></label>
                    <select name="asset_id" id="installAssetId" class="form-select" required>
                        <option value="">Select Asset</option>
                        @foreach($assets as $a)
                            <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->asset_code }})</option>
                        @endforeach
                    </select></div>
                @if($component->is_serialized)
                    <div class="mb-3"><label class="form-label">Unit <span class="text-danger">*</span></label>
                        <select name="component_unit_id" class="form-select" required>
                            <option value="">Select Unit</option>
                            @foreach($component->availableUnits as $u)
                                <option value="{{ $u->id }}">{{ $u->serial_number ?? 'Unit #' . $u->id }} {{ $u->asset_tag ? '(' . $u->asset_tag . ')' : '' }}</option>
                            @endforeach
                        </select></div>
                @else
                    <div class="mb-3"><label class="form-label">Quantity <span class="text-danger">*</span></label>
                        <input type="number" name="quantity" class="form-control" min="1" max="{{ $component->available_quantity }}" value="1" required>
                        <div class="form-text">Available: {{ $component->available_quantity }}</div></div>
                @endif
                <div class="mb-3"><label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Install</button></div>
        </form>
    </div></div></div>

    {{-- Add Unit Modal (serialized) --}}
    @if($component->is_serialized)
    <div class="modal fade" id="addUnitModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Add Unit</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form action="{{ route('components.add-unit', $component) }}" method="POST">@csrf
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Serial Number</label>
                    <input type="text" name="serial_number" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Asset Tag</label>
                    <input type="text" name="asset_tag" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Condition</label>
                    <input type="text" name="condition" class="form-control" placeholder="e.g. New, Refurbished"></div>
                <div class="mb-3"><label class="form-label">Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer border-0"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Add Unit</button></div>
        </form>
    </div></div></div>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const installAssetSelect = document.getElementById('installAssetId');

        if (window.TomSelect && installAssetSelect) {
            new TomSelect(installAssetSelect, {
                create: false,
                allowEmptyOption: true,
                maxOptions: 500,
                searchField: ['text'],
                sortField: { field: 'text', direction: 'asc' },
                placeholder: '-- Search asset --',
            });
        }
    });
    </script>

@endsection
