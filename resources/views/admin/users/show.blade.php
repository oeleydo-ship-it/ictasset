@extends('layouts.app')
@section('title', 'User Details')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
                    <li class="breadcrumb-item active">{{ $user->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            <a href="{{ route('admin.users.permissions', $user) }}" class="btn btn-outline-warning btn-sm"><i class="bi bi-shield-lock me-1"></i>Permissions</a>
        </div>
    </div>

    <div class="row g-3">
        {{-- User Info Card --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center pt-4">
                    <div class="mb-3">
                        @if($user->avatar)
                            <img src="{{ Storage::disk('public')->url($user->avatar) }}" class="rounded-circle" style="width:80px;height:80px;object-fit:cover;">
                        @else
                            <div style="width:80px;height:80px;background:linear-gradient(135deg,#4361ee,#6c83f5);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:28px;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                    <p class="text-muted mb-1">{{ $user->email }}</p>
                    <span class="badge bg-{{ $user->role_badge }} mb-2">{{ \App\Models\User::getRoleLabel($user->role) }}</span>
                    <span class="badge bg-{{ $user->status_badge }}">{{ $user->status_label }}</span>

                    @if($user->roles->count())
                        <div class="mt-2">
                            @foreach($user->roles as $role)
                                <span class="badge border border-primary text-primary" style="font-size:10px;">{{ $role->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
                <ul class="list-group list-group-flush" style="font-size:13px;">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Phone</span><span>{{ $user->phone ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Job Title</span><span>{{ $user->job_title ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Department</span><span>{{ $user->department?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Location</span><span>{{ $user->location?->full_location ?? $user->location?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Employee</span><span>{{ $user->linkedEmployee?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Last Login</span><span>{{ $user->last_login_at?->format('M d, Y H:i') ?? 'Never' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Password Changed</span><span>{{ $user->password_changed_at?->format('M d, Y') ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Created</span><span>{{ $user->created_at->format('M d, Y') }}</span></li>
                </ul>
            </div>

            {{-- Quick Actions --}}
            <div class="card mt-3">
                <div class="card-header fw-semibold"><i class="bi bi-lightning me-2"></i>Quick Actions</div>
                <div class="card-body">
                    <div class="alert alert-warning py-2 small mb-3">
                        Use <strong>Permissions</strong> to upgrade this user with specific individual access without changing the main role.
                    </div>
                    {{-- Reset Password --}}
                    <button class="btn btn-outline-warning btn-sm w-100 mb-2" data-bs-toggle="modal" data-bs-target="#resetPasswordModal">
                        <i class="bi bi-key me-1"></i>Reset Password
                    </button>
                    {{-- Status Change --}}
                    @if($user->status !== 'active')
                        <form method="POST" action="{{ route('admin.users.change-status', $user) }}" class="d-inline w-100">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="active">
                            <button class="btn btn-outline-success btn-sm w-100 mb-2"><i class="bi bi-check-circle me-1"></i>Activate</button>
                        </form>
                    @endif
                    @if($user->status !== 'suspended')
                        <form method="POST" action="{{ route('admin.users.change-status', $user) }}" class="d-inline w-100">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="suspended">
                            <button class="btn btn-outline-danger btn-sm w-100 mb-2"><i class="bi bi-slash-circle me-1"></i>Suspend</button>
                        </form>
                    @endif
                    @if($user->status !== 'inactive')
                        <form method="POST" action="{{ route('admin.users.change-status', $user) }}" class="d-inline w-100">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="inactive">
                            <button class="btn btn-outline-secondary btn-sm w-100 mb-2"><i class="bi bi-pause-circle me-1"></i>Deactivate</button>
                        </form>
                    @endif
                    @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Are you sure you want to delete this user?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-trash me-1"></i>Delete User</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- Teams & Activity --}}
        <div class="col-md-8">
            {{-- Teams --}}
            <div class="card mb-3">
                <div class="card-header fw-semibold"><i class="bi bi-people me-2"></i>Teams ({{ $user->activeTeams->count() }})</div>
                <div class="card-body p-0">
                    @if($user->activeTeams->count())
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Team</th><th>Role</th><th>Joined</th></tr></thead>
                            <tbody>
                                @foreach($user->activeTeams as $team)
                                    <tr>
                                        <td><a href="{{ route('admin.teams.show', $team) }}">{{ $team->name }}</a> <small class="text-muted">({{ $team->code }})</small></td>
                                        <td><small>{{ $team->pivot->role_in_team ?? '—' }}</small></td>
                                        <td><small>{{ $team->pivot->joined_at ? \Carbon\Carbon::parse($team->pivot->joined_at)->format('M d, Y') : '—' }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-people d-block fs-4 mb-1"></i>Not a member of any team.</div>
                    @endif
                </div>
            </div>

            {{-- Recent Activity --}}
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-clock-history me-2"></i>Recent Activity</div>
                <div class="card-body p-0">
                    @if($recentActivity->count())
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>Date</th><th>Action</th><th>Description</th></tr></thead>
                            <tbody>
                                @foreach($recentActivity as $log)
                                    <tr>
                                        <td class="text-nowrap"><small>{{ $log->created_at->format('M d, Y H:i') }}</small></td>
                                        <td><span class="badge bg-secondary">{{ $log->action }}</span></td>
                                        <td><small>{{ $log->description }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-clock-history d-block fs-4 mb-1"></i>No activity recorded.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Reset Password Modal --}}
    <div class="modal fade" id="resetPasswordModal" tabindex="-1">
        <div class="modal-dialog"><div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-key me-2"></i>Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('admin.users.reset-password', $user) }}">
                @csrf @method('PATCH')
                <div class="modal-body">
                    <div class="alert alert-info py-2 small">Resetting password for <strong>{{ $user->name }}</strong></div>
                    <div class="mb-3">
                        <label class="form-label">New Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="8">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning"><i class="bi bi-key me-1"></i>Reset Password</button>
                </div>
            </form>
        </div></div>
    </div>

@endsection
