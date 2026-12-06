@extends('layouts.app')
@section('title', 'My Profile')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">My Profile</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Profile</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('profile.edit') }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
    </div>

    <div class="row g-3">
        {{-- Profile Card --}}
        <div class="col-md-4">
            <div class="card">
                <div class="card-body text-center pt-4">
                    <div class="mb-3 position-relative d-inline-block">
                        @if($user->avatar)
                            <img src="{{ Storage::disk('public')->url($user->avatar) }}" class="rounded-circle" style="width:90px;height:90px;object-fit:cover;">
                        @else
                            <div style="width:90px;height:90px;background:linear-gradient(135deg,#4361ee,#6c83f5);border-radius:50%;display:inline-flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:32px;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <h5 class="fw-bold mb-1">{{ $user->name }}</h5>
                    <p class="text-muted mb-1">{{ $user->email }}</p>
                    @if($user->job_title)
                        <p class="text-muted small mb-1">{{ $user->job_title }}</p>
                    @endif
                    <span class="badge bg-{{ $user->role_badge }}">{{ \App\Models\User::getRoleLabel($user->role) }}</span>
                    <span class="badge bg-{{ $user->status_badge }}">{{ $user->status_label }}</span>

                    @if($user->roles->count())
                        <div class="mt-2">
                            @foreach($user->roles as $role)
                                <span class="badge border border-primary text-primary" style="font-size:10px;">{{ $role->name }}</span>
                            @endforeach
                        </div>
                    @endif

                    {{-- Avatar Upload --}}
                    <div class="mt-3">
                        <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" class="d-inline">
                            @csrf @method('PATCH')
                            <label for="avatarInput" class="btn btn-outline-primary btn-sm" style="cursor:pointer;">
                                <i class="bi bi-camera me-1"></i>Change Avatar
                            </label>
                            <input type="file" id="avatarInput" name="avatar" class="d-none" accept="image/*" onchange="this.form.submit()">
                        </form>
                    </div>
                </div>
                <ul class="list-group list-group-flush" style="font-size:13px;">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Phone</span><span>{{ $user->phone ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Department</span><span>{{ $user->department?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Location</span><span>{{ $user->location?->full_location ?? $user->location?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Last Login</span><span>{{ $user->last_login_at?->format('M d, Y H:i') ?? 'Never' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Password Changed</span><span>{{ $user->password_changed_at?->format('M d, Y') ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Member Since</span><span>{{ $user->created_at->format('M d, Y') }}</span></li>
                </ul>
            </div>

            {{-- Teams --}}
            @if($user->activeTeams->count())
                <div class="card mt-3">
                    <div class="card-header fw-semibold"><i class="bi bi-people me-2"></i>My Teams</div>
                    <ul class="list-group list-group-flush" style="font-size:13px;">
                        @foreach($user->activeTeams as $team)
                            <li class="list-group-item d-flex justify-content-between">
                                <span>{{ $team->name }} <small class="text-muted">({{ $team->code }})</small></span>
                                <small class="text-muted">{{ $team->pivot->role_in_team ?? 'Member' }}</small>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Change Password --}}
            <div class="card mt-3">
                <div class="card-header fw-semibold"><i class="bi bi-key me-2"></i>Change Password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.password') }}">
                        @csrf @method('PATCH')
                        <div class="mb-2">
                            <label class="form-label small">Current Password <span class="text-danger">*</span></label>
                            <input type="password" name="current_password" class="form-control form-control-sm @error('current_password') is-invalid @enderror" required>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-2">
                            <label class="form-label small">New Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control form-control-sm @error('password') is-invalid @enderror" required minlength="8">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label small">Confirm New Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required>
                        </div>
                        <button type="submit" class="btn btn-warning btn-sm w-100"><i class="bi bi-key me-1"></i>Change Password</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Activity --}}
        <div class="col-md-8">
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
                        <div class="text-center py-4 text-muted"><i class="bi bi-clock-history d-block fs-4 mb-1"></i>No recent activity.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

@endsection
