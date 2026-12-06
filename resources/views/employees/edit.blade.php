@extends('layouts.app')
@section('title', 'Edit Employee')
@section('content')

@php $e = $employee; @endphp

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-1">Edit Employee</h5>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('employees.index') }}">Employees</a></li>
                <li class="breadcrumb-item"><a href="{{ route('employees.show', $e) }}">{{ $e->display_name }}</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol>
        </nav>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger py-2 mb-3">
        <ul class="mb-0 small">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ route('employees.update', $e) }}" enctype="multipart/form-data">
    @csrf @method('PUT')

    {{-- Basic Information --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-person me-2"></i>Basic Information</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Employee Code <span class="text-danger">*</span></label>
                    <input type="text" name="employee_code" class="form-control @error('employee_code') is-invalid @enderror"
                           value="{{ old('employee_code', $e->employee_code) }}" required>
                    @error('employee_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select @error('status') is-invalid @enderror">
                        @foreach(\App\Models\Employee::STATUSES as $s)
                            <option value="{{ $s }}" {{ old('status', $e->status ?? 'active') === $s ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                    @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Employment Type <span class="text-danger">*</span></label>
                    <select name="employment_type" class="form-select @error('employment_type') is-invalid @enderror">
                        @foreach(\App\Models\Employee::EMPLOYMENT_TYPES as $t)
                            <option value="{{ $t }}" {{ old('employment_type', $e->employment_type ?? 'full_time') === $t ? 'selected' : '' }}>{{ ucwords(str_replace('_',' ',$t)) }}</option>
                        @endforeach
                    </select>
                    @error('employment_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Job Title</label>
                    <input type="text" name="job_title" class="form-control @error('job_title') is-invalid @enderror"
                           value="{{ old('job_title', $e->job_title) }}">
                    @error('job_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">First Name</label>
                    <input type="text" name="first_name" class="form-control @error('first_name') is-invalid @enderror"
                           value="{{ old('first_name', $e->first_name) }}">
                    @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Middle Name</label>
                    <input type="text" name="middle_name" class="form-control @error('middle_name') is-invalid @enderror"
                           value="{{ old('middle_name', $e->middle_name) }}">
                    @error('middle_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Last Name</label>
                    <input type="text" name="last_name" class="form-control @error('last_name') is-invalid @enderror"
                           value="{{ old('last_name', $e->last_name) }}">
                    @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Display Name</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $e->name) }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Designation</label>
                    <input type="text" name="designation" class="form-control @error('designation') is-invalid @enderror"
                           value="{{ old('designation', $e->designation) }}">
                    @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Photo</label>
                    <input type="file" name="photo" class="form-control @error('photo') is-invalid @enderror" accept="image/*">
                    @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    @if($e->photo)
                        <div class="mt-2"><img src="{{ Storage::disk('public')->url($e->photo) }}" alt="{{ $e->display_name }}" class="rounded-circle" style="width:44px;height:44px;object-fit:cover;"></div>
                    @endif
                    <small class="text-muted">Optional profile photo.</small>
                </div>
            </div>
        </div>
    </div>

    {{-- Organization --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-diagram-3 me-2"></i>Organization</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Department</label>
                    <select name="department_id" id="department_id" class="form-select searchable-select @error('department_id') is-invalid @enderror" data-placeholder="Search department...">
                        <option value="">— None —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $e->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Location</label>
                    <select name="location_id" id="location_id" class="form-select searchable-select @error('location_id') is-invalid @enderror" data-placeholder="Search location...">
                        <option value="">— None —</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ old('location_id', $e->location_id) == $loc->id ? 'selected' : '' }}>{{ $loc->selection_label }}</option>
                        @endforeach
                    </select>
                    @error('location_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Manager</label>
                    <select name="manager_id" id="manager_id" class="form-select searchable-select @error('manager_id') is-invalid @enderror" data-placeholder="Search manager...">
                        <option value="">— None —</option>
                        @foreach($managers as $mgr)
                            <option value="{{ $mgr->id }}" {{ old('manager_id', $e->manager_id) == $mgr->id ? 'selected' : '' }}>{{ $mgr->name }}</option>
                        @endforeach
                    </select>
                    @error('manager_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Team</label>
                    <select name="team_id" id="team_id" class="form-select searchable-select @error('team_id') is-invalid @enderror" data-placeholder="Search team...">
                        <option value="">— None —</option>
                        @foreach($teams as $team)
                            <option value="{{ $team->id }}" {{ old('team_id', $e->team_id) == $team->id ? 'selected' : '' }}>{{ $team->name }}</option>
                        @endforeach
                    </select>
                    @error('team_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Date Joined</label>
                    <input type="date" name="joining_date" class="form-control @error('joining_date') is-invalid @enderror"
                           value="{{ old('joining_date', $e->joining_date?->format('Y-m-d')) }}">
                    @error('joining_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
                           value="{{ old('end_date', $e->end_date?->format('Y-m-d')) }}">
                    @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Contact --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-telephone me-2"></i>Contact Information</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Personal Email</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $e->email) }}">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Work Email</label>
                    <input type="email" name="work_email" class="form-control @error('work_email') is-invalid @enderror"
                           value="{{ old('work_email', $e->work_email) }}">
                    @error('work_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Phone</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                           value="{{ old('phone', $e->phone) }}">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Alternate Phone</label>
                    <input type="text" name="alternate_phone" class="form-control @error('alternate_phone') is-invalid @enderror"
                           value="{{ old('alternate_phone', $e->alternate_phone) }}">
                    @error('alternate_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Address --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-geo-alt me-2"></i>Home Address</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Address</label>
                    <input type="text" name="address" class="form-control @error('address') is-invalid @enderror"
                           value="{{ old('address', $e->address) }}">
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">City</label>
                    <input type="text" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city', $e->city) }}">
                    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">State</label>
                    <input type="text" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state', $e->state) }}">
                    @error('state')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Country</label>
                    <input type="text" name="country" class="form-control @error('country') is-invalid @enderror" value="{{ old('country', $e->country) }}">
                    @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Postal Code</label>
                    <input type="text" name="postal_code" class="form-control @error('postal_code') is-invalid @enderror" value="{{ old('postal_code', $e->postal_code) }}">
                    @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Emergency Contact --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-heart-pulse me-2"></i>Emergency Contact</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Contact Name</label>
                    <input type="text" name="emergency_contact_name" class="form-control @error('emergency_contact_name') is-invalid @enderror"
                           value="{{ old('emergency_contact_name', $e->emergency_contact_name) }}">
                    @error('emergency_contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Contact Phone</label>
                    <input type="text" name="emergency_contact_phone" class="form-control @error('emergency_contact_phone') is-invalid @enderror"
                           value="{{ old('emergency_contact_phone', $e->emergency_contact_phone) }}">
                    @error('emergency_contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Notes --}}
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-journal-text me-2"></i>Notes</div>
        <div class="card-body">
            <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3">{{ old('notes', $e->notes) }}</textarea>
            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- Login Account --}}
    @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->hasRole('admin'))
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-key me-2"></i>Login Account</div>
        <div class="card-body">
            @php
                $selectedUserRole = old('user_role', $e->user?->roles->pluck('slug')->first() ?? $e->user?->role);
            @endphp
            @if($e->user_id && $e->user)
                <div class="alert alert-info py-2 mb-3">
                    <i class="bi bi-check-circle me-1"></i>
                    Linked account: <strong>{{ $e->user->email }}</strong>
                    <span class="badge bg-primary ms-1">{{ \App\Models\User::getRoleLabel($e->user->role) }}</span>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Change Role</label>
                        <select name="user_role" class="form-select">
                            @foreach(\App\Models\User::getRoles() as $role)
                                <option value="{{ $role }}" {{ $selectedUserRole === $role ? 'selected' : '' }}>{{ \App\Models\User::getRoleLabel($role) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">New Password <small class="text-muted">(leave blank to keep)</small></label>
                        <input type="password" name="user_password" class="form-control" placeholder="Leave blank to keep">
                    </div>
                </div>
            @else
                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" name="create_user_account" value="1"
                           id="createUserAccount" {{ old('create_user_account') ? 'checked' : '' }}>
                    <label class="form-check-label" for="createUserAccount">
                        <strong>Enable system login</strong>
                        <small class="text-muted d-block">Creates a user account so this employee can log in</small>
                    </label>
                </div>
                <div id="userAccountFields" style="{{ old('create_user_account') ? '' : 'display:none;' }}">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <select name="user_role" class="form-select">
                                <option value="">— Select Role —</option>
                                @foreach(\App\Models\User::getRoles() as $role)
                                    <option value="{{ $role }}" {{ old('user_role') === $role ? 'selected' : '' }}>{{ \App\Models\User::getRoleLabel($role) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" name="user_password" class="form-control" placeholder="Min. 6 characters">
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @endif

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Update Employee</button>
        <a href="{{ route('employees.show', $e) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const cb = document.getElementById('createUserAccount');
        const fields = document.getElementById('userAccountFields');

        if (cb && fields) {
            cb.addEventListener('change', () => fields.style.display = cb.checked ? '' : 'none');
        }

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
