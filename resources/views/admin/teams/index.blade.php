@extends('layouts.app')
@section('title', 'Team Management')
@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Team Management</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.settings') }}">Administration</a></li>
                    <li class="breadcrumb-item active">Teams</li>
                </ol>
            </nav>
        </div>
        <a href="{{ route('admin.teams.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New Team</a>
    </div>

    {{-- Filters --}}
    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('admin.teams.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <input type="text" name="search" class="form-control form-control-sm" placeholder="Search name, code..." value="{{ request('search') }}">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Status</option>
                        @foreach(['active','inactive','archived'] as $s)
                            <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.teams.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-header">
            <h5><i class="bi bi-people-fill me-2"></i>Teams ({{ $teams->total() }})</h5>
        </div>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Team</th>
                        <th>Code</th>
                        <th>Leader</th>
                        <th>Department</th>
                        <th>Members</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teams as $team)
                        <tr>
                            <td>
                                <a href="{{ route('admin.teams.show', $team) }}" class="text-decoration-none fw-medium">{{ $team->name }}</a>
                                @if($team->description)
                                    <br><small class="text-muted">{{ Str::limit($team->description, 50) }}</small>
                                @endif
                            </td>
                            <td><span class="font-monospace small">{{ $team->code }}</span></td>
                            <td><small>{{ $team->leader?->name ?? '—' }}</small></td>
                            <td><small>{{ $team->department?->name ?? '—' }}</small></td>
                            <td><span class="badge bg-primary">{{ $team->active_members_count }}</span></td>
                            <td><span class="badge bg-{{ $team->status_badge }}">{{ ucfirst($team->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.teams.show', $team) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.teams.edit', $team) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <form method="POST" action="{{ route('admin.teams.destroy', $team) }}" class="d-inline" onsubmit="return confirm('Delete this team?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people-fill fs-3 d-block mb-2"></i>No teams found.
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($teams->hasPages())
            <div class="p-3 border-top">{{ $teams->links() }}</div>
        @endif
    </div>

@endsection
