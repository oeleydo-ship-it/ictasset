@extends('layouts.app')
@section('title', 'Request ' . $itemRequest->request_number)
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $itemRequest->request_number }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    @if(auth()->user()->hasPermission('requests.view_all'))
                        <li class="breadcrumb-item"><a href="{{ route('item-requests.index') }}">Requests</a></li>
                    @elseif(auth()->user()->hasPermission('requests.approve'))
                        <li class="breadcrumb-item"><a href="{{ route('item-requests.pending') }}">Pending Approval</a></li>
                    @elseif(auth()->user()->hasPermission('requests.fulfill'))
                        <li class="breadcrumb-item"><a href="{{ route('item-requests.fulfillment') }}">Fulfillment Queue</a></li>
                    @else
                        <li class="breadcrumb-item"><a href="{{ route('item-requests.my-requests') }}">My Requests</a></li>
                    @endif
                    <li class="breadcrumb-item active">{{ $itemRequest->request_number }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if($itemRequest->canBeEdited() && ($itemRequest->requested_by === auth()->id() || auth()->user()->hasPermission('requests.view_all')))
                <a href="{{ route('item-requests.edit', $itemRequest) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i>Edit
                </a>
            @endif
            @if($itemRequest->canBeCancelled() && ($itemRequest->requested_by === auth()->id() || auth()->user()->hasPermission('requests.view_all')))
                <form method="POST" action="{{ route('item-requests.cancel', $itemRequest) }}" onsubmit="return confirm('Cancel this request?')">
                    @csrf @method('PATCH')
                    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i>Cancel</button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-3">
        {{-- Left Column: Details & Items --}}
        <div class="col-lg-8">
            {{-- Request Details Card --}}
            <div class="card mb-3">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h6 class="fw-semibold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>Request Details</h6>
                        <div class="d-flex gap-2">
                            <span class="badge bg-{{ $itemRequest->priority_badge }}">{{ $itemRequest->priority_label }}</span>
                            <span class="badge bg-{{ $itemRequest->status_badge }}">{{ $itemRequest->status_label }}</span>
                        </div>
                    </div>

                    <div class="row g-3" style="font-size:13px;">
                        <div class="col-md-6">
                            <div class="mb-2"><strong>Requester:</strong> {{ $itemRequest->requester?->name ?? '—' }}</div>
                            <div class="mb-2"><strong>Request Type:</strong> {{ ucfirst($itemRequest->request_type) }}</div>
                            <div class="mb-2"><strong>Department:</strong> {{ $itemRequest->department?->name ?? '—' }}</div>
                            <div class="mb-2"><strong>Location:</strong> {{ $itemRequest->location?->name ?? '—' }}</div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-2"><strong>Needed By:</strong>
                                @if($itemRequest->needed_by_date)
                                    <span class="{{ $itemRequest->needed_by_date->isPast() && !in_array($itemRequest->status, ['fulfilled','rejected','cancelled']) ? 'text-danger fw-semibold' : '' }}">
                                        {{ $itemRequest->needed_by_date->format('M d, Y') }}
                                    </span>
                                @else
                                    —
                                @endif
                            </div>
                            <div class="mb-2"><strong>Created:</strong> {{ $itemRequest->created_at->format('M d, Y H:i') }}</div>
                            @if($itemRequest->approved_at)
                                <div class="mb-2"><strong>Approved By:</strong> {{ $itemRequest->approver?->name ?? '—' }} on {{ $itemRequest->approved_at->format('M d, Y') }}</div>
                            @endif
                            @if($itemRequest->fulfilled_at)
                                <div class="mb-2"><strong>Fulfilled By:</strong> {{ $itemRequest->fulfiller?->name ?? '—' }} on {{ $itemRequest->fulfilled_at->format('M d, Y') }}</div>
                            @endif
                        </div>
                        @if($itemRequest->purpose)
                            <div class="col-12"><strong>Purpose:</strong> {{ $itemRequest->purpose }}</div>
                        @endif
                        @if($itemRequest->justification)
                            <div class="col-12"><strong>Justification:</strong> {{ $itemRequest->justification }}</div>
                        @endif
                        @if($itemRequest->notes)
                            <div class="col-12"><strong>Notes:</strong> {{ $itemRequest->notes }}</div>
                        @endif
                        @if($itemRequest->rejection_reason)
                            <div class="col-12">
                                <div class="alert alert-danger py-2 mb-0 small">
                                    <strong><i class="bi bi-x-circle me-1"></i>Rejection Reason:</strong> {{ $itemRequest->rejection_reason }}
                                </div>
                            </div>
                        @endif
                        @if($itemRequest->attachment)
                            <div class="col-12"><strong>Attachment:</strong> <a href="{{ Storage::disk('public')->url($itemRequest->attachment) }}" target="_blank"><i class="bi bi-paperclip me-1"></i>View File</a></div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Requested Items --}}
            <div class="card mb-3">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-list-check me-2 text-primary"></i>Requested Items ({{ $itemRequest->items->count() }})</h6>

                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Type</th>
                                    <th>Item</th>
                                    <th class="text-center">Requested</th>
                                    <th class="text-center">Approved</th>
                                    <th class="text-center">Fulfilled</th>
                                    <th>Status</th>
                                    <th>Spec Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($itemRequest->items as $i => $item)
                                    <tr>
                                        <td>{{ $i + 1 }}</td>
                                        <td><span class="badge text-bg-light border text-secondary" style="font-size:11px;">{{ ucfirst($item->item_type) }}</span></td>
                                        <td>
                                            <div class="fw-medium" style="font-size:13px;">{{ $item->item_name }}</div>
                                            @if($item->category) <small class="text-muted">{{ $item->category->name }}</small> @endif
                                        </td>
                                        <td class="text-center">{{ $item->quantity }}</td>
                                        <td class="text-center">
                                            @if($item->approved_quantity > 0)
                                                <span class="text-success fw-semibold">{{ $item->approved_quantity }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($item->fulfilled_quantity > 0)
                                                <span class="text-info fw-semibold">{{ $item->fulfilled_quantity }}</span>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td><span class="badge bg-{{ $item->status_badge }}">{{ $item->status_label }}</span></td>
                                        <td style="font-size:12px;">{{ $item->specification_notes ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Approval Form (Staff only, when request is pending) --}}
            @if($isStaff && $itemRequest->canBeApproved() && auth()->user()->hasPermission('requests.approve'))
                <div class="card mb-3 border-warning">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2 text-warning"><i class="bi bi-shield-check me-2"></i>Approval Decision</h6>

                        <form method="POST" action="{{ route('item-requests.approve', $itemRequest) }}" id="approvalForm">
                            @csrf
                            <p class="text-muted small mb-3">Set the approved quantity for each item. Set to 0 to reject an item.</p>

                            <div class="table-responsive mb-3">
                                <table class="table table-sm">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Item</th>
                                            <th class="text-center">Requested</th>
                                            <th style="width:150px;">Approve Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($itemRequest->items as $item)
                                            <tr>
                                                <td>{{ $item->item_name }}</td>
                                                <td class="text-center">{{ $item->quantity }}</td>
                                                <td>
                                                    <input type="number" name="approved_quantities[{{ $item->id }}]"
                                                        class="form-control form-control-sm" value="{{ $item->quantity }}"
                                                        min="0" max="{{ $item->quantity }}">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Approval Notes</label>
                                <textarea name="approval_notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success"><i class="bi bi-check-circle me-1"></i>Approve</button>
                                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="bi bi-x-circle me-1"></i>Reject
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Reject Modal --}}
                <div class="modal fade" id="rejectModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('item-requests.reject', $itemRequest) }}">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Reject Request</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Rejection Reason <span class="text-danger">*</span></label>
                                        <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Please provide a reason for rejection..."></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer border-0">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">Reject Request</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Fulfillment Form (Staff only, when approved) --}}
            @if($isStaff && $itemRequest->canBeFulfilled() && auth()->user()->hasPermission('requests.fulfill'))
                <div class="card mb-3 border-info">
                    <div class="card-body p-4">
                        <h6 class="fw-semibold mb-3 border-bottom pb-2 text-info"><i class="bi bi-box-seam me-2"></i>Fulfill Items</h6>

                        <form method="POST" action="{{ route('item-requests.fulfill', $itemRequest) }}">
                            @csrf
                            <p class="text-muted small mb-3">Search and select inventory items to fulfill. Items are filtered to match the requested category, brand, and model.</p>

                            @php $hasFulfillableInventory = false; @endphp
                            @foreach($itemRequest->items as $item)
                                @if(in_array($item->status, ['approved', 'partially_fulfilled']) && $item->remaining_to_fulfill > 0)
                                    @if(isset($inventory[$item->id]) && $inventory[$item->id]->count() > 0)
                                        @php $hasFulfillableInventory = true; @endphp
                                    @endif
                                    <div class="border rounded p-3 mb-3 bg-light">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <strong>{{ $item->item_name }}</strong>
                                                <span class="badge text-bg-light border text-secondary ms-1" style="font-size:10px;">{{ ucfirst($item->item_type) }}</span>
                                            </div>
                                            <small class="text-muted">
                                                Approved: {{ $item->approved_quantity }} | Fulfilled: {{ $item->fulfilled_quantity }} | Remaining: <strong class="text-danger">{{ $item->remaining_to_fulfill }}</strong>
                                            </small>
                                        </div>

                                        @if(isset($inventory[$item->id]) && $inventory[$item->id]->count() > 0)
                                            <div class="row g-2">
                                                <div class="col-md-5">
                                                    <label class="form-label small">Select {{ ucfirst($item->item_type) }}
                                                        <span class="text-muted">({{ $inventory[$item->id]->count() }} available)</span>
                                                    </label>
                                                    <select name="fulfill[{{ $item->id }}][item_id]" class="form-select form-select-sm fulfill-item-select" id="fulfillSelect_{{ $item->id }}" data-item-type="{{ $item->item_type }}">
                                                        <option value="">Search {{ strtolower($item->item_type) }}s...</option>
                                                        @foreach($inventory[$item->id] as $inv)
                                                            <option value="{{ $inv->id }}"
                                                                {{ $item->item_id == $inv->id ? 'selected' : '' }}
                                                                data-name="{{ $inv->name }}"
                                                                data-tracking="{{ $inv->tracking_type ?? 'quantity_only' }}"
                                                                data-code="{{ $inv->asset_code ?? $inv->sku ?? '' }}"
                                                                data-avail="{{ $inv->available_quantity ?? '' }}"
                                                                data-location="{{ $inv->location?->name ?? '' }}"
                                                                data-category="{{ $inv->category?->name ?? '' }}">
                                                                {{ $inv->name }}
                                                                @if(!empty($inv->asset_code)) — {{ $inv->asset_code }} @elseif(!empty($inv->sku)) — {{ $inv->sku }} @endif
                                                                @if(isset($inv->available_quantity)) [Avail: {{ $inv->available_quantity }}] @endif
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-2">
                                                    <label class="form-label small">Qty</label>
                                                    <input type="number" name="fulfill[{{ $item->id }}][quantity]" id="fulfillQty_{{ $item->id }}" class="form-control form-control-sm"
                                                        value="{{ $item->item_id ? ($item->item_type === 'asset' ? 1 : $item->remaining_to_fulfill) : 0 }}"
                                                        min="0" max="{{ $item->item_type === 'asset' ? 1 : $item->remaining_to_fulfill }}"
                                                        {{ $item->item_type === 'asset' ? 'readonly' : '' }}>
                                                </div>
                                                @if($item->item_type === 'component')
                                                    <div class="col-md-3">
                                                        <label class="form-label small">Install in Asset</label><div class="form-text">Required for serialized components.</div>
                                                        <select name="fulfill[{{ $item->id }}][asset_id]" class="form-select form-select-sm fulfill-asset-select" id="fulfillAsset_{{ $item->id }}">
                                                            <option value="">No asset (stock only)</option>
                                                            @foreach($installationAssets as $a)
                                                                <option value="{{ $a->id }}">{{ $a->name }} ({{ $a->asset_code }})</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                @endif
                                                @if(in_array($item->item_type, ['accessory', 'component']))
                                                <div class="col-md-5 fulfill-units-container" hidden>
                                                    <label class="form-label small" for="fulfillUnits_{{ $item->id }}">Select serialized units</label>
                                                    <select name="fulfill[{{ $item->id }}][unit_ids][]" id="fulfillUnits_{{ $item->id }}" class="form-select form-select-sm fulfill-unit-select" multiple
                                                        data-inventory-select="fulfillSelect_{{ $item->id }}" data-quantity-input="fulfillQty_{{ $item->id }}">
                                                        @foreach($inventory[$item->id] as $inv)
                                                            @if($inv->is_serialized)
                                                                @foreach($inv->availableUnits as $unit)
                                                                <option value="{{ $unit->id }}" data-inventory-id="{{ $inv->id }}">{{ $unit->serial_number ?: $unit->asset_tag ?: 'Unit #'.$unit->id }}</option>
                                                                @endforeach
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text">Select the units to issue. Quantity follows your selection.</div>
                                                </div>
                                                @endif
                                                <div class="col-md-2">
                                                    <label class="form-label small">Notes</label>
                                                    <input type="text" name="fulfill[{{ $item->id }}][notes]" class="form-control form-control-sm" placeholder="Optional">
                                                </div>
                                            </div>
                                        @else
                                            <div class="alert alert-warning py-2 mb-0 small">
                                                <i class="bi bi-exclamation-triangle me-1"></i>No matching {{ strtolower($item->item_type) }}s available in inventory for the requested specifications.
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach

                            @if($hasFulfillableInventory)
                                <button type="submit" class="btn btn-info"><i class="bi bi-check2-all me-1"></i>Process Fulfillment</button>
                            @else
                                <div class="alert alert-secondary py-2 mb-0 small">
                                    <i class="bi bi-info-circle me-1"></i>No inventory is currently available to fulfill these items. Add or free stock before processing fulfillment.
                                </div>
                            @endif
                        </form>
                    </div>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    // Initialize Tom Select on all fulfillment item dropdowns
                    document.querySelectorAll('.fulfill-item-select').forEach(function(el) {
                        const quantity = el.closest('.row').querySelector('input[name$="[quantity]"]');
                        el.addEventListener('change', function() {
                            quantity.value = !el.value ? 0 : el.dataset.itemType === 'asset' ? 1
                                : Math.min(Number(quantity.max), Number(el.selectedOptions[0]?.dataset.avail || quantity.max));
                        });
                        new TomSelect(el, {
                            placeholder: el.options[0] ? el.options[0].text : 'Search items...',
                            allowEmptyOption: true,
                            render: {
                                option: function(data, escape) {
                                    const name  = escape(data.$option?.dataset?.name || data.text);
                                    const code  = data.$option?.dataset?.code || '';
                                    const avail = data.$option?.dataset?.avail || '';
                                    const loc   = data.$option?.dataset?.location || '';
                                    const cat   = data.$option?.dataset?.category || '';

                                    let html = '<div class="py-1">';
                                    html += '<div class="fw-medium">' + name;
                                    if (code) html += ' <span class="text-muted">(' + escape(code) + ')</span>';
                                    html += '</div>';
                                    let details = [];
                                    if (avail) details.push('Available: <strong>' + escape(avail) + '</strong>');
                                    if (cat)   details.push(escape(cat));
                                    if (loc)   details.push('<i class="bi bi-geo-alt"></i> ' + escape(loc));
                                    if (details.length) html += '<div class="text-muted" style="font-size:11px;">' + details.join(' &middot; ') + '</div>';
                                    html += '</div>';
                                    return html;
                                },
                                item: function(data, escape) {
                                    const name = escape(data.$option?.dataset?.name || data.text);
                                    const code = data.$option?.dataset?.code || '';
                                    let label = name;
                                    if (code) label += ' (' + escape(code) + ')';
                                    return '<div>' + label + '</div>';
                                }
                            }
                        });
                    });

                    document.querySelectorAll('.fulfill-unit-select').forEach(function(units) {
                        const inventory = document.getElementById(units.dataset.inventorySelect);
                        const quantity = document.getElementById(units.dataset.quantityInput);
                        function syncUnits() {
                            const serialized = inventory.selectedOptions[0]?.dataset.tracking === 'serialized';
                            units.closest('.fulfill-units-container').hidden = !serialized;
                            units.disabled = !serialized;
                            Array.from(units.options).forEach(function(option) {
                                option.disabled = !serialized || option.dataset.inventoryId !== inventory.value;
                                option.hidden = option.disabled;
                                if (option.disabled) option.selected = false;
                            });
                            quantity.readOnly = serialized;
                            if (serialized) quantity.value = units.selectedOptions.length;
                        }
                        inventory.addEventListener('change', syncUnits);
                        units.addEventListener('change', function() { quantity.value = units.selectedOptions.length; });
                        syncUnits();
                    });

                    // Initialize Tom Select on component asset dropdowns
                    document.querySelectorAll('.fulfill-asset-select').forEach(function(el) {
                        new TomSelect(el, {
                            placeholder: 'Search asset...',
                            allowEmptyOption: true,
                        });
                    });
                });
                </script>
            @endif

            {{-- Comments Section --}}
            <div class="card mb-3">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-chat-dots me-2 text-primary"></i>Comments</h6>

                    {{-- Existing Comments --}}
                    @php
                        $visibleComments = $isStaff
                            ? $itemRequest->comments
                            : $itemRequest->comments->where('is_internal', false);
                    @endphp

                    @forelse($visibleComments as $comment)
                        <div class="d-flex gap-2 mb-3 {{ $comment->is_internal ? 'border-start border-3 border-secondary ps-3' : '' }}">
                            <div class="flex-shrink-0">
                                <div class="rounded-circle bg-{{ $comment->is_internal ? 'secondary' : 'primary' }} d-flex align-items-center justify-content-center text-white" style="width:32px;height:32px;font-size:13px;">
                                    {{ strtoupper(substr($comment->user?->name ?? '?', 0, 1)) }}
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center gap-2">
                                    <strong style="font-size:13px;">{{ $comment->user?->name ?? 'Unknown' }}</strong>
                                    @if($comment->is_internal)
                                        <span class="badge bg-secondary" style="font-size:10px;">Internal</span>
                                    @endif
                                    <small class="text-muted">{{ $comment->created_at->diffForHumans() }}</small>
                                </div>
                                <p class="mb-0 mt-1" style="font-size:13px;">{{ $comment->comment }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-3">No comments yet.</p>
                    @endforelse

                    {{-- Add Comment Form --}}
                    @if(!in_array($itemRequest->status, ['cancelled']))
                        <form method="POST" action="{{ route('item-requests.comment', $itemRequest) }}" class="border-top pt-3 mt-2">
                            @csrf
                            <div class="mb-2">
                                <textarea name="comment" class="form-control form-control-sm" rows="2" required placeholder="Add a comment..."></textarea>
                            </div>
                            <div class="d-flex justify-content-between align-items-center">
                                @if($isStaff)
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="is_internal" value="1" id="internalCheck">
                                        <label class="form-check-label small text-muted" for="internalCheck">Internal note (only visible to staff)</label>
                                    </div>
                                @else
                                    <div></div>
                                @endif
                                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-send me-1"></i>Post Comment</button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Right Column: Timeline --}}
        <div class="col-lg-4">
            <div class="card">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-clock-history me-2 text-primary"></i>Timeline</h6>

                    <div class="position-relative" style="padding-left:24px;">
                        @foreach($timeline as $event)
                            <div class="mb-3 position-relative">
                                <div class="position-absolute" style="left:-24px;top:2px;">
                                    <div class="rounded-circle bg-{{ $event['color'] }} d-flex align-items-center justify-content-center" style="width:20px;height:20px;">
                                        <i class="bi {{ $event['icon'] }} text-white" style="font-size:10px;"></i>
                                    </div>
                                </div>
                                @if(!$loop->last)
                                    <div class="position-absolute bg-light" style="left:-15px;top:22px;width:2px;height:calc(100% + 4px);"></div>
                                @endif
                                <div>
                                    <div class="fw-semibold" style="font-size:13px;">{{ $event['title'] }}</div>
                                    <small class="text-muted d-block">{{ $event['user'] }} &bull; {{ $event['time']->format('M d, Y H:i') }}</small>
                                    @if($event['note'])
                                        <p class="text-muted small mb-0 mt-1">{{ Str::limit($event['note'], 150) }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
