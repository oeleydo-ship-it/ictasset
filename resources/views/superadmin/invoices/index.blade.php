@extends('layouts.superadmin')
@section('title', 'Invoices')
@section('content')
    <h5 class="fw-bold mb-3">Invoices</h5>
    <form class="mb-3">
        <select name="status" class="form-select form-select-sm w-auto d-inline" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['pending','paid','failed','refunded'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
    </form>
    <div class="card table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Number</th><th>Workspace</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td><a href="{{ route('superadmin.invoices.show', $invoice) }}">{{ $invoice->number }}</a></td>
                        <td>{{ $invoice->workspace?->name }}</td>
                        <td>{{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</td>
                        <td><span class="badge bg-{{ $invoice->status_badge }}">{{ $invoice->status }}</span></td>
                        <td><a href="{{ route('superadmin.invoices.show', $invoice) }}" class="btn btn-sm btn-outline-secondary">View</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-3">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($invoices->hasPages())<div class="card-footer">{{ $invoices->links() }}</div>@endif
    </div>
@endsection
