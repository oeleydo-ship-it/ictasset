@extends('layouts.app')
@section('title', 'Edit Role')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Edit Role: {{ $role->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.roles.index') }}">Roles</a></li>
                    <li class="breadcrumb-item active">Edit</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.roles.update', $role) }}">
                @csrf @method('PUT')
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Role Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $role->name) }}" required {{ $role->is_system ? 'readonly' : '' }}>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Description</label>
                        <input type="text" name="description" class="form-control" value="{{ old('description', $role->description) }}">
                    </div>
                </div>

                <h6 class="fw-bold mb-3"><i class="bi bi-shield-check me-1"></i>Permissions</h6>

                @foreach($permissions as $module => $perms)
                    <div class="card mb-2">
                        <div class="card-header py-2 bg-light d-flex justify-content-between align-items-center">
                            <strong class="text-uppercase" style="font-size:12px;">{{ $module }}</strong>
                            <div class="form-check form-check-inline mb-0">
                                <input class="form-check-input module-check-all" type="checkbox" data-module="{{ $module }}">
                                <label class="form-check-label" style="font-size:11px;">Select All</label>
                            </div>
                        </div>
                        <div class="card-body py-2">
                            <div class="d-flex flex-wrap gap-3">
                                @foreach($perms as $perm)
                                    <div class="form-check">
                                        <input class="form-check-input perm-check perm-{{ $module }}" type="checkbox" name="permissions[]" value="{{ $perm->id }}" id="perm_{{ $perm->id }}"
                                            {{ in_array($perm->id, old('permissions', $rolePermIds)) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="perm_{{ $perm->id }}" style="font-size:12.5px;">{{ $perm->name }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Update Role</button>
                    <a href="{{ route('admin.roles.show', $role) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.module-check-all').forEach(function(cb) {
        cb.addEventListener('change', function() {
            const mod = this.dataset.module;
            document.querySelectorAll('.perm-' + mod).forEach(function(el) {
                el.checked = cb.checked;
            });
        });
    });
    // Auto-check "select all" if all perms in module are checked
    document.querySelectorAll('.module-check-all').forEach(function(cb) {
        const mod = cb.dataset.module;
        const all = document.querySelectorAll('.perm-' + mod);
        const checked = document.querySelectorAll('.perm-' + mod + ':checked');
        cb.checked = all.length > 0 && all.length === checked.length;
    });
});
</script>
@endsection
