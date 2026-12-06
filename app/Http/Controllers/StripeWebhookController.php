<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Subscription;
use App\Services\InvoiceFulfillmentService;
use App\Services\StripeCheckoutService;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class StripeWebhookController extends Controller
{
    public function __construct(
        protected StripeCheckoutService $stripe,
        protected InvoiceFulfillmentService $fulfillment
    ) {}

    public function __invoke(Request $request): Response
    {
        $secret = $this->stripe->webhookSecret();

        if (! $secret || ! $this->signatureIsValid($request, $secret)) {
            return response('Invalid signature', 400);
        }

        $payload = $request->json()->all();
        $type = data_get($payload, 'type');
        $session = data_get($payload, 'data.object', []);
        $invoiceId = data_get($session, 'metadata.invoice_id') ?: data_get($session, 'client_reference_id');

        if ($type === 'checkout.session.expired' && $invoiceId) {
            $expiredInvoice = Invoice::query()->find($invoiceId);
            if ($expiredInvoice && $expiredInvoice->status === 'pending') {
                $expiredInvoice->update(['status' => 'cancelled']);
                if ($expiredInvoice->subscription && $expiredInvoice->subscription->status === 'pending') {
                    $expiredInvoice->subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);
                }
            }

            return response('Expired handled', 200);
        }

        if ($type !== 'checkout.session.completed') {
            return response('Ignored', 200);
        }

        if (! $invoiceId) {
            return response('No invoice', 200);
        }

        $invoice = Invoice::query()->find($invoiceId);

        if ($invoice && data_get($session, 'payment_status') === 'paid') {
            $metaWorkspaceId = data_get($session, 'metadata.workspace_id');
            if ($metaWorkspaceId !== null && (int) $metaWorkspaceId !== (int) $invoice->workspace_id) {
                return response('Workspace mismatch', 200);
            }

            $sessionCurrency = data_get($session, 'currency');
            if ($sessionCurrency !== null && strtolower((string) $sessionCurrency) !== strtolower($invoice->currency ?: 'usd')) {
                return response('Currency mismatch', 200);
            }

            $amountTotal = data_get($session, 'amount_total');
            $expectedUnits = $this->stripe->toMinorUnits((float) $invoice->total, $invoice->currency ?: 'usd');
            if ($amountTotal === null || (int) $amountTotal === $expectedUnits) {
                try {
                    $this->fulfillment->markPaid($invoice, 'stripe', data_get($session, 'id'));
                } catch (Throwable $e) {
                    Log::warning('Stripe webhook fulfillment rejected', ['invoice_id' => $invoice->id, 'message' => $e->getMessage()]);
                }
            }
        }

        return response('OK', 200);
    }

    public function success(Request $request): RedirectResponse
    {
        $sessionId = $request->string('session_id')->toString();

        if (! preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/', $sessionId)) {
            return redirect()->route('billing.index')->with('error', 'Missing or invalid Stripe session.');
        }

        try {
            $session = $this->stripe->retrieveSession($sessionId);
            $invoiceId = data_get($session, 'metadata.invoice_id') ?: data_get($session, 'client_reference_id');
            $invoice = $invoiceId ? Invoice::query()->find($invoiceId) : null;
            $workspaceId = WorkspaceContext::id();
            $amountTotal = data_get($session, 'amount_total');
            $expectedUnits = $invoice ? $this->stripe->toMinorUnits((float) $invoice->total, $invoice->currency ?: 'usd') : null;
            $sessionCurrency = data_get($session, 'currency');
            $currencyOk = ! $invoice || $sessionCurrency === null || strtolower((string) $sessionCurrency) === strtolower($invoice->currency ?: 'usd');

            if (
                $invoice
                && $workspaceId
                && (int) $invoice->workspace_id === (int) $workspaceId
                && data_get($session, 'payment_status') === 'paid'
                && $currencyOk
                && ($amountTotal === null || (int) $amountTotal === $expectedUnits)
            ) {
                $this->fulfillment->markPaid($invoice, 'stripe', data_get($session, 'id'));

                return redirect()->route('billing.index')->with('success', 'Payment received. Your subscription is active.');
            }
        } catch (Throwable $e) {
            Log::warning('Stripe success handler failed', ['message' => $e->getMessage()]);
        }

        return redirect()->route('billing.index')->with('error', 'Payment is still processing. If you were charged, refresh in a moment.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $workspaceId = WorkspaceContext::id();
        $invoiceId = $request->integer('invoice_id');

        if ($workspaceId && $invoiceId > 0) {
            $invoice = Invoice::query()
                ->where('workspace_id', $workspaceId)
                ->where('status', 'pending')
                ->find($invoiceId);

            if ($invoice) {
                $invoice->update(['status' => 'cancelled']);
                if ($invoice->subscription && $invoice->subscription->status === 'pending') {
                    Subscription::query()->whereKey($invoice->subscription_id)->update([
                        'status' => 'cancelled',
                        'cancelled_at' => now(),
                    ]);
                }
            }
        }

        return redirect()->route('billing.index')->with('error', 'Stripe Checkout was cancelled.');
    }

    protected function signatureIsValid(Request $request, string $secret): bool
    {
        $header = (string) $request->header('Stripe-Signature', '');
        $parts = [];

        foreach (explode(',', $header) as $item) {
            [$key, $value] = array_pad(explode('=', trim($item), 2), 2, null);
            if ($key && $value) {
                $parts[$key][] = $value;
            }
        }

        $timestamp = $parts['t'][0] ?? null;
        $signatures = $parts['v1'] ?? [];

        if (! $timestamp || $signatures === []) {
            return false;
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
