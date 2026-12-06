@extends('layouts.app')
@section('title', 'Software Licenses Report')
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Software Licenses Report</h5>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('reports.index') }}">Reports</a></li>
                    <li class="breadcrumb-item active">Software Licenses</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex gap-1">@include('reports.partials.export-buttons', ['reportType' => 'licenses'])</div>
    </div>

    <div class="card mb-3">
        <div class="card-body p-3">
            <form method="GET" action="{{ route('reports.licenses') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        @foreach(['active', 'expiring_soon', 'expired', 'partially_expired', 'exhausted', 'overused', 'suspended', 'inactive'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucwords(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-dark btn-sm"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('reports.licenses') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-x-lg"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="table-container">
        <div class="table-responsive">
            <table class="table table-sm">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Publisher</th>
                        <th>Category</th>
                        <th>Type</th>
                        <th>Seats (Used / Total)</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Expiry Date</th>
                        <th>Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($licenses as $license)
                        <tr>
                            <td>
                                <a href="{{ route('software-licenses.show', $license) }}" class="fw-medium text-decoration-none">{{ $license->name }}</a>
                            </td>
                            <td>{{ $license->publisher ?? '-' }}</td>
                            <td>{{ $license->category?->name ?? '-' }}</td>
                            <td>{{ ucfirst(str_replace('_', ' ', (string) ($license->license_type ?? '-'))) }}</td>
                            <td>{{ $license->used_seats }} / {{ $license->total_seats }}</td>
                            <td>{{ $license->available_seats }}</td>
                            <td><span class="badge bg-{{ $license->status_badge }}">{{ ucwords(str_replace('_', ' ', (string) $license->status)) }}</span></td>
                            <td>{{ $license->expiry_date?->format('M d, Y') ?? 'Perpetual' }}</td>
                            <td>${{ number_format($license->cost ?? 0, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No software licenses found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <p class="text-muted mt-2">Total: {{ $licenses->count() }} license(s) | Generated: {{ now()->format('M d, Y H:i') }}</p>
@endsection
