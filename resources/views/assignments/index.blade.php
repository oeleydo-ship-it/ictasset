@extends('layouts.app')
@section('title', 'Assignments')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Asset Assignments</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Assignments</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()?->hasPermission('assignments.create'))
            <a href="{{ route('assignments.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Assignment</a>
        @endif
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-primary">{{ $summary['total'] }}</div><small class="text-muted">Total</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-info">{{ $summary['active'] }}</div><small class="text-muted">Active</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-success">{{ $summary['returned'] }}</div><small class="text-muted">Returned</small>
            </div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center"><div class="card-body p-3">
                <div class="fw-bold fs-4 text-danger">{{ $summary['overdue'] }}</div><small class="text-muted">Overdue</small>
            </div></div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('assignments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search asset, employee, location..." value="{{ request('search') }}">
                </div>
                <div class="col-md">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(['assigned','deployed','returned','transferred','cancelled'] as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="assignment_type" class="form-select form-select-sm">
                        <option value="">All Types</option>
                        @foreach(['employee','location','department'] as $t)
                            <option value="{{ $t }}" {{ request('assignment_type') === $t ? 'selected' : '' }}>{{ ucfirst($t) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md">
                    <select name="overdue" class="form-select form-select-sm">
                        <option value="">All</option>
                        <option value="1" {{ request('overdue') === '1' ? 'selected' : '' }}>Overdue Only</option>
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    {{-- Assignments Table --}}
    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-arrow-left-right me-2"></i>Assignments ({{ $assignments->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Type</th>
                        <th>Assigned To</th>
                        <th>Assigned By</th>
                        <th>Date</th>
                        <th>Expected Return</th>
                        <th>Returned</th>
                        <th>Condition</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($assignments as $a)
                        <tr class="{{ $a->is_overdue ? 'table-danger' : '' }}">
                            <td>
                                @if($a->asset && !$a->asset->trashed())
                                    <a href="{{ route('assets.show', $a->asset) }}" class="text-decoration-none fw-medium">{{ $a->asset->name }}</a>
                                @else
                                    <span class="fw-medium text-muted">{{ $a->asset?->name ?? 'Deleted Asset' }}</span>
                                @endif
                                <br><small class="text-muted font-monospace">{{ $a->asset?->asset_code ?? '-' }}</small>
                            </td>
                            <td><span class="badge bg-{{ $a->type_badge }}">{{ ucfirst($a->assignment_type) }}</span></td>
                            <td>
                                @if($a->assignment_type === 'employee')
                                    <i class="bi bi-person me-1 text-primary"></i>{{ $a->employee?->name ?? '-' }}
                                @elseif($a->assignment_type === 'location')
                                    <i class="bi bi-geo-alt me-1 text-info"></i>{{ $a->location?->full_location ?? $a->location?->name ?? '-' }}
                                @elseif($a->assignment_type === 'department')
                                    <i class="bi bi-building me-1 text-warning"></i>{{ $a->department?->name ?? '-' }}
                                @endif
                            </td>
                            <td><small>{{ $a->assignedByUser?->name ?? '-' }}</small></td>
                            <td class="text-nowrap"><small>{{ $a->assigned_date->format('M d, Y') }}</small></td>
                            <td class="text-nowrap">
                                @if($a->expected_return_date)
                                    <small class="{{ $a->is_overdue ? 'text-danger fw-bold' : '' }}">
                                        {{ $a->expected_return_date->format('M d, Y') }}
                                        @if($a->is_overdue) <i class="bi bi-exclamation-triangle-fill ms-1"></i> @endif
                                    </small>
                                @else
                                    <small class="text-muted">-</small>
                                @endif
                            </td>
                            <td class="text-nowrap"><small>{{ $a->returned_date?->format('M d, Y') ?? '-' }}</small></td>
                            <td><small>{{ $a->condition_on_issue ? ucfirst($a->condition_on_issue) : '-' }}</small></td>
                            <td><span class="badge bg-{{ $a->status_badge }}">{{ $a->status_label }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('assignments.show', $a) }}" class="btn btn-sm btn-outline-secondary" title="View"><i class="bi bi-eye"></i></a>
                                @if(in_array($a->status, ['assigned', 'deployed']))
                                    @if(auth()->user()?->hasPermission('assignments.return'))
                                        <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#returnModal{{ $a->id }}" title="Return"><i class="bi bi-box-arrow-in-left"></i></button>
                                    @endif
                                    @if(auth()->user()?->hasPermission('assignments.transfer'))
                                        <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#transferModal{{ $a->id }}" title="Transfer"><i class="bi bi-arrow-left-right"></i></button>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center py-5 text-muted">
                            <i class="bi bi-arrow-left-right fs-3 d-block mb-2"></i>No assignments found.
                            @if(request()->hasAny(['search','status','assignment_type','overdue']))
                                <a href="{{ route('assignments.index') }}" class="ms-1">Clear filters</a>
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($assignments->hasPages())
            <div class="p-3 border-top">{{ $assignments->links() }}</div>
        @endif
    </div>

    {{-- Return Modals --}}
    @foreach($assignments as $a)
        @if(in_array($a->status, ['assigned', 'deployed']))
            <div class="modal fade" id="returnModal{{ $a->id }}" tabindex="-1">
                <div class="modal-dialog"><div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-box-arrow-in-left me-2"></i>Return Asset</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="{{ route('assignments.return', $a) }}">
                        @csrf @method('PATCH')
                        <div class="modal-body">
                            <div class="alert alert-info py-2 mb-3">
                                <strong>{{ $a->asset?->asset_code ?? '-' }}</strong> — {{ $a->asset?->name ?? 'Deleted Asset' }}<br>
                                <small>{{ ucfirst($a->assignment_type) }}: {{ $a->assigned_to_name }} · Since {{ $a->assigned_date->format('M d, Y') }}</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Condition on Return</label>
                                <select name="condition_on_return" class="form-select">
                                    <option value="">Select condition</option>
                                    @foreach(['new','excellent','good','fair','poor','damaged'] as $c)
                                        <option value="{{ $c }}">{{ ucfirst($c) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Return to Department</label>
                                    <select name="return_department_id" class="form-select assignment-department-location-sync">
                                        <option value="">-- Select Department --</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}" {{ ($a->asset->department_id ?? '') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Return to Location</label>
                                    <select name="return_location_id" class="form-select assignment-return-location-target">
                                        <option value="">-- Select Location --</option>
                                        @foreach($locations as $loc)
                                            <option value="{{ $loc->id }}" {{ ($a->asset->location_id ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Return Notes</label>
                                <textarea name="return_notes" class="form-control" rows="3" placeholder="Describe asset condition, any issues..."></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirm Return</button>
                        </div>
                    </form>
                </div></div>
            </div>

            {{-- Transfer Modal --}}
            <div class="modal fade" id="transferModal{{ $a->id }}" tabindex="-1">
                <div class="modal-dialog"><div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-arrow-left-right me-2"></i>Transfer Assignment</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <form method="POST" action="{{ route('assignments.transfer', $a) }}">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-secondary py-2 mb-3">
                                <strong>{{ $a->asset?->asset_code ?? '-' }}</strong> — {{ $a->asset?->name ?? 'Deleted Asset' }}<br>
                                <small>Currently: {{ ucfirst($a->assignment_type) }} → {{ $a->assigned_to_name }}</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">New Assignment Type <span class="text-danger">*</span></label>
                                <select name="assignment_type" class="form-select transfer-type-select" required>
                                    <option value="employee">Employee</option>
                                    <option value="location">Location</option>
                                    <option value="department">Department</option>
                                </select>
                            </div>
                            <div class="mb-3 transfer-target-select-wrap">
                                <label class="form-label">Assign To <span class="text-danger">*</span></label>
                                <select class="form-select transfer-target-select" required>
                                    <option value="">Select target</option>
                                    @foreach($employees as $employee)
                                        <option value="employee:{{ $employee->id }}" data-type="employee">{{ $employee->name }}</option>
                                    @endforeach
                                    @foreach($locations as $location)
                                        <option value="location:{{ $location->id }}" data-type="location">{{ $location->selection_label ?? $location->full_location ?? $location->name }}</option>
                                    @endforeach
                                    @foreach($departments as $department)
                                        <option value="department:{{ $department->id }}" data-type="department">{{ $department->name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text transfer-target-help">Select the target for the chosen assignment type.</div>
                            </div>
                            <div class="mb-3 transfer-loc-department-wrap" style="display:none;">
                                <label class="form-label">Department at Location <span class="text-danger">*</span></label>
                                <select name="loc_department_id" class="form-select transfer-loc-department-select">
                                    <option value="">Select department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}">{{ $department->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <input type="hidden" name="employee_id" value="">
                            <input type="hidden" name="location_id" value="">
                            <input type="hidden" name="department_id" value="">
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-warning"><i class="bi bi-arrow-left-right me-1"></i>Transfer</button>
                        </div>
                    </form>
                </div></div>
            </div>
        @endif
    @endforeach

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.modal[id^="transferModal"]').forEach(function(modal) {
        const typeSelect = modal.querySelector('.transfer-type-select');
        const targetSelect = modal.querySelector('.transfer-target-select');
        const employeeInput = modal.querySelector('input[name="employee_id"]');
        const locationInput = modal.querySelector('input[name="location_id"]');
        const departmentInput = modal.querySelector('input[name="department_id"]');
        const locDeptWrap = modal.querySelector('.transfer-loc-department-wrap');
        const locDeptSelect = modal.querySelector('.transfer-loc-department-select');

        if (!typeSelect || !targetSelect || !employeeInput || !locationInput || !departmentInput) {
            return;
        }

        const allOptions = Array.from(targetSelect.querySelectorAll('option')).map(function(opt) {
            return {
                value: opt.value,
                text: opt.textContent,
                type: opt.dataset.type || ''
            };
        });

        let targetTom = null;

        const syncHiddenInputs = function() {
            employeeInput.value = '';
            locationInput.value = '';
            departmentInput.value = '';

            const selectedValue = targetTom ? targetTom.getValue() : targetSelect.value;
            if (!selectedValue || selectedValue.indexOf(':') === -1) {
                return;
            }

            const parts = selectedValue.split(':');
            const selectedType = parts[0];
            const selectedId = parts[1] || '';

            if (selectedType === 'employee') employeeInput.value = selectedId;
            if (selectedType === 'location') locationInput.value = selectedId;
            if (selectedType === 'department') departmentInput.value = selectedId;
        };

        const rebuildTargetOptions = function() {
            const selectedType = typeSelect.value;
            if (locDeptWrap && locDeptSelect) {
                const isLocation = selectedType === 'location';
                locDeptWrap.style.display = isLocation ? '' : 'none';
                locDeptSelect.required = isLocation;
                if (!isLocation) {
                    locDeptSelect.value = '';
                }
            }
            const options = allOptions.filter(function(opt) {
                return !opt.value || opt.type === selectedType;
            });

            if (targetTom) {
                targetTom.clear(true);
                targetTom.clearOptions();
                targetTom.addOptions(options.map(function(opt) {
                    return { value: opt.value, text: opt.text };
                }));
                targetTom.setTextboxValue('');
                targetTom.refreshOptions(false);
            } else {
                targetSelect.innerHTML = '';
                options.forEach(function(opt) {
                    const option = document.createElement('option');
                    option.value = opt.value;
                    option.textContent = opt.text;
                    targetSelect.appendChild(option);
                });
            }

            syncHiddenInputs();
        };

        if (window.TomSelect) {
            targetTom = new TomSelect(targetSelect, {
                create: false,
                sortField: { field: 'text', direction: 'asc' },
                allowEmptyOption: true,
                placeholder: 'Select target'
            });

            targetTom.on('change', syncHiddenInputs);
        } else {
            targetSelect.addEventListener('change', syncHiddenInputs);
        }

        typeSelect.addEventListener('change', rebuildTargetOptions);
        rebuildTargetOptions();
    });

    document.querySelectorAll('.modal[id^="returnModal"]').forEach(function(modal) {
        const returnDepartmentSelect = modal.querySelector('.assignment-department-location-sync');
        const returnLocationSelect = modal.querySelector('.assignment-return-location-target');

        if (!returnDepartmentSelect || !returnLocationSelect) {
            return;
        }

        returnDepartmentSelect.addEventListener('change', function() {
            const selectedOption = returnDepartmentSelect.options[returnDepartmentSelect.selectedIndex];
            const locationId = selectedOption ? selectedOption.getAttribute('data-location-id') : '';

            if (locationId) {
                returnLocationSelect.value = locationId;
                returnLocationSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    });
});
</script>

@endsection