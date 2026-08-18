<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\InvoiceFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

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
        $fulfillment->markPaid($invoice, $invoice->gateway ?: 'manual');

        return back()->with('success', 'Invoice marked as paid.');
    }
}
