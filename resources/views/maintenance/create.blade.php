@extends('layouts.app')
@section('title', isset($maintenance) ? 'Edit Maintenance' : 'New Maintenance Record')
@section('content')
    @php $edit = isset($maintenance); @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $edit ? 'Edit Maintenance Record' : 'New Maintenance Record' }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('maintenance.index') }}">Maintenance</a></li>
                    <li class="breadcrumb-item active">{{ $edit ? 'Edit' : 'New' }}</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ $edit ? route('maintenance.update', $maintenance) : route('maintenance.store') }}" enctype="multipart/form-data">
        @csrf
        @if($edit) @method('PUT') @endif

        {{-- Basic Info --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent"><i class="bi bi-tools me-2 text-primary"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Asset <span class="text-danger">*</span></label>
                        <select name="asset_id" class="form-select @error('asset_id') is-invalid @enderror" required>
                            <option value="">Select Asset</option>
                            @foreach($assets as $a)
                                <option value="{{ $a->id }}" {{ old('asset_id', $maintenance->asset_id ?? $selectedAsset ?? '') == $a->id ? 'selected' : '' }}>
                                    {{ $a->asset_code }} — {{ $a->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('asset_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Title</label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $maintenance->title ?? '') }}" placeholder="Brief maintenance title">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Maintenance Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                            <option value="">Select Type</option>
                            @foreach(\App\Models\MaintenanceRecord::TYPES as $t)
                                <option value="{{ $t }}" {{ old('type', $maintenance->type ?? '') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                            @endforeach
                        </select>
                        @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Priority <span class="text-danger">*</span></label>
                        <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                            @foreach(\App\Models\MaintenanceRecord::PRIORITIES as $p)
                                <option value="{{ $p }}" {{ old('priority', $maintenance->priority ?? 'medium') === $p ? 'selected' : '' }}>{{ ucfirst($p) }}</option>
                            @endforeach
                        </select>
                        @error('priority')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach(\App\Models\MaintenanceRecord::STATUSES as $s)
                                <option value="{{ $s }}" {{ old('status', $maintenance->status ?? 'scheduled') === $s ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $s)) }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3" required>{{ old('description', $maintenance->description ?? '') }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Issue Reported</label>
                        <textarea name="issue_reported" class="form-control" rows="2" placeholder="What issue was reported by the user?">{{ old('issue_reported', $maintenance->issue_reported ?? '') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- Service & Cost --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent"><i class="bi bi-wrench me-2 text-primary"></i>Service & Cost</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Service Provider</label>
                        <input type="text" name="service_provider" class="form-control" value="{{ old('service_provider', $maintenance->service_provider ?? '') }}" placeholder="Company or vendor name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Technician</label>
                        <input type="text" name="technician" class="form-control" value="{{ old('technician', $maintenance->technician ?? '') }}" placeholder="Assigned technician">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Cost</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="cost" class="form-control" value="{{ old('cost', $maintenance->cost ?? '') }}" step="0.01" min="0">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check mt-4">
                            <input type="hidden" name="warranty_claim" value="0">
                            <input class="form-check-input" type="checkbox" name="warranty_claim" value="1" id="warrantyClaim"
                                {{ old('warranty_claim', $maintenance->warranty_claim ?? false) ? 'checked' : '' }}>
                            <label class="form-check-label" for="warrantyClaim">Warranty Claim</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Claim Number</label>
                        <input type="text" name="claim_number" class="form-control" value="{{ old('claim_number', $maintenance->claim_number ?? '') }}" placeholder="Warranty claim #">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Downtime (hours)</label>
                        <input type="number" name="downtime_hours" class="form-control" value="{{ old('downtime_hours', $maintenance->downtime_hours ?? '') }}" step="0.5" min="0">
                    </div>
                </div>
            </div>
        </div>

        {{-- Dates --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent"><i class="bi bi-calendar-event me-2 text-primary"></i>Dates</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Start Date <span class="text-danger">*</span></label>
                        <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                               value="{{ old('start_date', $edit && $maintenance->start_date ? $maintenance->start_date->format('Y-m-d') : date('Y-m-d')) }}" required>
                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control"
                               value="{{ old('due_date', $edit && $maintenance->due_date ? $maintenance->due_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">End Date</label>
                        <input type="date" name="end_date" class="form-control"
                               value="{{ old('end_date', $edit && $maintenance->end_date ? $maintenance->end_date->format('Y-m-d') : '') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Completion Date</label>
                        <input type="date" name="completion_date" class="form-control"
                               value="{{ old('completion_date', $edit && $maintenance->completion_date ? $maintenance->completion_date->format('Y-m-d') : '') }}">
                    </div>
                </div>
            </div>
        </div>

        {{-- Results & Notes --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent"><i class="bi bi-journal-text me-2 text-primary"></i>Results & Notes</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Result</label>
                        <textarea name="result" class="form-control" rows="2" placeholder="Maintenance outcome...">{{ old('result', $maintenance->result ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Parts Replaced</label>
                        <textarea name="parts_replaced" class="form-control" rows="2" placeholder="List parts replaced...">{{ old('parts_replaced', $maintenance->parts_replaced ?? '') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="2">{{ old('notes', $maintenance->notes ?? '') }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Attachment</label>
                        <input type="file" name="attachment" class="form-control">
                        @if($edit && $maintenance->attachment)
                            <small class="text-muted mt-1 d-block"><i class="bi bi-paperclip me-1"></i>Current: {{ basename($maintenance->attachment) }}</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ $edit ? 'Update Record' : 'Create Record' }}</button>
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
@endsection