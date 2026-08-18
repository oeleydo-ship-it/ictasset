<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceFulfillmentService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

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

        if ($type !== 'checkout.session.completed') {
            return response('Ignored', 200);
        }

        $session = data_get($payload, 'data.object', []);
        $invoiceId = data_get($session, 'metadata.invoice_id') ?: data_get($session, 'client_reference_id');

        if (! $invoiceId) {
            return response('No invoice', 200);
        }

        $invoice = Invoice::query()->find($invoiceId);

        if ($invoice && data_get($session, 'payment_status') === 'paid') {
            $this->fulfillment->markPaid($invoice, 'stripe', data_get($session, 'id'));
        }

        return response('OK', 200);
    }

    public function success(Request $request): RedirectResponse
    {
        $sessionId = $request->string('session_id')->toString();

        if ($sessionId === '') {
            return redirect()->route('billing.index')->with('error', 'Missing Stripe session.');
        }

        try {
            $session = $this->stripe->retrieveSession($sessionId);
            $invoiceId = data_get($session, 'metadata.invoice_id') ?: data_get($session, 'client_reference_id');
            $invoice = $invoiceId ? Invoice::query()->find($invoiceId) : null;

            if ($invoice && data_get($session, 'payment_status') === 'paid') {
                $this->fulfillment->markPaid($invoice, 'stripe', data_get($session, 'id'));

                return redirect()->route('billing.index')->with('success', 'Payment received. Your subscription is active.');
            }
        } catch (\Throwable $e) {
            Log::warning('Stripe success handler failed', ['message' => $e->getMessage()]);
        }

        return redirect()->route('billing.index')->with('error', 'Payment is still processing. If you were charged, refresh in a moment.');
    }

    public function cancel(): RedirectResponse
    {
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
