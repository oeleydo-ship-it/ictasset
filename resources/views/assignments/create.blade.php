@extends('layouts.app')
@section('title', 'New Assignment')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">New Assignment</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assignments.index') }}">Assignments</a></li>
                    <li class="breadcrumb-item active">New</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            <strong>Please fix the following errors:</strong>
            <ul class="mb-0 mt-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <form method="POST" action="{{ route('assignments.store') }}">
        @csrf

        {{-- Asset & Assignment Type --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-box-seam me-2 text-primary"></i>Asset & Assignment Type
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Asset <span class="text-danger">*</span></label>
                        <select name="asset_id" class="form-select searchable-select @error('asset_id') is-invalid @enderror" required>
                            <option value="">Select Available Asset</option>
                            @foreach($assets as $a)
                                <option value="{{ $a->id }}" {{ old('asset_id', $selectedAsset ?? '') == $a->id ? 'selected' : '' }}>
                                    {{ $a->asset_code }} — {{ $a->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('asset_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Assignment Type <span class="text-danger">*</span></label>
                        <select name="assignment_type" id="assignmentType" class="form-select @error('assignment_type') is-invalid @enderror" required>
                            <option value="employee" {{ old('assignment_type', 'employee') === 'employee' ? 'selected' : '' }}>Employee Assignment</option>
                            <option value="location" {{ old('assignment_type') === 'location' ? 'selected' : '' }}>Location Deployment</option>
                            <option value="department" {{ old('assignment_type') === 'department' ? 'selected' : '' }}>Department Deployment</option>
                        </select>
                        @error('assignment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">
                            <strong>Employee:</strong> Asset status → Assigned &nbsp;|&nbsp;
                            <strong>Location/Department:</strong> Asset status → Deployed
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Assign To --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-person-check me-2 text-primary"></i>Assign To
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6 assign-target" data-type="employee">
                        <label class="form-label">Employee <span class="text-danger">*</span></label>
                        <select name="employee_id" id="createAssignEmployee" class="form-select searchable-select">
                            <option value="">Select Employee</option>
                            @foreach($employees as $e)
                                <option value="{{ $e->id }}" {{ old('employee_id') == $e->id ? 'selected' : '' }}>
                                    {{ $e->employee_code ?? '' }} {{ $e->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 assign-target" data-type="employee">
                        <div id="createEmpInfo" class="alert alert-light border small py-2 mb-0" style="display:none;">
                            <div class="row g-1">
                                <div class="col-6"><i class="bi bi-building me-1 text-primary"></i><strong>Department:</strong> <span id="createEmpDept">-</span></div>
                                <div class="col-6"><i class="bi bi-geo-alt me-1 text-info"></i><strong>Location:</strong> <span id="createEmpLoc">-</span></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 assign-target" data-type="location" style="display:none;">
                        <label class="form-label">Location <span class="text-danger">*</span></label>
                        <select name="location_id" class="form-select searchable-select">
                            <option value="">Select Location</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('location_id') == $loc->id ? 'selected' : '' }}>
                                    {{ $loc->selection_label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 assign-target" data-type="location" style="display:none;">
                        <label class="form-label">Department <span class="text-danger">*</span></label>
                        <select name="loc_department_id" id="createAssignLocDept" class="form-select">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('loc_department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">Required when deploying to a location.</div>
                    </div>
                    <div class="col-md-6 assign-target" data-type="department" style="display:none;">
                        <label class="form-label">Department <span class="text-danger">*</span></label>
                        <select name="department_id" id="createAssignDepartment" class="form-select searchable-select">
                            <option value="">Select Department</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 assign-target" data-type="department" style="display:none;">
                        <div id="createDeptInfo" class="alert alert-light border small py-2 mb-0" style="display:none;">
                            <div><i class="bi bi-geo-alt me-1 text-info"></i><strong>Location:</strong> <span id="createDeptLoc">-</span></div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Condition on Issue</label>
                        <select name="condition_on_issue" class="form-select">
                            <option value="">Select</option>
                            @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                                <option value="{{ $c }}" {{ old('condition_on_issue') === $c ? 'selected' : '' }}>{{ ucfirst($c) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Purpose</label>
                        <input type="text" name="purpose" class="form-control" value="{{ old('purpose') }}" placeholder="e.g., Daily use, Project X">
                    </div>
                </div>
            </div>
        </div>

        {{-- Dates & Notes --}}
        <div class="card mb-3">
            <div class="card-header fw-semibold bg-transparent">
                <i class="bi bi-calendar-event me-2 text-primary"></i>Dates & Notes
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Assigned Date <span class="text-danger">*</span></label>
                        <input type="date" name="assigned_date" class="form-control @error('assigned_date') is-invalid @enderror"
                               value="{{ old('assigned_date', date('Y-m-d')) }}" required>
                        @error('assigned_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Expected Return Date</label>
                        <input type="date" name="expected_return_date" class="form-control"
                               value="{{ old('expected_return_date') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Notes</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Assignment notes...">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Create Assignment</button>
            <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var typeSelect = document.getElementById('assignmentType');
    var empInfo = document.getElementById('createEmpInfo');
    var empDept = document.getElementById('createEmpDept');
    var empLoc = document.getElementById('createEmpLoc');
    var deptInfo = document.getElementById('createDeptInfo');
    var deptLoc = document.getElementById('createDeptLoc');
    var empSelect = document.getElementById('createAssignEmployee');
    var deptSelect = document.getElementById('createAssignDepartment');

    function toggleTargets() {
        var type = typeSelect.value;
        document.querySelectorAll('.assign-target').forEach(function(el) {
            el.style.display = el.dataset.type === type ? '' : 'none';
        });
        if (empInfo) empInfo.style.display = 'none';
        if (deptInfo) deptInfo.style.display = 'none';
    }
    typeSelect.addEventListener('change', toggleTargets);
    toggleTargets();

    // Auto-fill employee department + location
    if (empSelect) {
        empSelect.addEventListener('change', function() {
            var id = empSelect.value;
            if (!id) { if (empInfo) empInfo.style.display = 'none'; return; }
            fetch('{{ url('assignments/lookup/employee') }}/' + encodeURIComponent(id))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (empDept) empDept.textContent = data.department_name || '-';
                    if (empLoc) empLoc.textContent = data.location_full || data.location_name || '-';
                    if (empInfo) empInfo.style.display = '';
                })
                .catch(function() { if (empInfo) empInfo.style.display = 'none'; });
        });
    }

    // Auto-fill department location
    if (deptSelect) {
        deptSelect.addEventListener('change', function() {
            var id = deptSelect.value;
            if (!id) { if (deptInfo) deptInfo.style.display = 'none'; return; }
            fetch('{{ url('assignments/lookup/department') }}/' + encodeURIComponent(id))
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (deptLoc) deptLoc.textContent = data.location_full || data.location_name || '-';
                    if (deptInfo) deptInfo.style.display = '';
                })
                .catch(function() { if (deptInfo) deptInfo.style.display = 'none'; });
        });
    }

    document.querySelectorAll('.searchable-select').forEach(function(el) {
        if (window.TomSelect && !el.tomselect) {
            new TomSelect(el, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                allowEmptyOption: true,
            });
        }
    });
});
</script>
@endsection