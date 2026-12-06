<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceFulfillmentService
{
    public function markPaid(Invoice $invoice, ?string $gateway = null, ?string $paymentId = null): Invoice
    {
        $settled = DB::transaction(function () use ($invoice, $gateway, $paymentId): Invoice {
            $lockedInvoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($lockedInvoice->status === 'paid') {
                return $lockedInvoice;
            }

            if (in_array($lockedInvoice->status, ['cancelled', 'refunded'], true)) {
                throw new RuntimeException('Cancelled or refunded invoices cannot be marked as paid.');
            }

            $now = now();
            $lockedInvoice->update([
                'status' => 'paid',
                'paid_at' => $now,
                'gateway' => $gateway ?: ($lockedInvoice->gateway ?: 'manual'),
                'gateway_payment_id' => $paymentId ?: $lockedInvoice->gateway_payment_id,
            ]);

            if ($lockedInvoice->subscription) {
                $subscription = $lockedInvoice->subscription;

                Subscription::query()
                    ->where('workspace_id', $lockedInvoice->workspace_id)
                    ->where('id', '!=', $subscription->id)
                    ->whereIn('status', ['trialing', 'active', 'past_due'])
                    ->update(['status' => 'cancelled', 'cancelled_at' => $now]);

                $subUpdates = [
                    'status' => 'active',
                    'gateway' => $lockedInvoice->gateway,
                    'gateway_subscription_id' => $paymentId ?: $subscription->gateway_subscription_id,
                ];

                if ($subscription->status === 'pending' || ($subscription->ends_at && $subscription->ends_at->isPast())) {
                    $subUpdates['starts_at'] = $now;
                    $subUpdates['ends_at'] = $subscription->billing_cycle === 'yearly'
                        ? $now->copy()->addYear()
                        : $now->copy()->addMonth();
                }

                $subscription->update($subUpdates);
            }

            if ($lockedInvoice->workspace) {
                $lockedInvoice->workspace->update(['status' => 'active']);
            }

            if ($lockedInvoice->subscription?->coupon_id) {
                $coupon = Coupon::query()->lockForUpdate()->find($lockedInvoice->subscription->coupon_id);
                if ($coupon) {
                    $redemption = CouponRedemption::firstOrCreate(
                        [
                            'coupon_id' => $coupon->id,
                            'invoice_id' => $lockedInvoice->id,
                        ],
                        [
                            'workspace_id' => $lockedInvoice->workspace_id,
                            'subscription_id' => $lockedInvoice->subscription_id,
                            'redeemed_at' => $now,
                        ]
                    );

                    if ($redemption->wasRecentlyCreated) {
                        $coupon->increment('used_count');
                    }
                }
            }

            return $lockedInvoice->refresh()->load(['workspace.owner', 'plan', 'subscription']);
        });

        if ($settled->workspace?->owner?->email) {
            app(SaasLifecycleService::class)->sendTemplateEmail('invoice-paid', $settled->workspace->owner->email, [
                'name' => $settled->workspace->owner->name,
                'workspace' => $settled->workspace->name,
                'amount' => $settled->currency.' '.number_format((float) $settled->total, 2),
                'plan' => $settled->plan?->name ?? 'Plan',
            ]);
        }

        return $settled;
    }
}
