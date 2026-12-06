@extends('layouts.app')
@section('title', 'Maintenance Details')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Maintenance Record #{{ $maintenance->id }}</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('maintenance.index') }}">Maintenance</a></li>
                    <li class="breadcrumb-item active">#{{ $maintenance->id }}</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-2">
            @if(in_array($maintenance->status, ['scheduled','pending','ongoing','on_hold']) && auth()->user()?->hasPermission('maintenance.complete'))
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#completeModal"><i class="bi bi-check-lg me-1"></i>Complete</button>
            @endif
            @if(auth()->user()?->hasPermission('maintenance.edit'))
                <a href="{{ route('maintenance.edit', $maintenance) }}" class="btn btn-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
            @endif
            <a href="{{ route('maintenance.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
        </div>
    </div>

    <div class="row g-3">
        {{-- Basic Info --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-tools me-2 text-primary"></i>Maintenance Details</h6>
                @if($maintenance->title)
                    <div class="detail-row"><span class="detail-label">Title</span><span class="detail-value fw-medium">{{ $maintenance->title }}</span></div>
                @endif
                <div class="detail-row"><span class="detail-label">Asset</span><span class="detail-value">
                    @if($maintenance->asset && !$maintenance->asset->trashed())
                        <a href="{{ route('assets.show', $maintenance->asset) }}">{{ $maintenance->asset->asset_code }} — {{ $maintenance->asset->name }}</a>
                    @else
                        <span class="text-muted">{{ $maintenance->asset?->asset_code ?? '-' }} — {{ $maintenance->asset?->name ?? 'Deleted Asset' }}</span>
                    @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">Type</span><span class="detail-value">{{ $maintenance->type_label }}</span></div>
                <div class="detail-row"><span class="detail-label">Priority</span><span class="detail-value">
                    <span class="badge bg-{{ $maintenance->priority_badge }}">{{ ucfirst($maintenance->priority ?? 'medium') }}</span>
                </span></div>
                <div class="detail-row"><span class="detail-label">Status</span><span class="detail-value">
                    <span class="badge bg-{{ $maintenance->status_badge }}">{{ ucfirst(str_replace('_', ' ', $maintenance->status)) }}</span>
                    @if($maintenance->is_overdue) <small class="text-danger ms-1"><i class="bi bi-exclamation-triangle-fill"></i> Overdue</small> @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">Description</span><span class="detail-value">{{ $maintenance->description }}</span></div>
                @if($maintenance->issue_reported)
                    <div class="detail-row"><span class="detail-label">Issue Reported</span><span class="detail-value">{{ $maintenance->issue_reported }}</span></div>
                @endif
                <div class="detail-row"><span class="detail-label">Created By</span><span class="detail-value">{{ $maintenance->createdByUser?->name ?? '-' }}</span></div>
                @if($maintenance->previous_asset_status)
                    <div class="detail-row"><span class="detail-label">Previous Asset Status</span><span class="detail-value">{{ ucfirst($maintenance->previous_asset_status) }}</span></div>
                @endif
            </div>
        </div>

        {{-- Service & Cost --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-wrench me-2 text-primary"></i>Service & Cost</h6>
                <div class="detail-row"><span class="detail-label">Service Provider</span><span class="detail-value">{{ $maintenance->service_provider ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Technician</span><span class="detail-value">{{ $maintenance->technician ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Cost</span><span class="detail-value fw-medium">${{ number_format($maintenance->cost, 2) }}</span></div>
                <div class="detail-row"><span class="detail-label">Warranty Claim</span><span class="detail-value">
                    @if($maintenance->warranty_claim)
                        <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>Yes</span>
                        @if($maintenance->claim_number) — <code>{{ $maintenance->claim_number }}</code> @endif
                    @else
                        <span class="text-muted">No</span>
                    @endif
                </span></div>
                @if($maintenance->downtime_hours)
                    <div class="detail-row"><span class="detail-label">Downtime</span><span class="detail-value">{{ $maintenance->downtime_hours }} hours</span></div>
                @endif
            </div>
        </div>

        {{-- Dates --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-calendar-event me-2 text-primary"></i>Dates</h6>
                <div class="detail-row"><span class="detail-label">Start Date</span><span class="detail-value">{{ $maintenance->start_date->format('M d, Y') }}</span></div>
                <div class="detail-row"><span class="detail-label">Due Date</span><span class="detail-value">
                    @if($maintenance->due_date)
                        <span class="{{ $maintenance->is_overdue ? 'text-danger fw-bold' : '' }}">{{ $maintenance->due_date->format('M d, Y') }}</span>
                    @else
                        <span class="text-muted">Not set</span>
                    @endif
                </span></div>
                <div class="detail-row"><span class="detail-label">End Date</span><span class="detail-value">{{ $maintenance->end_date?->format('M d, Y') ?? '-' }}</span></div>
                <div class="detail-row"><span class="detail-label">Completion Date</span><span class="detail-value">{{ $maintenance->completion_date?->format('M d, Y') ?? '-' }}</span></div>
            </div>
        </div>

        {{-- Results --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-journal-check me-2 text-primary"></i>Results & Notes</h6>
                @if($maintenance->result)
                    <div class="detail-row"><span class="detail-label">Result</span><span class="detail-value">{{ $maintenance->result }}</span></div>
                @endif
                @if($maintenance->parts_replaced)
                    <div class="detail-row"><span class="detail-label">Parts Replaced</span><span class="detail-value">{{ $maintenance->parts_replaced }}</span></div>
                @endif
                @if($maintenance->notes)
                    <div class="detail-row"><span class="detail-label">Notes</span><span class="detail-value">{{ $maintenance->notes }}</span></div>
                @endif
                @if($maintenance->attachment)
                    <div class="detail-row"><span class="detail-label">Attachment</span><span class="detail-value">
                        <a href="{{ Storage::disk('public')->url($maintenance->attachment) }}" target="_blank"><i class="bi bi-paperclip me-1"></i>{{ basename($maintenance->attachment) }}</a>
                    </span></div>
                @endif
            </div>
        </div>

        {{-- Cost Summary --}}
        <div class="col-lg-6">
            <div class="detail-card">
                <h6 class="fw-semibold mb-3"><i class="bi bi-currency-dollar me-2 text-primary"></i>Asset Maintenance Cost Summary</h6>
                <div class="detail-row"><span class="detail-label">Total Records</span><span class="detail-value">{{ $costSummary['count'] }}</span></div>
                <div class="detail-row"><span class="detail-label">Total Cost</span><span class="detail-value fw-medium">${{ number_format($costSummary['total'], 2) }}</span></div>
                <div class="detail-row"><span class="detail-label">Average Cost</span><span class="detail-value">${{ number_format($costSummary['average'] ?? 0, 2) }}</span></div>
            </div>
        </div>

        {{-- Asset History --}}
        @if($assetHistory->count() > 0)
            <div class="col-lg-6">
                <div class="detail-card">
                    <h6 class="fw-semibold mb-3"><i class="bi bi-clock-history me-2 text-primary"></i>Other Maintenance for This Asset</h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Type</th><th>Date</th><th>Cost</th><th>Status</th></tr></thead>
                            <tbody>
                                @foreach($assetHistory as $h)
                                    <tr>
                                        <td><a href="{{ route('maintenance.show', $h) }}" class="small">{{ $h->type_label }}</a></td>
                                        <td class="small">{{ $h->start_date->format('M d, Y') }}</td>
                                        <td class="small">${{ number_format($h->cost, 2) }}</td>
                                        <td><span class="badge bg-{{ $h->status_badge }}">{{ ucfirst(str_replace('_',' ',$h->status)) }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Complete Modal --}}
    @if(in_array($maintenance->status, ['scheduled','pending','ongoing','on_hold']))
        <div class="modal fade" id="completeModal" tabindex="-1">
            <div class="modal-dialog"><div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Complete Maintenance</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="{{ route('maintenance.complete', $maintenance) }}">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info py-2 mb-3">
                            <strong>{{ $maintenance->asset?->asset_code ?? '-' }}</strong> — {{ $maintenance->asset?->name ?? 'Deleted Asset' }}<br>
                            <small>{{ $maintenance->type_label }} · Started {{ $maintenance->start_date->format('M d, Y') }}</small>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Completion Date</label>
                                <input type="date" name="completion_date" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Final Cost</label>
                                <input type="number" name="cost" class="form-control" value="{{ $maintenance->cost }}" step="0.01" min="0">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Downtime (hours)</label>
                                <input type="number" name="downtime_hours" class="form-control" value="{{ $maintenance->downtime_hours }}" step="0.5" min="0">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Result</label>
                                <textarea name="result" class="form-control" rows="2" placeholder="What was done, outcome..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Parts Replaced</label>
                                <textarea name="parts_replaced" class="form-control" rows="2" placeholder="List any parts replaced..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Mark Complete</button>
                    </div>
                </form>
            </div></div>
        </div>
    @endif
@endsection