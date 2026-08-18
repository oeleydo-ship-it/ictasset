@extends('layouts.app')
@section('title', 'User Permissions')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Permissions: {{ $user->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a></li>
                    <li class="breadcrumb-item active">Permissions</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="alert alert-info py-2 small mb-3">
        <i class="bi bi-info-circle me-1"></i>
        Use this page to give <strong>individual access</strong> to one user without changing their main role. For example, you can keep a user as <strong>Technician</strong> and grant extra access only to that person.
        <hr class="my-2">
        <strong>Grant</strong> = add permission beyond roles.
        <strong>Revoke</strong> = remove permission even if roles grant it.
        <strong>Unchecked</strong> = inherit from roles only.
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.permissions.update', $user) }}">
                @csrf @method('PUT')

                @foreach($permissions as $module => $perms)
                    <div class="card mb-2">
                        <div class="card-header py-2 bg-light">
                            <strong class="text-uppercase" style="font-size:12px;">{{ $module }}</strong>
                        </div>
                        <div class="card-body py-2">
                            <table class="table table-sm mb-0" style="font-size:12.5px;">
                                <thead><tr><th>Permission</th><th class="text-center" style="width:80px;">From Role</th><th class="text-center" style="width:90px;">Effective</th><th class="text-center" style="width:80px;">Grant</th><th class="text-center" style="width:80px;">Revoke</th></tr></thead>
                                <tbody>
                                    @foreach($perms as $perm)
                                        @php
                                            $fromRole  = in_array($perm->id, $rolePermIds);
                                            $isGrant   = in_array($perm->id, $directGrants);
                                            $isRevoke  = in_array($perm->id, $directRevokes);
                                            $isEffective = in_array($perm->id, $effectivePermissionIds);
                                        @endphp
                                        <tr>
                                            <td>{{ $perm->name }} <small class="text-muted">({{ $perm->slug }})</small></td>
                                            <td class="text-center">
                                                @if($fromRole) <i class="bi bi-check-circle-fill text-success"></i> @else <i class="bi bi-dash text-muted"></i> @endif
                                            </td>
                                            <td class="text-center">
                                                @if($isEffective)
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Allowed</span>
                                                @else
                                                    <span class="badge bg-light text-muted border">Blocked</span>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input perm-grant" name="grants[]" value="{{ $perm->id }}"
                                                    data-perm="{{ $perm->id }}" {{ $isGrant ? 'checked' : '' }}>
                                            </td>
                                            <td class="text-center">
                                                <input type="checkbox" class="form-check-input perm-revoke" name="revokes[]" value="{{ $perm->id }}"
                                                    data-perm="{{ $perm->id }}" {{ $isRevoke ? 'checked' : '' }}>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Permissions</button>
                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure grant and revoke are mutually exclusive per permission
    document.querySelectorAll('.perm-grant').forEach(function(cb) {
        cb.addEventListener('change', function() {
            if (this.checked) {
                const permId = this.dataset.perm;
                document.querySelector('.perm-revoke[data-perm="' + permId + '"]').checked = false;
            }
        });
    });
    document.querySelectorAll('.perm-revoke').forEach(function(cb) {
        cb.addEventListener('change', function() {
            if (this.checked) {
                const permId = this.dataset.perm;
                document.querySelector('.perm-grant[data-perm="' + permId + '"]').checked = false;
            }
        });
    });
});
</script>
@endsection
