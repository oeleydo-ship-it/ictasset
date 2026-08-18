@extends('layouts.app')
@section('title', 'Edit Team')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Edit Team: {{ $team->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.teams.index') }}">Teams</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.teams.update', $team) }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Team Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $team->name) }}" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $team->code) }}" required>
                        @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            @foreach(['active','inactive','archived'] as $s)
                                <option value="{{ $s }}" {{ old('status', $team->status) === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2">{{ old('description', $team->description) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Team Leader</label>
                        <select name="leader_id" class="form-select" id="leaderSelect">
                            <option value="">— None —</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ old('leader_id', $team->leader_id) == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">— None —</option>
                            @foreach($departments as $d)
                                <option value="{{ $d->id }}" {{ old('department_id', $team->department_id) == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Location</label>
                        <select name="location_id" class="form-select">
                            <option value="">— None —</option>
                            @foreach($locations as $l)
                                <option value="{{ $l->id }}" {{ old('location_id', $team->location_id) == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Members</label>
                        @php $currentMemberIds = old('members', $team->activeMembers->pluck('id')->toArray()); @endphp
                        <select name="members[]" class="form-select" id="membersSelect" multiple>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}" {{ in_array($u->id, $currentMemberIds) ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Team</button>
                    <a href="{{ route('admin.teams.show', $team) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.TomSelect) {
        new TomSelect('#leaderSelect', { create: false, allowEmptyOption: true, placeholder: 'Select leader' });
        new TomSelect('#membersSelect', { create: false, plugins: ['remove_button'], placeholder: 'Select members' });
    }
});
</script>
@endsection
