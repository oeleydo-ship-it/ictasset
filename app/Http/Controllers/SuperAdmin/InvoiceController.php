<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoiceFulfillmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::with(['workspace', 'plan']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $invoices = $query->latest()->paginate(20)->withQueryString();

        return view('superadmin.invoices.index', compact('invoices'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['workspace', 'plan', 'subscription']);

        return view('superadmin.invoices.show', compact('invoice'));
    }

    public function markPaid(Invoice $invoice, InvoiceFulfillmentService $fulfillment): RedirectResponse
    {
        try {
            $fulfillment->markPaid($invoice, $invoice->gateway ?: 'manual');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Invoice marked as paid.');
    }

    public function cancel(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status !== 'pending') {
            return back()->with('error', 'Only pending invoices can be cancelled.');
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->update(['status' => 'cancelled']);
            if ($invoice->subscription && $invoice->subscription->status === 'pending') {
                $invoice->subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }
        });

        return back()->with('success', 'Invoice cancelled.');
    }

    public function refund(Invoice $invoice): RedirectResponse
    {
        if ($invoice->status !== 'paid') {
            return back()->with('error', 'Only paid invoices can be refunded.');
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->update(['status' => 'refunded']);
            if ($invoice->subscription && $invoice->subscription->status === 'active') {
                $invoice->subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }
        });

        return back()->with('success', 'Invoice marked as refunded.');
    }

    public function pdf(Invoice $invoice)
    {
        $invoice->load(['workspace', 'plan', 'subscription']);
        $pdf = Pdf::loadView('billing.invoice-pdf', compact('invoice'));

        return $pdf->download("invoice-{$invoice->number}.pdf");
    }
}
