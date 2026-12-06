@extends('layouts.superadmin')
@section('title', $invoice->number)
@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">{{ $invoice->number }}</h5>
        <div class="d-flex gap-2">
            <a href="{{ route('superadmin.invoices.pdf', $invoice) }}" class="btn btn-outline-secondary btn-sm">Download PDF</a>
            @if($invoice->status === 'pending')
                <form method="POST" action="{{ route('superadmin.invoices.mark-paid', $invoice) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-success btn-sm">Mark paid</button>
                </form>
                <form method="POST" action="{{ route('superadmin.invoices.cancel', $invoice) }}" onsubmit="return confirm('Cancel this invoice?');">
                    @csrf @method('PATCH')
                    <button class="btn btn-outline-danger btn-sm">Cancel</button>
                </form>
            @elseif($invoice->status === 'paid')
                <form method="POST" action="{{ route('superadmin.invoices.refund', $invoice) }}" onsubmit="return confirm('Mark this invoice as refunded?');">
                    @csrf @method('PATCH')
                    <button class="btn btn-outline-warning btn-sm">Mark Refunded</button>
                </form>
            @endif
        </div>
    </div>
    <div class="card">
        <div class="card-body">
            <p><strong>Workspace:</strong> {{ $invoice->workspace?->name }}</p>
            <p><strong>Plan:</strong> {{ $invoice->plan?->name ?? '—' }}</p>
            <p><strong>Subtotal:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</p>
            <p><strong>Discount:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->discount, 2) }}</p>
            <p><strong>Total:</strong> {{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</p>
            <p><strong>Gateway:</strong> {{ $invoice->gateway ?: '—' }}</p>
            @if($invoice->paid_at)
                <p><strong>Paid at:</strong> {{ $invoice->paid_at->format('M d, Y H:i') }}</p>
            @endif
            <p class="mb-0"><strong>Status:</strong> <span class="badge bg-{{ $invoice->status_badge }}">{{ ucfirst($invoice->status) }}</span></p>
        </div>
    </div>
@endsection
