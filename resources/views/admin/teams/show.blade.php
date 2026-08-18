@extends('layouts.app')
@section('title', 'Team Details')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $team->name }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.teams.index') }}">Teams</a></li>
                    <li class="breadcrumb-item active">{{ $team->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#teamLeaderModal"><i class="bi bi-person-badge me-1"></i>{{ $team->leader ? 'Change Leader' : 'Add Leader' }}</button>
            <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#teamMembersModal"><i class="bi bi-person-plus me-1"></i>Add Members</button>
            <a href="{{ route('admin.teams.edit', $team) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-2"></i>Team Info</div>
                <ul class="list-group list-group-flush" style="font-size:13px;">
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Name</span><span class="fw-medium">{{ $team->name }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Code</span><span class="font-monospace">{{ $team->code }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Status</span><span class="badge bg-{{ $team->status_badge }}">{{ ucfirst($team->status) }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Leader</span><span>{{ $team->leader?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Department</span><span>{{ $team->department?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Location</span><span>{{ $team->location?->full_location ?? $team->location?->name ?? '—' }}</span></li>
                    <li class="list-group-item d-flex justify-content-between"><span class="text-muted">Created</span><span>{{ $team->created_at->format('M d, Y') }}</span></li>
                </ul>
                @if($team->description)
                    <div class="card-body border-top"><small class="text-muted">{{ $team->description }}</small></div>
                @endif
            </div>
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center fw-semibold"><span><i class="bi bi-people me-2"></i>Members ({{ $team->activeMembers->count() }})</span><button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#teamMembersModal"><i class="bi bi-person-plus me-1"></i>Add Members</button></div>
                <div class="card-body p-0">
                    @if($team->activeMembers->count())
                        <table class="table mb-0" style="font-size:13px;">
                            <thead class="bg-light"><tr><th>User</th><th>Role in Team</th><th>Department</th><th>Joined</th></tr></thead>
                            <tbody>
                                @foreach($team->activeMembers as $member)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.users.show', $member) }}">{{ $member->name }}</a>
                                            <br><small class="text-muted">{{ $member->email }}</small>
                                        </td>
                                        <td><small>{{ $member->pivot->role_in_team ?? '—' }}</small></td>
                                        <td><small>{{ $member->department?->name ?? '—' }}</small></td>
                                        <td><small>{{ $member->pivot->joined_at ? \Carbon\Carbon::parse($member->pivot->joined_at)->format('M d, Y') : '—' }}</small></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-4 text-muted"><i class="bi bi-people d-block fs-4 mb-1"></i>No members in this team.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="teamLeaderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.teams.update-leader', $team) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-badge me-2"></i>{{ $team->leader ? 'Change Leader' : 'Add Leader' }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label">Team Leader</label>
                        <select name="leader_id" id="teamLeaderSelect" class="form-select">
                            <option value="">— None —</option>
                            @foreach($users as $user)
                                <option value="{{ $user->id }}" {{ $team->leader_id == $user->id ? 'selected' : '' }}>{{ $user->name }} ({{ $user->email }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Leader</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="teamMembersModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.teams.add-members', $team) }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add Members</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @php $activeMemberIds = $team->activeMembers->pluck('id')->toArray(); @endphp
                        <label class="form-label">Select Users</label>
                        <select name="members[]" id="teamMembersSelect" class="form-select" multiple>
                            @foreach($users as $user)
                                @if(!in_array($user->id, $activeMemberIds))
                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $user->email }})</option>
                                @endif
                            @endforeach
                        </select>
                        <div class="form-text">Only users who are not already active team members are shown here.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Add Selected Members</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (window.TomSelect) {
        if (document.getElementById('teamLeaderSelect')) {
            new TomSelect('#teamLeaderSelect', { create: false, allowEmptyOption: true, placeholder: 'Select leader' });
        }
        if (document.getElementById('teamMembersSelect')) {
            new TomSelect('#teamMembersSelect', { create: false, plugins: ['remove_button'], placeholder: 'Select members' });
        }
    }
});
</script>

@endsection
