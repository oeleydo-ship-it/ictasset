@extends('layouts.superadmin')
@section('title', $invoice->number)
@section('content')
    <div class="d-flex justify-content-between mb-3">
        <h5 class="fw-bold">{{ $invoice->number }}</h5>
        @if($invoice->status !== 'paid')
            <form method="POST" action="{{ route('superadmin.invoices.mark-paid', $invoice) }}">
                @csrf @method('PATCH')
                <button class="btn btn-success btn-sm">Mark paid</button>
            </form>
        @endif
    </div>
    <div class="card">
        <div class="card-body">
            <p><strong>Workspace:</strong> {{ $invoice->workspace?->name }}</p>
            <p><strong>Plan:</strong> {{ $invoice->plan?->name ?? '—' }}</p>
            <p><strong>Subtotal:</strong> {{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</p>
            <p><strong>Discount:</strong> {{ number_format($invoice->discount, 2) }}</p>
            <p><strong>Total:</strong> {{ $invoice->currency }} {{ number_format($invoice->total, 2) }}</p>
            <p><strong>Gateway:</strong> {{ $invoice->gateway ?: '—' }}</p>
            <p class="mb-0"><strong>Status:</strong> <span class="badge bg-{{ $invoice->status_badge }}">{{ $invoice->status }}</span></p>
        </div>
    </div>
@endsection
