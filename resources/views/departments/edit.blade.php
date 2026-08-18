@extends('layouts.app')
@section('title', 'Edit Department')
@section('content')
    @php $department = $department; @endphp

    @php $d = $department; @endphp

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Edit Department</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('departments.index') }}">Departments</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger py-2 mb-3">
            <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('departments.update', $d) }}">
        @csrf @method('PUT')

        {{-- Basic Information --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-info-circle me-2"></i>Basic Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Department Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name', $d->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror"
                               value="{{ old('code', $d->code) }}" placeholder="e.g. IT, HR, FIN">
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror">
                            @foreach(\App\Models\Department::STATUSES as $s)
                                <option value="{{ $s }}" {{ old('status', $d->status ?? 'active') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Location</label>
                        <select name="location_id" id="location_id" class="form-select searchable-select @error('location_id') is-invalid @enderror" data-placeholder="Search location...">
                            <option value="">— None —</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('location_id', $d->location_id) == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                            @endforeach
                        </select>
                        @error('location_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Manager</label>
                        <select name="manager_id" id="manager_id" class="form-select searchable-select @error('manager_id') is-invalid @enderror" data-placeholder="Search manager...">
                            <option value="">— None —</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}" {{ old('manager_id', $d->manager_id) == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                            @endforeach
                        </select>
                        @error('manager_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $d->description) }}</textarea>
                        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Organization --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Organization</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Cost Center</label>
                        <input type="text" name="cost_center" class="form-control @error('cost_center') is-invalid @enderror"
                               value="{{ old('cost_center', $d->cost_center) }}">
                        @error('cost_center')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Budget Code</label>
                        <input type="text" name="budget_code" class="form-control @error('budget_code') is-invalid @enderror"
                               value="{{ old('budget_code', $d->budget_code) }}">
                        @error('budget_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Extra Information --}}
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-journal-text me-2"></i>Extra Information</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3">{{ old('notes', $d->notes) }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Submit --}}
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Department</button>
            <a href="{{ route('departments.show', $d) }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.searchable-select').forEach(function (element) {
                if (element.tomselect) {
                    return;
                }

                new TomSelect(element, {
                    allowEmptyOption: true,
                    create: false,
                    maxOptions: 500,
                    placeholder: element.dataset.placeholder || 'Search...',
                    searchField: ['text'],
                    sortField: [{ field: 'text', direction: 'asc' }],
                });
            });
        });
    </script>

@endsection