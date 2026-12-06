@extends('layouts.app')
@section('title', 'Assignment Details')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Assignment Details</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('assignments.index') }}">Assignments</a></li>
                    <li class="breadcrumb-item active">#{{ $assignment->id }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('assignments.receipt', $assignment) }}" class="btn btn-outline-primary btn-sm" target="_blank">
                <i class="bi bi-file-earmark-pdf me-1"></i>Handover Receipt (PDF)
            </a>
            <a href="{{ route('assignments.receipt', ['assignment' => $assignment, 'download' => 1]) }}" class="btn btn-outline-dark btn-sm">
                <i class="bi bi-download me-1"></i>Download PDF
            </a>
            @if(in_array($assignment->status, ['assigned', 'deployed']) && auth()->user()?->hasPermission('assignments.return'))
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#returnModal"><i class="bi bi-box-arrow-in-left me-1"></i>Return</button>
            @endif
            <a href="{{ route('assignments.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <div class="row g-3">
        {{-- Asset Info --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-box-seam me-2 text-primary"></i>Asset Information</h6>
                <div class="detail-row"><span class="detail-label">Asset</span><span class="detail-value">
                    @if($assignment->asset && !$assignment->asset->trashed())
                        <a href="{{ route('assets.show', $assignment->asset) }}">{{ $assignment->asset->name }}</a>
                    @else
                        <span class="text-muted">{{ $assignment->asset?->name ?? 'Deleted Asset' }}</span>
                    @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">Asset Code</span><span class="detail-value"><code>{{ $assignment->asset?->asset_code ?? '-' }}</code></span></div>
                @if($assignment->asset?->category)
                    <div class="detail-row"><span class="detail-label">Category</span><span class="detail-value">{{ $assignment->asset->category->name }}</span></div>
                @endif
                @if($assignment->asset?->brand)
                    <div class="detail-row"><span class="detail-label">Brand</span><span class="detail-value">{{ $assignment->asset->brand->name }}</span></div>
                @endif
                @if($assignment->asset?->serial_number)
                    <div class="detail-row"><span class="detail-label">Serial Number</span><span class="detail-value"><code>{{ $assignment->asset->serial_number }}</code></span></div>
                @endif
                <div class="detail-row"><span class="detail-label">Asset Status</span><span class="detail-value">
                    @if($assignment->asset)
                        <span class="badge bg-{{ $assignment->asset->status_badge }}">{{ ucfirst($assignment->asset->status) }}</span>
                    @else
                        <span class="badge bg-secondary">Deleted</span>
                    @endif
                </span></div>
            </div>
        </div>

        {{-- Assignment Info --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Assignment Info</h6>
                <div class="detail-row"><span class="detail-label">Assignment Type</span><span class="detail-value">
                    <span class="badge bg-{{ $assignment->type_badge }}">{{ ucfirst($assignment->assignment_type) }}</span>
                </span></div>
                <div class="detail-row"><span class="detail-label">Assigned To</span><span class="detail-value">
                    @if($assignment->assignment_type === 'employee')
                        <i class="bi bi-person me-1 text-primary"></i>{{ $assignment->employee?->name ?? '-' }}
                    @elseif($assignment->assignment_type === 'location')
                        <i class="bi bi-geo-alt me-1 text-info"></i>{{ $assignment->location?->full_location ?? $assignment->location?->name ?? '-' }}
                    @elseif($assignment->assignment_type === 'department')
                        <i class="bi bi-building me-1 text-warning"></i>{{ $assignment->department?->name ?? '-' }}
                    @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">Assigned By</span><span class="detail-value">{{ $assignment->assignedByUser?->name ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Status</span><span class="detail-value">
                    <span class="badge bg-{{ $assignment->status_badge }}">{{ $assignment->status_label }}</span>
                    @if($assignment->is_overdue) <small class="text-danger ms-1"><i class="bi bi-exclamation-triangle-fill"></i> Overdue</small> @endif
                </span></div>
                @if($assignment->purpose)
                    <div class="detail-row"><span class="detail-label">Purpose</span><span class="detail-value">{{ $assignment->purpose }}</span></div>
                @endif
                @if($assignment->transferredFrom)
                    <div class="detail-row"><span class="detail-label">Transferred From</span><span class="detail-value">
                        <a href="{{ route('assignments.show', $assignment->transferredFrom) }}">Assignment #{{ $assignment->transferred_from_id }}</a>
                    </span></div>
                @endif
            </div>
        </div>

        {{-- Dates --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-calendar-event me-2 text-primary"></i>Dates</h6>
                <div class="detail-row"><span class="detail-label">Assigned Date</span><span class="detail-value">{{ $assignment->assigned_date->format('M d, Y') }}</span></div>
                <div class="detail-row"><span class="detail-label">Expected Return</span><span class="detail-value">
                    @if($assignment->expected_return_date)
                        <span class="{{ $assignment->is_overdue ? 'text-danger fw-bold' : '' }}">{{ $assignment->expected_return_date->format('M d, Y') }}</span>
                    @else
                        <span class="text-muted">Not set</span>
                    @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">Returned Date</span><span class="detail-value">{{ $assignment->returned_date?->format('M d, Y') ?? 'Not returned' }}</span></div>
            </div>
        </div>

        {{-- Condition & Notes --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-clipboard-check me-2 text-primary"></i>Condition & Notes</h6>
                <div class="detail-row"><span class="detail-label">Condition on Issue</span><span class="detail-value">{{ $assignment->condition_on_issue ? ucfirst($assignment->condition_on_issue) : '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Condition on Return</span><span class="detail-value">{{ $assignment->condition_on_return ? ucfirst($assignment->condition_on_return) : '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Notes</span><span class="detail-value">{{ $assignment->notes ?? '-' }}</span></div>
                @if($assignment->return_notes)
                    <div class="detail-row"><span class="detail-label">Return Notes</span><span class="detail-value"><span class="text-success"><i class="bi bi-reply me-1"></i>{{ $assignment->return_notes }}</span></span></div>
                @endif
                @if($assignment->acknowledged)
                    <div class="detail-row"><span class="detail-label">Acknowledged</span><span class="detail-value"><span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>{{ $assignment->acknowledged_at?->format('M d, Y H:i') }}</span></span></div>
                @endif
            </div>
        </div>
    </div>

    {{-- Return Modal --}}
    @if(in_array($assignment->status, ['assigned', 'deployed']))
        <div class="modal fade" id="returnModal" tabindex="-1">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-box-arrow-in-left me-2"></i>Return Asset</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('assignments.return', $assignment) }}">
                    @csrf @method('PATCH')
                    <div class="modal-body">
                        <div class="alert alert-info py-2 mb-3">
                            <strong>{{ $assignment->asset?->asset_code ?? '-' }}</strong> — {{ $assignment->asset?->name ?? 'Deleted Asset' }}<br>
                            <small>{{ ucfirst($assignment->assignment_type) }}: {{ $assignment->assigned_to_name }} · Since {{ $assignment->assigned_date->format('M d, Y') }}</small>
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
                                        <option value="{{ $dept->id }}" data-location-id="{{ $dept->location_id }}" {{ ($assignment->asset->department_id ?? '') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Return to Location</label>
                                <select name="return_location_id" class="form-select assignment-return-location-target">
                                    <option value="">-- Select Location --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}" {{ ($assignment->asset->location_id ?? '') == $loc->id ? 'selected' : '' }}>{{ $loc->full_location ?? $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Return Notes</label>
                            <textarea name="return_notes" class="form-control" rows="3" placeholder="Describe asset condition upon return..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirm Return</button>
                    </div>
                </form>
            </div></div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const departmentSelect = document.querySelector('.assignment-department-location-sync');
            const locationSelect = document.querySelector('.assignment-return-location-target');

            if (departmentSelect && locationSelect) {
                departmentSelect.addEventListener('change', function () {
                    const selectedOption = departmentSelect.options[departmentSelect.selectedIndex];
                    const locationId = selectedOption ? selectedOption.getAttribute('data-location-id') : '';

                    if (locationId) {
                        locationSelect.value = locationId;
                        locationSelect.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }
        });
    </script>
@endsection