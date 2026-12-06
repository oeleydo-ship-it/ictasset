<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeCheckoutService
{
    public function enabledGateway(): ?PaymentGateway
    {
        $gateway = PaymentGateway::query()
            ->where('slug', 'stripe')
            ->where('is_enabled', true)
            ->first();

        if (! $gateway || blank($gateway->credential('secret_key'))) {
            return null;
        }

        return $gateway;
    }

    public function createSession(Invoice $invoice): string
    {
        $gateway = $this->enabledGateway();

        if (! $gateway) {
            throw new RuntimeException('Stripe is not configured. Add a secret key in Superadmin → Payment Gateways.');
        }

        $secret = (string) $gateway->credential('secret_key');
        $base = 'https://api.stripe.com';

        $currency = strtolower($invoice->currency ?: 'usd');
        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->retry(2, 200, throw: false)
            ->withBasicAuth($secret, '')
            ->asForm()
            ->post($base.'/v1/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => route('billing.stripe.success').'?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('billing.stripe.cancel', ['invoice_id' => $invoice->id]),
                'client_reference_id' => (string) $invoice->id,
                'metadata[invoice_id]' => (string) $invoice->id,
                'metadata[workspace_id]' => (string) $invoice->workspace_id,
                'line_items[0][quantity]' => 1,
                'line_items[0][price_data][currency]' => $currency,
                'line_items[0][price_data][unit_amount]' => $this->toMinorUnits((float) $invoice->total, $currency),
                'line_items[0][price_data][product_data][name]' => ($invoice->plan?->name ?: 'ICT Asset').' subscription',
            ]);

        if ($response->failed()) {
            throw new RuntimeException('Stripe Checkout could not be created: '.$response->json('error.message', $response->body()));
        }

        $url = $response->json('url');

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('Stripe did not return a checkout URL.');
        }

        $invoice->update([
            'gateway' => 'stripe',
            'gateway_payment_id' => $response->json('id'),
        ]);

        return $url;
    }

    public function retrieveSession(string $sessionId): array
    {
        if (! preg_match('/^cs_(test|live)_[A-Za-z0-9]+$/', $sessionId)) {
            throw new RuntimeException('Invalid Stripe session identifier.');
        }

        $gateway = $this->enabledGateway();

        if (! $gateway) {
            throw new RuntimeException('Stripe is not configured.');
        }

        $response = Http::timeout(15)
            ->connectTimeout(5)
            ->retry(2, 200, throw: false)
            ->withBasicAuth((string) $gateway->credential('secret_key'), '')
            ->get('https://api.stripe.com/v1/checkout/sessions/'.$sessionId);

        if ($response->failed()) {
            throw new RequestException($response);
        }

        return $response->json();
    }

    public function toMinorUnits(float $amount, string $currency): int
    {
        $zeroDecimal = ['bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf'];
        if (in_array(strtolower($currency), $zeroDecimal, true)) {
            return (int) round($amount);
        }

        return (int) round($amount * 100);
    }

    public function webhookSecret(): ?string
    {
        return $this->enabledGateway()?->credential('webhook_secret');
    }
}
