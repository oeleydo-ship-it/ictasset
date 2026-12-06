@extends('layouts.superadmin')
@section('title', 'Workspaces')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Workspaces</h5>
            <p class="text-muted mb-0">Tenant companies using the platform.</p>
        </div>
        <a href="{{ route('superadmin.workspaces.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>New workspace</a>
    </div>

    <div class="row g-3 mb-3">
        @foreach(['total' => 'Total', 'active' => 'Active', 'trial' => 'Trial', 'suspended' => 'Suspended'] as $key => $label)
            <div class="col-6 col-md-3">
                <div class="card text-center"><div class="card-body p-3">
                    <div class="fw-bold fs-4">{{ $summary[$key] }}</div>
                    <small class="text-muted">{{ $label }}</small>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card mb-3">
        <div class="card-body p-3">
            <form class="row g-2">
                <div class="col-md-4">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search workspaces">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All statuses</option>
                        @foreach(['trial','active','suspended','cancelled'] as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto"><button class="btn btn-dark btn-sm">Filter</button></div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Owner</th>
                        <th>Plan</th>
                        <th>Users</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($workspaces as $workspace)
                        <tr>
                            <td>
                                <a href="{{ route('superadmin.workspaces.show', $workspace) }}" class="fw-semibold">{{ $workspace->name }}</a>
                                <div class="small text-muted">{{ $workspace->email }}</div>
                            </td>
                            <td>{{ $workspace->owner?->name ?? '—' }}</td>
                            <td>{{ $workspace->activePlan()?->name ?? '—' }}</td>
                            <td>{{ $workspace->users_count }}</td>
                            <td><span class="badge bg-{{ $workspace->status_badge }}">{{ ucfirst($workspace->status) }}</span></td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('superadmin.workspaces.impersonate', $workspace) }}" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-primary btn-sm" title="Impersonate owner">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                </form>
                                <a href="{{ route('superadmin.workspaces.edit', $workspace) }}" class="btn btn-outline-secondary btn-sm">Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No workspaces found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($workspaces->hasPages())
            <div class="card-footer">{{ $workspaces->links() }}</div>
        @endif
    </div>
@endsection
