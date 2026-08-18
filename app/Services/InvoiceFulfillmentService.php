<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Invoice;

class InvoiceFulfillmentService
{
    public function markPaid(Invoice $invoice, ?string $gateway = null, ?string $paymentId = null): Invoice
    {
        if ($invoice->status === 'paid') {
            return $invoice;
        }

        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
            'gateway' => $gateway ?: ($invoice->gateway ?: 'manual'),
            'gateway_payment_id' => $paymentId ?: $invoice->gateway_payment_id,
        ]);

        if ($invoice->subscription) {
            $invoice->subscription->update([
                'status' => 'active',
                'gateway' => $invoice->gateway,
                'gateway_subscription_id' => $paymentId ?: $invoice->subscription->gateway_subscription_id,
            ]);
        }

        if ($invoice->workspace) {
            $invoice->workspace->update(['status' => 'active']);
        }

        if ($invoice->subscription?->coupon_id) {
            Coupon::query()->whereKey($invoice->subscription->coupon_id)->increment('used_count');
        }

        return $invoice->refresh();
    }
}
