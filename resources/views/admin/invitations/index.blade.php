@extends('layouts.app')
@section('title', 'Workspace Invitations')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Workspace Member Invitations</h5>
            <p class="text-muted small mb-0">
                Invite team members by email. Users quota: <strong>{{ $usage['users_used'] }} / {{ $usage['users_limit'] ?? 'Unlimited' }}</strong>
            </p>
        </div>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary btn-sm">Back to Users</a>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-white fw-semibold">Send New Invitation</div>
        <form method="POST" action="{{ route('admin.invitations.store') }}" class="card-body row g-3 align-items-end">
            @csrf
            <div class="col-md-4">
                <label class="form-label">Email Address <span class="text-danger">*</span></label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label">Account Role <span class="text-danger">*</span></label>
                <select name="role" class="form-select" required>
                    @foreach(\App\Models\User::getRoles() as $r)
                        <option value="{{ $r }}" @selected(old('role', 'employee') === $r)>{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">RBAC Role (Optional)</label>
                <select name="role_id" class="form-select">
                    <option value="">Default</option>
                    @foreach($roles as $roleModel)
                        <option value="{{ $roleModel->id }}" @selected((int) old('role_id') === (int) $roleModel->id)>{{ $roleModel->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-envelope-plus me-1"></i>Invite
                </button>
            </div>
        </form>
    </div>

    <div class="card table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Expires</th>
                    <th>Invited By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invitations as $invitation)
                    <tr>
                        <td class="fw-semibold">{{ $invitation->email }}</td>
                        <td>{{ ucfirst($invitation->role) }}</td>
                        <td>
                            @if($invitation->isAccepted())
                                <span class="badge bg-success">Accepted</span>
                            @elseif($invitation->isExpired())
                                <span class="badge bg-secondary">Expired</span>
                            @else
                                <span class="badge bg-info text-dark">Pending</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ $invitation->expires_at->format('M d, Y') }}</td>
                        <td class="small">{{ $invitation->inviter?->name ?? '—' }}</td>
                        <td class="text-end">
                            @if($invitation->isPending())
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                    onclick="navigator.clipboard?.writeText('{{ route('invitations.show', $invitation->token) }}')">
                                    Copy Link
                                </button>
                            @endif
                            <form method="POST" action="{{ route('admin.invitations.destroy', $invitation) }}" class="d-inline"
                                onsubmit="return confirm('Revoke this invitation?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Revoke</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No invitations sent yet.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($invitations->hasPages())
            <div class="card-footer">{{ $invitations->links() }}</div>
        @endif
    </div>
@endsection
