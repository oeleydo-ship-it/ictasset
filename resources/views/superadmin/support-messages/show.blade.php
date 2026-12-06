@extends('layouts.superadmin')
@section('title', 'Support Inquiry #' . $message->id)
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">{{ $message->subject }}</h5>
            <small class="text-muted">Submitted {{ $message->created_at?->format('M j, Y \a\t H:i') }}</small>
        </div>
        <div class="d-flex gap-2">
            <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: ' . $message->subject) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-reply me-1"></i> Reply via Email
            </a>
            <a href="{{ route('superadmin.support-messages.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Back to Inbox
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <strong>{{ $message->name }}</strong>
                        <span class="text-muted ms-2">&lt;{{ $message->email }}&gt;</span>
                        @if($message->company)
                            <span class="badge bg-light text-dark border ms-2">{{ $message->company }}</span>
                        @endif
                    </div>
                    <span class="badge bg-{{ $message->status_badge }}">{{ $message->status_label }}</span>
                </div>
                <div class="card-body">
                    <div class="mb-3 small text-muted">
                        <strong>Topic:</strong> {{ $message->topic_label }}
                        @if($message->ip_address)
                            <span class="ms-3"><strong>IP:</strong> {{ $message->ip_address }}</span>
                        @endif
                        @if($message->resolved_at)
                            <span class="ms-3"><strong>Resolved:</strong> {{ $message->resolved_at->format('M j, Y H:i') }}</span>
                        @endif
                    </div>
                    <div class="p-3 bg-light rounded border" style="white-space: pre-wrap;">{{ $message->message }}</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <form method="POST" action="{{ route('superadmin.support-messages.update', $message) }}" class="card mb-3">
                @csrf @method('PATCH')
                <div class="card-header bg-white fw-semibold">Manage Inquiry</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            @foreach(\App\Models\ContactMessage::STATUSES as $key => $label)
                                <option value="{{ $key }}" @selected(old('status', $message->status) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Internal Admin Notes</label>
                        <textarea name="admin_notes" class="form-control" rows="5" placeholder="Add internal handling notes...">{{ old('admin_notes', $message->admin_notes) }}</textarea>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary btn-sm">Update Status &amp; Notes</button>
                </div>
            </form>

            <form method="POST" action="{{ route('superadmin.support-messages.destroy', $message) }}" onsubmit="return confirm('Delete this inquiry permanently?');">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                    <i class="bi bi-trash me-1"></i> Delete Inquiry
                </button>
            </form>
        </div>
    </div>
@endsection
