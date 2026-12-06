@extends('layouts.app')
@section('title', 'General Settings')
@section('content')
    <div class="mb-3">
        <h5 class="fw-bold mb-1">General Settings</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Settings</li>
            </ol>
        </nav>
    </div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-4" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ request('tab', 'general') === 'general' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-general">
                <i class="bi bi-gear me-1"></i>General
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request('tab') === 'print-labels' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-print-labels">
                <i class="bi bi-printer me-1"></i>Print Labels
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request('tab') === 'asset-status-labels' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-asset-status-labels">
                <i class="bi bi-tags me-1"></i>Asset Status Labels
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request('tab') === 'custom-fields' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-custom-fields">
                <i class="bi bi-input-cursor-text me-1"></i>Custom Fields
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ request('tab') === 'email' ? 'active' : '' }}" data-bs-toggle="tab" href="#tab-email">
                <i class="bi bi-envelope me-1"></i>Email / SMTP
            </a>
        </li>
    </ul>

    <div class="tab-content">
        {{-- ==================== GENERAL TAB ==================== --}}
        <div class="tab-pane fade {{ request('tab', 'general') === 'general' ? 'show active' : '' }}" id="tab-general">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <div class="row g-4">
                                    <div class="col-12">
                                        <h6 class="fw-semibold mb-3 border-bottom pb-2">Application Information</h6>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Application Name <span class="text-danger">*</span></label>
                                        <input type="text" name="app_name" class="form-control"
                                            value="{{ \App\Models\Setting::get('app_name', config('app.name')) }}" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Company Name</label>
                                        <input type="text" name="company_name" class="form-control"
                                            value="{{ \App\Models\Setting::get('company_name', 'ICT Asset Management') }}">
                                    </div>
                                    <div class="col-12 mt-4">
                                        <h6 class="fw-semibold mb-3 border-bottom pb-2">Branding</h6>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Application Logo</label>
                                        <div class="d-flex align-items-center gap-4">
                                            <div class="p-3 bg-light rounded text-center"
                                                style="width: 150px; height: 150px; display: flex; align-items: center; justify-content: center;">
                                                @if(\App\Models\Setting::get('app_logo'))
                                                    <img src="{{ Storage::disk('public')->url(\App\Models\Setting::get('app_logo')) }}" alt="App Logo"
                                                        class="img-fluid" style="max-height: 120px; max-width: 120px;">
                                                @else
                                                    <div class="text-muted"><i class="bi bi-image fs-1 d-block mb-2"></i>No Logo</div>
                                                @endif
                                            </div>
                                            <div class="flex-grow-1">
                                                <input type="file" name="app_logo" class="form-control" accept="image/*">
                                                <div class="form-text mt-2">Recommended size: 200x50 pixels. Allowed formats: PNG, JPG, GIF. Max size: 2MB.</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 mt-4 pt-3 border-top text-end">
                                        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i>Save Settings</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    @if(auth()->user()->isPlatformAdmin())
                    <div class="card mt-4">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-building me-2 text-primary"></i>Deployment &amp; registration</h6>
                            <p class="text-muted small mb-3">Use <strong>single company</strong> to run ICT Asset for one organisation (no Superadmin, billing, or public signup). Use <strong>SaaS</strong> for multiple workspaces under Superadmin.</p>
                            <form method="POST" action="{{ route('settings.platform') }}">
                                @csrf @method('PUT')
                                <div class="mb-3">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="radio" name="deployment_mode" id="modeSingle" value="single" @checked(\App\Models\PlatformSetting::isSingleCompany())>
                                        <label class="form-check-label" for="modeSingle">Single company (direct app, no Superadmin)</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="deployment_mode" id="modeSaas" value="saas" @checked(\App\Models\PlatformSetting::isSaas())>
                                        <label class="form-check-label" for="modeSaas">SaaS / multi-tenant</label>
                                    </div>
                                </div>
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" name="registration_enabled" value="1" id="regEnabled" @checked(\App\Models\PlatformSetting::getBool('registration_enabled', false)) @disabled(\App\Models\PlatformSetting::isSingleCompany())>
                                    <label class="form-check-label" for="regEnabled">Allow tenant / workspace registration</label>
                                </div>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" name="landing_enabled" value="1" id="landEnabled" @checked(\App\Models\PlatformSetting::getBool('landing_enabled', false)) @disabled(\App\Models\PlatformSetting::isSingleCompany())>
                                    <label class="form-check-label" for="landEnabled">Public landing page with plans</label>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Save deployment settings</button>
                            </form>
                            <script>
                                document.querySelectorAll('input[name="deployment_mode"]').forEach(function (el) {
                                    el.addEventListener('change', function () {
                                        var saas = document.getElementById('modeSaas').checked;
                                        document.getElementById('regEnabled').disabled = !saas;
                                        document.getElementById('landEnabled').disabled = !saas;
                                    });
                                });
                            </script>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body p-4">
                    <h6 class="fw-semibold mb-2 border-bottom pb-2"><i class="bi bi-shield-lock me-2 text-primary"></i>Roles & Permissions</h6>
                    <p class="text-muted small mb-3">Role management and individual user access are now handled in the dedicated administration module.</p>
                    <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-arrow-right-circle me-1"></i>Open Roles & Permissions
                    </a>
                </div>
            </div>
        </div>

        {{-- ==================== PRINT LABELS TAB ==================== --}}
        <div class="tab-pane fade {{ request('tab') === 'print-labels' ? 'show active' : '' }}" id="tab-print-labels">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('settings.update', ['tab' => 'print-labels']) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <input type="hidden" name="app_name" value="{{ \App\Models\Setting::get('app_name', config('app.name')) }}">
                                <input type="hidden" name="company_name" value="{{ \App\Models\Setting::get('company_name', 'ICT Asset Management') }}">

                                <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-printer me-2 text-primary"></i>Asset Print Label Customization</h6>
                                <p class="text-muted small mb-4">Choose which asset details appear on the printed label and adjust the print layout.</p>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Label Title</label>
                                        <input type="text" name="asset_label_title" class="form-control"
                                            value="{{ old('asset_label_title', $assetLabelSettings['title']) }}"
                                            placeholder="e.g., ICT Asset Management">
                                        <div class="form-text">Shown at the top of each printed label.</div>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Label Width (px)</label>
                                        <input type="number" name="asset_label_width" class="form-control"
                                            value="{{ old('asset_label_width', $assetLabelSettings['width']) }}" min="200" max="800">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Minimum Height (px)</label>
                                        <input type="number" name="asset_label_min_height" class="form-control"
                                            value="{{ old('asset_label_min_height', $assetLabelSettings['height']) }}" min="0" max="800">
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check form-switch">
                                            <input type="hidden" name="asset_label_show_qr" value="0">
                                            <input class="form-check-input" type="checkbox" name="asset_label_show_qr" value="1" id="assetLabelShowQr"
                                                {{ old('asset_label_show_qr', $assetLabelSettings['show_qr']) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="assetLabelShowQr">Show QR code on printed labels</label>
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Displayed Label Fields</label>
                                        <div class="row g-2">
                                            @foreach($assetLabelFieldOptions as $fieldKey => $fieldLabel)
                                                <div class="col-md-4">
                                                    <div class="form-check border rounded px-3 py-2 h-100">
                                                        <input class="form-check-input" type="checkbox" name="asset_label_fields[]" value="{{ $fieldKey }}"
                                                            id="labelField{{ $fieldKey }}"
                                                            {{ in_array($fieldKey, old('asset_label_fields', $assetLabelFields ?? []), true) ? 'checked' : '' }}>
                                                        <label class="form-check-label ms-1" for="labelField{{ $fieldKey }}">{{ $fieldLabel }}</label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="form-text">If nothing is selected, the system will fall back to Asset Code, Asset Name, Serial Number, and Category.</div>
                                    </div>
                                </div>

                                <div class="col-12 mt-4 pt-3 border-top text-end px-0">
                                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i>Save Print Label Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== ASSET STATUS LABELS TAB ==================== --}}
        <div class="tab-pane fade {{ request('tab') === 'asset-status-labels' ? 'show active' : '' }}" id="tab-asset-status-labels">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('settings.update', ['tab' => 'asset-status-labels']) }}" enctype="multipart/form-data">
                                @csrf @method('PUT')
                                <input type="hidden" name="app_name" value="{{ \App\Models\Setting::get('app_name', config('app.name')) }}">
                                <input type="hidden" name="company_name" value="{{ \App\Models\Setting::get('company_name', 'ICT Asset Management') }}">

                                <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-tags me-2 text-primary"></i>Asset Status Labels</h6>
                                <p class="text-muted small mb-4">Customize how asset statuses are displayed throughout the asset module without changing the underlying status values.</p>

                                <div class="row g-3">
                                    @foreach($assetStatusLabels as $status => $label)
                                        <div class="col-md-6">
                                            <label class="form-label">{{ ucwords(str_replace('_', ' ', $status)) }}</label>
                                            <input type="text" name="asset_status_labels[{{ $status }}]" class="form-control" value="{{ old('asset_status_labels.' . $status, $label) }}" placeholder="{{ ucwords(str_replace('_', ' ', $status)) }}">
                                            <div class="form-text">Status key: <code>{{ $status }}</code></div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="col-12 mt-4 pt-3 border-top text-end px-0">
                                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i>Save Status Labels</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== CUSTOM FIELDS TAB ==================== --}}
        <div class="tab-pane fade {{ request('tab') === 'custom-fields' ? 'show active' : '' }}" id="tab-custom-fields">
            <div class="row g-4">
                {{-- Add New Custom Field --}}
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Custom Field</h6>
                            <form method="POST" action="{{ route('settings.store-custom-field') }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Field Name <span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control" required placeholder="e.g., MAC Address">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Field Type <span class="text-danger">*</span></label>
                                    <select name="field_type" class="form-select" id="newFieldType" required>
                                        <option value="text">Text</option>
                                        <option value="textarea">Textarea</option>
                                        <option value="number">Number</option>
                                        <option value="date">Date</option>
                                        <option value="select">Dropdown Select</option>
                                        <option value="checkbox">Checkbox</option>
                                    </select>
                                </div>
                                <div class="mb-3" id="newOptionsField" style="display:none;">
                                    <label class="form-label">Options <small class="text-muted">(one per line)</small></label>
                                    <textarea name="options" class="form-control" rows="3" placeholder="Option 1&#10;Option 2&#10;Option 3"></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Applies To <span class="text-danger">*</span></label>
                                    <select name="applies_to" class="form-select" required>
                                        <option value="asset">Asset</option>
                                        <option value="employee">Employee</option>
                                        <option value="software_license">Software License</option>
                                        <option value="accessory">Accessory</option>
                                        <option value="consumable">Consumable</option>
                                        <option value="component">Component</option>
                                    </select>
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-6">
                                        <label class="form-label">Sort Order</label>
                                        <input type="number" name="sort_order" class="form-control" value="0" min="0">
                                    </div>
                                    <div class="col-6 d-flex align-items-end">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_required" value="1" id="newRequired">
                                            <label class="form-check-label" for="newRequired">Required</label>
                                        </div>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Add Field</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Existing Custom Fields --}}
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-list-ul me-2 text-primary"></i>Custom Fields ({{ $customFields->count() }})</h6>
                            @if($customFields->count())
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Name</th>
                                                <th>Type</th>
                                                <th>Applies To</th>
                                                <th>Required</th>
                                                <th>Status</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($customFields as $cf)
                                                <tr>
                                                    <td class="fw-medium">{{ $cf->name }}</td>
                                                    <td><span class="badge bg-info">{{ ucfirst($cf->field_type) }}</span></td>
                                                    <td>{{ ucfirst($cf->applies_to) }}</td>
                                                    <td>
                                                        @if($cf->is_required)
                                                            <span class="badge bg-warning">Yes</span>
                                                        @else
                                                            <span class="text-muted">No</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($cf->is_active)
                                                            <span class="badge bg-success">Active</span>
                                                        @else
                                                            <span class="badge bg-secondary">Inactive</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-icon btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editField{{ $cf->id }}"><i class="bi bi-pencil"></i></button>
                                                        <form method="POST" action="{{ route('settings.destroy-custom-field', $cf) }}" class="d-inline" onsubmit="return confirm('Delete this custom field and all its values?')">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-icon btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-muted mb-0"><i class="bi bi-info-circle me-1"></i>No custom fields defined yet. Add one using the form.</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Edit Modals --}}
            @foreach($customFields as $cf)
                <div class="modal fade" id="editField{{ $cf->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit: {{ $cf->name }}</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <form method="POST" action="{{ route('settings.update-custom-field', $cf) }}">
                                @csrf @method('PUT')
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label">Field Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="{{ $cf->name }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Field Type</label>
                                        <select name="field_type" class="form-select edit-field-type" data-id="{{ $cf->id }}">
                                            @foreach(['text','textarea','number','date','select','checkbox'] as $ft)
                                                <option value="{{ $ft }}" {{ $cf->field_type === $ft ? 'selected' : '' }}>{{ ucfirst($ft) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3 edit-options-field" id="editOptions{{ $cf->id }}" style="{{ $cf->field_type === 'select' ? '' : 'display:none;' }}">
                                        <label class="form-label">Options <small class="text-muted">(one per line)</small></label>
                                        <textarea name="options" class="form-control" rows="3">{{ $cf->field_type === 'select' ? implode("\n", $cf->options_array) : '' }}</textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Applies To</label>
                                        <select name="applies_to" class="form-select">
                                            <option value="asset" {{ $cf->applies_to === 'asset' ? 'selected' : '' }}>Asset</option>
                                            <option value="employee" {{ $cf->applies_to === 'employee' ? 'selected' : '' }}>Employee</option>
                                            <option value="software_license" {{ $cf->applies_to === 'software_license' ? 'selected' : '' }}>Software License</option>
                                            <option value="accessory" {{ $cf->applies_to === 'accessory' ? 'selected' : '' }}>Accessory</option>
                                            <option value="consumable" {{ $cf->applies_to === 'consumable' ? 'selected' : '' }}>Consumable</option>
                                            <option value="component" {{ $cf->applies_to === 'component' ? 'selected' : '' }}>Component</option>
                                        </select>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-4">
                                            <label class="form-label">Sort Order</label>
                                            <input type="number" name="sort_order" class="form-control" value="{{ $cf->sort_order }}" min="0">
                                        </div>
                                        <div class="col-4 d-flex align-items-end">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="is_required" value="1" {{ $cf->is_required ? 'checked' : '' }}>
                                                <label class="form-check-label">Required</label>
                                            </div>
                                        </div>
                                        <div class="col-4 d-flex align-items-end">
                                            <div class="form-check form-switch">
                                                <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $cf->is_active ? 'checked' : '' }}>
                                                <label class="form-check-label">Active</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer border-0">
                                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Update Field</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- ==================== EMAIL / SMTP TAB ==================== --}}
        <div class="tab-pane fade {{ request('tab') === 'email' ? 'show active' : '' }}" id="tab-email">
            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-4">
                            <form method="POST" action="{{ route('settings.update-mail') }}">
                                @csrf @method('PUT')

                                <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-envelope me-2 text-primary"></i>Email Configuration</h6>
                                <p class="text-muted small mb-4">Configure how the application sends emails for password resets, notifications, and alerts.</p>

                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Mail Provider <span class="text-danger">*</span></label>
                                        <select name="mail_driver" id="mailDriver" class="form-select" required>
                                            <option value="smtp" {{ \App\Models\Setting::get('mail_driver') === 'smtp' ? 'selected' : '' }}>SMTP</option>
                                            <option value="microsoft365" {{ \App\Models\Setting::get('mail_driver') === 'microsoft365' ? 'selected' : '' }}>Microsoft 365 / Outlook</option>
                                            <option value="resend" {{ \App\Models\Setting::get('mail_driver') === 'resend' ? 'selected' : '' }}>Resend (API)</option>
                                            <option value="log" {{ \App\Models\Setting::get('mail_driver', 'log') === 'log' ? 'selected' : '' }}>Log (Testing Only)</option>
                                        </select>
                                        <div class="form-text">Select your email delivery method.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Encryption</label>
                                        <select name="mail_encryption" class="form-select" id="mailEncryption">
                                            <option value="tls" {{ \App\Models\Setting::get('mail_encryption', 'tls') === 'tls' ? 'selected' : '' }}>TLS</option>
                                            <option value="ssl" {{ \App\Models\Setting::get('mail_encryption') === 'ssl' ? 'selected' : '' }}>SSL</option>
                                            <option value="none" {{ \App\Models\Setting::get('mail_encryption') === 'none' ? 'selected' : '' }}>None</option>
                                        </select>
                                    </div>
                                </div>

                                {{-- SMTP / Microsoft 365 Fields --}}
                                <div id="smtpFields" class="mt-3">
                                    <div class="row g-3">
                                        <div class="col-md-8">
                                            <label class="form-label">SMTP Host</label>
                                            <input type="text" name="mail_host" class="form-control" value="{{ \App\Models\Setting::get('mail_host') }}" placeholder="e.g. smtp.office365.com or smtp.gmail.com">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Port</label>
                                            <input type="number" name="mail_port" class="form-control" value="{{ \App\Models\Setting::get('mail_port', '587') }}" placeholder="587">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Username</label>
                                            <input type="text" name="mail_username" class="form-control" value="{{ \App\Models\Setting::get('mail_username') }}" placeholder="user@example.com">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Password</label>
                                            <input type="password" name="mail_password" class="form-control" placeholder="{{ \App\Models\Setting::get('mail_password') ? '********' : 'Enter password' }}">
                                            <div class="form-text">Leave blank to keep current password.</div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Resend API Fields --}}
                                <div id="resendFields" class="mt-3" style="display:none;">
                                    <div class="mb-3">
                                        <label class="form-label">Resend API Key</label>
                                        <input type="password" name="mail_resend_api_key" class="form-control" placeholder="{{ \App\Models\Setting::get('mail_resend_api_key') ? '********' : 'Enter Resend API key' }}">
                                        <div class="form-text">Get your API key from <a href="https://resend.com" target="_blank">resend.com</a>. Leave blank to keep current key.</div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <h6 class="fw-semibold mb-3">Sender Information</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">From Email Address</label>
                                        <input type="email" name="mail_from_address" class="form-control" value="{{ \App\Models\Setting::get('mail_from_address') }}" placeholder="noreply@yourcompany.com">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">From Name</label>
                                        <input type="text" name="mail_from_name" class="form-control" value="{{ \App\Models\Setting::get('mail_from_name') }}" placeholder="{{ \App\Models\Setting::get('app_name', 'ICT Asset Management') }}">
                                    </div>
                                </div>

                                {{-- Preset Hint --}}
                                <div id="presetHint" class="alert alert-info py-2 mt-3 small" style="display:none;"></div>

                                <div class="mt-4 pt-3 border-top text-end">
                                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-2"></i>Save Email Settings</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Test Email Card --}}
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-send me-2 text-success"></i>Send Test Email</h6>
                            <p class="text-muted small mb-3">Send a test email to verify your configuration is working correctly.</p>

                            @php $currentDriver = \App\Models\Setting::get('mail_driver'); @endphp
                            @if($currentDriver && $currentDriver !== 'log')
                                <form method="POST" action="{{ route('settings.test-mail') }}">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="form-label">Recipient Email</label>
                                        <input type="email" name="test_email" class="form-control" value="{{ auth()->user()->email }}" required>
                                    </div>
                                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-send me-2"></i>Send Test</button>
                                </form>
                            @else
                                <div class="alert alert-warning py-2 small mb-0">
                                    <i class="bi bi-info-circle me-1"></i>Configure and save your email settings first, then you can send a test email.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-body p-4">
                            <h6 class="fw-semibold mb-3 border-bottom pb-2"><i class="bi bi-lightbulb me-2 text-warning"></i>Quick Setup Guides</h6>
                            <div class="small">
                                <div class="mb-3">
                                    <strong class="d-block mb-1">Microsoft 365 / Outlook</strong>
                                    <code class="d-block">Host: smtp.office365.com</code>
                                    <code class="d-block">Port: 587 | Encryption: TLS</code>
                                </div>
                                <div class="mb-3">
                                    <strong class="d-block mb-1">Gmail (App Password)</strong>
                                    <code class="d-block">Host: smtp.gmail.com</code>
                                    <code class="d-block">Port: 587 | Encryption: TLS</code>
                                </div>
                                <div>
                                    <strong class="d-block mb-1">Resend</strong>
                                    <span class="text-muted">Only an API key is needed.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Show/hide options field for new custom field
                const newType = document.getElementById('newFieldType');
                const newOpts = document.getElementById('newOptionsField');
                if (newType && newOpts) {
                    newType.addEventListener('change', function() {
                        newOpts.style.display = this.value === 'select' ? '' : 'none';
                    });
                }
                // Show/hide options field for edit modals
                document.querySelectorAll('.edit-field-type').forEach(function(sel) {
                    sel.addEventListener('change', function() {
                        const id = this.dataset.id;
                        const optsDiv = document.getElementById('editOptions' + id);
                        if (optsDiv) optsDiv.style.display = this.value === 'select' ? '' : 'none';
                    });
                });

                // ── Email tab: toggle SMTP vs Resend fields ──────────────
                const mailDriver   = document.getElementById('mailDriver');
                const smtpFields   = document.getElementById('smtpFields');
                const resendFields = document.getElementById('resendFields');
                const presetHint   = document.getElementById('presetHint');

                function toggleMailFields() {
                    if (!mailDriver) return;
                    const v = mailDriver.value;
                    if (smtpFields)   smtpFields.style.display   = (v === 'smtp' || v === 'microsoft365') ? '' : 'none';
                    if (resendFields) resendFields.style.display  = (v === 'resend') ? '' : 'none';

                    if (presetHint) {
                        if (v === 'microsoft365') {
                            presetHint.style.display = '';
                            presetHint.innerHTML = '<i class="bi bi-info-circle me-1"></i>For Microsoft 365, use <strong>smtp.office365.com</strong> on port <strong>587</strong> with <strong>TLS</strong>. Use your full email as the username.';
                        } else if (v === 'log') {
                            presetHint.style.display = '';
                            presetHint.innerHTML = '<i class="bi bi-info-circle me-1"></i>Log mode writes emails to the Laravel log file instead of sending them. Useful for testing.';
                        } else {
                            presetHint.style.display = 'none';
                        }
                    }
                }

                if (mailDriver) {
                    mailDriver.addEventListener('change', toggleMailFields);
                    toggleMailFields();
                }
            });
        </script>
@endsection