@extends('layouts.app')
@section('title', 'Create Request')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Create Request</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('item-requests.my-requests') }}">My Requests</a></li>
                    <li class="breadcrumb-item active">Create</li>
                </ol>
            </nav>
        </div>
    </div>

    <form method="POST" action="{{ route('item-requests.store') }}" enctype="multipart/form-data" id="requestForm">
        @csrf

        {{-- Request Information --}}
        <div class="card mb-3">
            <div class="card-body p-4">
                <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-info-circle me-2 text-primary"></i>Request Information</h6>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Request Type <span class="text-danger">*</span></label>
                        <select name="request_type" id="requestType" class="form-select @error('request_type') is-invalid @enderror" required>
                            <option value="">Select Type</option>
                            <option value="asset" {{ old('request_type') === 'asset' ? 'selected' : '' }}>Asset</option>
                            <option value="accessory" {{ old('request_type') === 'accessory' ? 'selected' : '' }}>Accessory</option>
                            <option value="consumable" {{ old('request_type') === 'consumable' ? 'selected' : '' }}>Consumable</option>
                            <option value="component" {{ old('request_type') === 'component' ? 'selected' : '' }}>Component</option>
                        </select>
                        @error('request_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>Low</option>
                            <option value="medium" {{ old('priority', 'medium') === 'medium' ? 'selected' : '' }}>Medium</option>
                            <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>High</option>
                            <option value="urgent" {{ old('priority') === 'urgent' ? 'selected' : '' }}>Urgent</option>
                        </select>
                        @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Needed By Date</label>
                        <input type="date" name="needed_by_date" class="form-control @error('needed_by_date') is-invalid @enderror" value="{{ old('needed_by_date') }}">
                        @error('needed_by_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <select name="location_id" class="form-select">
                            <option value="">Select Location</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('location_id') == $loc->id ? 'selected' : '' }}>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Purpose</label>
                        <textarea name="purpose" class="form-control" rows="2" placeholder="Brief purpose for this request">{{ old('purpose') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Justification</label>
                        <textarea name="justification" class="form-control" rows="2" placeholder="Business justification">{{ old('justification') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Additional notes">{{ old('notes') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Attachment</label>
                        <input type="file" name="attachment" class="form-control">
                        <div class="form-text">Optional. Max 5MB.</div>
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

                <div id="itemsContainer">
                    {{-- Item rows will be added here by JS --}}
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('item-requests.my-requests') }}" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" name="status" value="draft" class="btn btn-secondary">
                <i class="bi bi-file-earmark me-1"></i>Save as Draft
            </button>
            <button type="submit" name="status" value="submitted" class="btn btn-primary">
                <i class="bi bi-send me-1"></i>Submit Request
            </button>
        </div>
    </form>

    {{-- Item Row Template --}}
    <template id="itemRowTemplate">
        <div class="item-row border rounded p-3 mb-3 bg-light" data-index="__INDEX__">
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
                    <input type="number" name="items[__INDEX__][quantity]" class="form-control" value="1" min="1" required>
                </div>
                <div class="col-md-7">
                    <label class="form-label">Specification Notes</label>
                    <input type="text" name="items[__INDEX__][specification_notes]" class="form-control" placeholder="Any specific requirements...">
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

        function addItemRow() {
            const html = template.innerHTML.replace(/__INDEX__/g, itemIndex);
            const div = document.createElement('div');
            div.innerHTML = html;
            const row = div.firstElementChild;
            container.appendChild(row);

            // Set item type from request type and load options
            const typeSelect = row.querySelector('.item-type-select');
            if (reqType.value) {
                typeSelect.value = reqType.value;
                loadOptions(row);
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

            itemIndex++;
            renumberItems();
        }

        function renumberItems() {
            container.querySelectorAll('.item-row').forEach(function(row, i) {
                row.querySelector('.item-number').textContent = i + 1;
            });
        }

        function populateSelect(select, items, placeholder) {
            const currentVal = select.value;
            select.innerHTML = '<option value="">' + placeholder + '</option>';
            items.forEach(function(item) {
                const opt = new Option(item.name, item.id);
                select.add(opt);
            });
            // Restore previous selection if still valid
            if (currentVal) {
                select.value = currentVal;
                if (!select.value) select.selectedIndex = 0;
            }
        }

        function loadOptions(row) {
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
                    populateSelect(catSelect, data.categories, 'Any Category');
                    populateSelect(brandSelect, data.brands, 'Any Brand');
                    if (type === 'asset') {
                        populateSelect(modelSelect, data.models, 'Any Model');
                    } else {
                        modelSelect.innerHTML = '<option value="">N/A</option>';
                    }
                    // Also load specific items
                    loadSpecificItems(row);
                });
        }

        function loadSpecificItems(row) {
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
                        specific.add(new Option(label, item.id));
                    });
                });
        }

        function wireItemLoading(row) {
            const typeSelect  = row.querySelector('.item-type-select');
            const catSelect   = row.querySelector('.item-category');
            const brandSelect = row.querySelector('.item-brand');

            typeSelect.addEventListener('change', function() {
                loadOptions(row);
            });

            catSelect.addEventListener('change', function() {
                loadSpecificItems(row);
            });

            brandSelect.addEventListener('change', function() {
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

        addBtn.addEventListener('click', addItemRow);

        // Add initial row
        addItemRow();
    });
    </script>

@endsection
