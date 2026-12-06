{{-- Shared request list table partial --}}
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request #</th>
                        @if($showRequester ?? true)
                            <th>Requester</th>
                        @endif
                        <th>Type</th>
                        <th>Items</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Needed By</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $req)
                        <tr>
                            <td>
                                <a href="{{ route('item-requests.show', $req) }}" class="fw-medium text-decoration-none">
                                    {{ $req->request_number }}
                                </a>
                            </td>
                            @if($showRequester ?? true)
                                <td>
                                    <div style="font-size:13px;">{{ $req->requester?->name ?? '—' }}</div>
                                    @if($req->department)
                                        <small class="text-muted">{{ $req->department->name }}</small>
                                    @endif
                                </td>
                            @endif
                            <td><span class="badge text-bg-light border text-secondary" style="font-size:11px;">{{ ucfirst($req->request_type) }}</span></td>
                            <td><span class="text-muted">{{ $req->items->count() }} item(s)</span></td>
                            <td><span class="badge bg-{{ $req->priority_badge }}">{{ $req->priority_label }}</span></td>
                            <td><span class="badge bg-{{ $req->status_badge }}">{{ $req->status_label }}</span></td>
                            <td>
                                @if($req->needed_by_date)
                                    <span class="{{ $req->needed_by_date->isPast() && !in_array($req->status, ['fulfilled','rejected','cancelled']) ? 'text-danger fw-semibold' : '' }}" style="font-size:13px;">
                                        {{ $req->needed_by_date->format('M d, Y') }}
                                    </span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td style="font-size:13px;">{{ $req->created_at->format('M d, Y') }}</td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="{{ route('item-requests.show', $req) }}" class="btn btn-outline-primary btn-sm" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    @if($req->canBeEdited() && ($req->requested_by === auth()->id() || auth()->user()->hasPermission('requests.view_all')))
                                        <a href="{{ route('item-requests.edit', $req) }}" class="btn btn-outline-secondary btn-sm" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($showRequester ?? true) ? 9 : 8 }}" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>No requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($requests->hasPages())
        <div class="card-footer border-top bg-white p-3">{{ $requests->links() }}</div>
    @endif
</div>
