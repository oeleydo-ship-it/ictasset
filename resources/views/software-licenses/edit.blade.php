@extends('layouts.app')
@section('title', 'Edit License')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Edit License: {{ $software_license->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('software-licenses.index') }}">Licenses</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('software-licenses.show', $software_license) }}">{{ $software_license->name }}</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2"><ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('software-licenses.update', $software_license) }}">
        @csrf @method('PUT')

        {{-- Section 1: Basic Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2 text-primary"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $software_license->name) }}" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Publisher</label>
                        <input type="text" name="publisher" class="form-control" value="{{ old('publisher', $software_license->publisher) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}" {{ old('category_id', $software_license->category_id) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Version</label>
                        <input type="text" name="version" class="form-control" value="{{ old('version', $software_license->version) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Edition</label>
                        <input type="text" name="edition" class="form-control" value="{{ old('edition', $software_license->edition) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Platform</label>
                        <input type="text" name="platform" class="form-control" value="{{ old('platform', $software_license->platform) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Deployment Method</label>
                        <input type="text" name="deployment_method" class="form-control" value="{{ old('deployment_method', $software_license->deployment_method) }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 2: License Configuration --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-sliders me-2 text-primary"></i>License Configuration</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">License Type <span class="text-danger">*</span></label>
                        <select name="license_type" class="form-select" required>
                            @foreach(['perpetual','subscription','trial','annual','monthly','volume','oem','enterprise'] as $lt)
                                <option value="{{ $lt }}" {{ old('license_type', $software_license->license_type) == $lt ? 'selected' : '' }}>{{ ucfirst($lt) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Assignment Type <span class="text-danger">*</span></label>
                        <select name="assignment_type" class="form-select" required>
                            @foreach(['per_user'=>'Per User','per_device'=>'Per Device','concurrent'=>'Concurrent','site_license'=>'Site License'] as $k=>$v)
                                <option value="{{ $k }}" {{ old('assignment_type', $software_license->assignment_type) == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Billing Cycle</label>
                        <select name="billing_cycle" class="form-select">
                            <option value="">None</option>
                            @foreach(['monthly'=>'Monthly','quarterly'=>'Quarterly','yearly'=>'Yearly','one_time'=>'One Time'] as $k=>$v)
                                <option value="{{ $k }}" {{ old('billing_cycle', $software_license->billing_cycle) == $k ? 'selected' : '' }}>{{ $v }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Grace Period (days)</label>
                        <input type="number" name="grace_period_days" class="form-control" value="{{ old('grace_period_days', $software_license->grace_period_days) }}" min="0">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="auto_renew" value="1" id="autoRenewEdit"
                                {{ old('auto_renew', $software_license->auto_renew) ? 'checked' : '' }}>
                            <label class="form-check-label" for="autoRenewEdit">Auto Renew</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="alert alert-light border small mb-0">
                            Total license seats are calculated automatically from the sum of all license keys.
                            Current total: <strong>{{ $software_license->total_seats }}</strong>.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 3: Dates --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-calendar-event me-2 text-primary"></i>Dates</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Purchase Date</label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', $software_license->purchase_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Activation Date</label>
                        <input type="date" name="activation_date" class="form-control" value="{{ old('activation_date', $software_license->activation_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $software_license->expiry_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Renewal Due Date</label>
                        <input type="date" name="renewal_due_date" class="form-control" value="{{ old('renewal_due_date', $software_license->renewal_due_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contract Start</label>
                        <input type="date" name="contract_start_date" class="form-control" value="{{ old('contract_start_date', $software_license->contract_start_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contract End</label>
                        <input type="date" name="contract_end_date" class="form-control" value="{{ old('contract_end_date', $software_license->contract_end_date?->format('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 4: Vendor & Financial --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-cash-stack me-2 text-primary"></i>Vendor & Financial</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Supplier</label>
                        <select name="supplier_id" class="form-select">
                            <option value="">Select</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ old('supplier_id', $software_license->supplier_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Reseller</label>
                        <input type="text" name="reseller" class="form-control" value="{{ old('reseller', $software_license->reseller) }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Cost</label>
                        <input type="number" name="cost" class="form-control" value="{{ old('cost', $software_license->cost) }}" step="0.01" min="0">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Currency</label>
                        <input type="text" name="currency" class="form-control" value="{{ old('currency', $software_license->currency ?? 'USD') }}" maxlength="10">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Renewal Cost</label>
                        <input type="number" name="renewal_cost" class="form-control" value="{{ old('renewal_cost', $software_license->renewal_cost) }}" step="0.01" min="0">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Purchase Order #</label>
                        <input type="text" name="purchase_order_number" class="form-control" value="{{ old('purchase_order_number', $software_license->purchase_order_number) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Invoice #</label>
                        <input type="text" name="invoice_number" class="form-control" value="{{ old('invoice_number', $software_license->invoice_number) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contract #</label>
                        <input type="text" name="contract_number" class="form-control" value="{{ old('contract_number', $software_license->contract_number) }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Section 5: Extra Information --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold"><i class="bi bi-text-paragraph me-2 text-primary"></i>Extra Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3">{{ old('notes', $software_license->notes) }}</textarea>
                    </div>
                    @include('partials.custom-fields-form', ['customFields' => $customFields ?? collect(), 'customFieldValues' => $customFieldValues ?? collect()])
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update License</button>
            <a href="{{ route('software-licenses.show', $software_license) }}" class="btn btn-light">Cancel</a>
        </div>
    </form>
@endsection