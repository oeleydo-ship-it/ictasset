@extends('layouts.app')
@section('title', 'Edit Request')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Edit Request: {{ $itemRequest->request_number }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('item-requests.my-requests') }}">My Requests</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    <form method="POST" action="{{ route('item-requests.update', $itemRequest) }}" enctype="multipart/form-data" id="requestForm">
        @csrf @method('PUT')

        {{-- Request Information --}}
        <div class="card mb-3">
            <div class="card-body p-4">
                <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Request Information</h6>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Request Type <span class="text-danger">*</span></label>
                        <select name="request_type" id="requestType" class="form-select @error('request_type') is-invalid @enderror" required>
                            <option value="">Select Type</option>
                            @foreach(['asset','accessory','consumable','component'] as $t)
                                <option value="{{ $t }}" {{ old('request_type', $itemRequest->request_type) === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                        @error('request_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            @foreach(['low','medium','high','urgent'] as $p)
                                <option value="{{ $p }}" {{ old('priority', $itemRequest->priority) === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                        @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Needed By Date</label>
                        <input type="date" name="needed_by_date" class="form-control @error('needed_by_date') is-invalid @enderror" value="{{ old('needed_by_date', $itemRequest->needed_by_date?->format('Y-m-d')) }}">
                        @error('needed_by_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id', $itemRequest->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <select name="location_id" class="form-select">
                            <option value="">Select Location</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('location_id', $itemRequest->location_id) == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Purpose</label>
                        <textarea name="purpose" class="form-control" rows="2">{{ old('purpose', $itemRequest->purpose) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Justification</label>
                        <textarea name="justification" class="form-control" rows="2">{{ old('justification', $itemRequest->justification) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $itemRequest->notes) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Attachment</label>
                        @if($itemRequest->attachment)
                            <div class="mb-1"><small class="text-muted">Current: <a href="{{ Storage::disk('public')->url($itemRequest->attachment) }}" target="_blank">View</a></small></div>
                        @endif
                        <input type="file" name="attachment" class="form-control">
                        <div class="form-text">Upload to replace current. Max 5MB.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Requested Items --}}
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                    <h6 class="fw-semibold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Requested Items</h6>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">
                        <i class="bi bi-plus-lg me-1"></i>Add Item
                    </button>
                </div>

                @error('items') <div class="alert alert-danger py-2 small">{{ $message }}</div> @enderror
                @foreach($errors->get('items.*') as $messages)
                    @foreach($messages as $message)
                        <div class="alert alert-danger py-2 small">{{ $message }}</div>
                    @endforeach
                @endforeach

                <div id="itemsContainer">
                    {{-- Existing items will be pre-loaded by JS --}}
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('item-requests.show', $itemRequest) }}" class="btn btn-outline-secondary">Cancel</a>
            @if($itemRequest->status === 'draft')
                <button type="submit" name="status" value="draft" class="btn btn-secondary">
                    <i class="bi bi-file-earmark me-1"></i>Save Draft
                </button>
            @endif
            <button type="submit" name="status" value="submitted" class="btn btn-primary">
                <i class="bi bi-send me-1"></i>{{ $itemRequest->status === 'draft' ? 'Submit Request' : 'Update Request' }}
            </button>
        </div>
    </form>

    {{-- Item Row Template --}}
    <template id="itemRowTemplate">
        <div class="item-row border rounded p-3 mb-3 bg-light" data-index="__INDEX__">
            <input type="hidden" name="items[__INDEX__][id]" class="item-id-input" value="">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="fw-semibold text-muted" style="font-size:13px;">Item #<span class="item-number">1</span></span>
                <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn" title="Remove item">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Item Type <span class="text-danger">*</span></label>
                    <select name="items[__INDEX__][item_type]" class="form-select item-type-select" required>
                        <option value="">Select Type</option>
                        <option value="asset">Asset</option>
                        <option value="accessory">Accessory</option>
                        <option value="consumable">Consumable</option>
                        <option value="component">Component</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Category</label>
                    <select name="items[__INDEX__][category_id]" class="form-select item-category">
                        <option value="">Select item type first</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Brand</label>
                    <select name="items[__INDEX__][brand_id]" class="form-select item-brand">
                        <option value="">Select item type first</option>
                    </select>
                </div>
                <div class="col-md-3 item-model-col">
                    <label class="form-label">Model</label>
                    <select name="items[__INDEX__][model_id]" class="form-select item-model">
                        <option value="">Select item type first</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Specific Item</label>
                    <select name="items[__INDEX__][item_id]" class="form-select item-specific">
                        <option value="">Not specified</option>
                    </select>
                    <div class="form-text">Optional. Leave blank for any available.</div>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Quantity <span class="text-danger">*</span></label>
                    <input type="number" name="items[__INDEX__][quantity]" class="form-control item-quantity" value="1" min="1" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Specification Notes</label>
                    <input type="text" name="items[__INDEX__][specification_notes]" class="form-control item-spec-notes" placeholder="Any specific requirements...">
                </div>
            </div>
        </div>
    </template>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('itemsContainer');
        const template  = document.getElementById('itemRowTemplate');
        const addBtn    = document.getElementById('addItemBtn');
        const reqType   = document.getElementById('requestType');
        let itemIndex   = 0;

        const optionsUrl = '{{ route("api.request-options-by-type") }}';
        const itemsUrl   = '{{ route("api.request-items-by-type") }}';

        function addItemRow(data) {
            data = data || {};
            const html = template.innerHTML.replace(/__INDEX__/g, itemIndex);
            const div = document.createElement('div');
            div.innerHTML = html;
            const row = div.firstElementChild;
            container.appendChild(row);

            // Pre-fill simple fields
            if (data.id) row.querySelector('.item-id-input').value = data.id;
            if (data.quantity) row.querySelector('.item-quantity').value = data.quantity;
            if (data.specification_notes) row.querySelector('.item-spec-notes').value = data.specification_notes;

            // Set item type
            const typeSelect = row.querySelector('.item-type-select');
            if (data.item_type) {
                typeSelect.value = data.item_type;
            } else if (reqType.value) {
                typeSelect.value = reqType.value;
            }

            // Wire up remove
            row.querySelector('.remove-item-btn').addEventListener('click', function() {
                if (container.children.length > 1) {
                    row.remove();
                    renumberItems();
                }
            });

            // Wire up dynamic loading
            wireItemLoading(row);

            // Load options and pre-select saved values
            if (typeSelect.value) {
                loadOptions(row, {
                    category_id: data.category_id || '',
                    brand_id: data.brand_id || '',
                    model_id: data.model_id || '',
                    item_id: data.item_id || ''
                });
            }

            itemIndex++;
            renumberItems();
        }

        function renumberItems() {
            container.querySelectorAll('.item-row').forEach(function(row, i) {
                row.querySelector('.item-number').textContent = i + 1;
            });
        }

        function populateSelect(select, items, placeholder, preselect) {
            select.innerHTML = '<option value="">' + placeholder + '</option>';
            items.forEach(function(item) {
                const opt = new Option(item.name, item.id);
                if (preselect && String(item.id) === String(preselect)) opt.selected = true;
                select.add(opt);
            });
        }

        function loadOptions(row, preselect) {
            preselect = preselect || {};
            const typeSelect     = row.querySelector('.item-type-select');
            const catSelect      = row.querySelector('.item-category');
            const brandSelect    = row.querySelector('.item-brand');
            const modelSelect    = row.querySelector('.item-model');
            const modelCol       = row.querySelector('.item-model-col');
            const specificSelect = row.querySelector('.item-specific');
            const type = typeSelect.value;

            if (!type) {
                catSelect.innerHTML      = '<option value="">Select item type first</option>';
                brandSelect.innerHTML    = '<option value="">Select item type first</option>';
                modelSelect.innerHTML    = '<option value="">Select item type first</option>';
                specificSelect.innerHTML = '<option value="">Not specified</option>';
                modelCol.style.display = '';
                return;
            }

            // Show/hide model column (only for assets)
            modelCol.style.display = (type === 'asset') ? '' : 'none';

            fetch(optionsUrl + '?type=' + type)
                .then(r => r.json())
                .then(data => {
                    populateSelect(catSelect, data.categories, 'Any Category', preselect.category_id);
                    populateSelect(brandSelect, data.brands, 'Any Brand', preselect.brand_id);
                    if (type === 'asset') {
                        populateSelect(modelSelect, data.models, 'Any Model', preselect.model_id);
                    } else {
                        modelSelect.innerHTML = '<option value="">N/A</option>';
                    }
                    // Load specific items and pre-select
                    loadSpecificItems(row, preselect.item_id);
                });
        }

        function loadSpecificItems(row, preselectId) {
            const type       = row.querySelector('.item-type-select').value;
            const categoryId = row.querySelector('.item-category').value;
            const brandId    = row.querySelector('.item-brand').value;
            const specific   = row.querySelector('.item-specific');

            if (!type) { specific.innerHTML = '<option value="">Not specified</option>'; return; }

            let url = itemsUrl + '?type=' + type;
            if (categoryId) url += '&category_id=' + categoryId;
            if (brandId)    url += '&brand_id=' + brandId;

            fetch(url)
                .then(r => r.json())
                .then(items => {
                    specific.innerHTML = '<option value="">Not specified</option>';
                    items.forEach(function(item) {
                        const label = item.asset_code
                            ? item.name + ' (' + item.asset_code + ')'
                            : item.name + (item.available_quantity !== undefined ? ' (Avail: ' + item.available_quantity + ')' : '');
                        const opt = new Option(label, item.id);
                        if (preselectId && String(item.id) === String(preselectId)) opt.selected = true;
                        specific.add(opt);
                    });
                });
        }

        function refreshModels(row, preselectModelId) {
            const type = row.querySelector('.item-type-select').value;
            const modelSelect = row.querySelector('.item-model');
            if (type !== 'asset' || !modelSelect) return;

            const categoryId = row.querySelector('.item-category').value;
            const brandId = row.querySelector('.item-brand').value;
            let url = optionsUrl + '?type=asset';
            if (categoryId) url += '&category_id=' + encodeURIComponent(categoryId);
            if (brandId) url += '&brand_id=' + encodeURIComponent(brandId);

            fetch(url)
                .then(r => r.json())
                .then(data => populateSelect(modelSelect, data.models || [], 'Any Model', preselectModelId));
        }

        function wireItemLoading(row) {
            row.querySelector('.item-type-select').addEventListener('change', function() {
                loadOptions(row);
            });
            row.querySelector('.item-category').addEventListener('change', function() {
                refreshModels(row);
                loadSpecificItems(row);
            });
            row.querySelector('.item-brand').addEventListener('change', function() {
                refreshModels(row);
                loadSpecificItems(row);
            });
        }

        // Sync request type to all existing item rows
        reqType.addEventListener('change', function() {
            container.querySelectorAll('.item-row').forEach(function(row) {
                row.querySelector('.item-type-select').value = reqType.value;
                loadOptions(row);
            });
        });

        addBtn.addEventListener('click', function() { addItemRow(); });

        // Pre-load existing items
        @php($initialItems = old('items', $itemRequest->items->toArray()))
        const existingItems = @json(is_array($initialItems) ? array_values($initialItems) : []);
        if (existingItems.length > 0) {
            existingItems.forEach(function(item) { addItemRow(item); });
        } else {
            addItemRow();
        }
    });
    </script>

@endsection
