@extends('layouts.superadmin')
@section('title', 'Support Inbox')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Support &amp; Contact Inbox</h5>
            <p class="text-muted small mb-0">Inquiries submitted from the public Contact &amp; Support page.</p>
        </div>
        <a href="{{ route('saas.contact', ['preview' => 1]) }}" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-box-arrow-up-right me-1"></i> View Contact Page
        </a>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body p-3"><div class="fw-bold fs-4">{{ $counts['all'] }}</div><small class="text-muted">Total Inquiries</small></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body p-3"><div class="fw-bold fs-4 text-primary">{{ $counts['new'] }}</div><small class="text-muted">New</small></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body p-3"><div class="fw-bold fs-4 text-warning">{{ $counts['in_progress'] }}</div><small class="text-muted">In Progress</small></div></div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card text-center h-100"><div class="card-body p-3"><div class="fw-bold fs-4 text-success">{{ $counts['resolved'] }}</div><small class="text-muted">Resolved</small></div></div>
        </div>
    </div>

    <form method="GET" action="{{ route('superadmin.support-messages.index') }}" class="card mb-3">
        <div class="card-body row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small mb-1">Search</label>
                <input name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Name, email, company, subject">
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All statuses</option>
                    @foreach(\App\Models\ContactMessage::STATUSES as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small mb-1">Topic</label>
                <select name="topic" class="form-select form-select-sm">
                    <option value="">All topics</option>
                    @foreach(\App\Models\ContactMessage::TOPICS as $key => $label)
                        <option value="{{ $key }}" @selected(request('topic') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary btn-sm w-100">Filter</button>
                <a href="{{ route('superadmin.support-messages.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Sender</th>
                        <th>Topic</th>
                        <th>Subject</th>
                        <th>Status</th>
                        <th>Submitted</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $msg)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $msg->name }}</div>
                                <small class="text-muted">{{ $msg->email }} @if($msg->company) · {{ $msg->company }} @endif</small>
                            </td>
                            <td><span class="badge bg-light text-dark border">{{ $msg->topic_label }}</span></td>
                            <td>
                                <a href="{{ route('superadmin.support-messages.show', $msg) }}" class="fw-semibold text-decoration-none">
                                    {{ $msg->subject }}
                                </a>
                            </td>
                            <td><span class="badge bg-{{ $msg->status_badge }}">{{ $msg->status_label }}</span></td>
                            <td class="small text-muted">{{ $msg->created_at?->format('M j, Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('superadmin.support-messages.show', $msg) }}" class="btn btn-sm btn-outline-primary">Open</a>
                                <form method="POST" action="{{ route('superadmin.support-messages.destroy', $msg) }}" class="d-inline" onsubmit="return confirm('Delete this inquiry?');">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No support inquiries found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($messages->hasPages())
            <div class="card-footer bg-white">{{ $messages->links() }}</div>
        @endif
    </div>
@endsection
