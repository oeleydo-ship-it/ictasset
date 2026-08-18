<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\StripeCheckoutService;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (\App\Models\PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
        $subscription = $workspace->currentSubscription();
        $invoices = $workspace->invoices()->latest()->take(20)->get();
        $gateways = PaymentGateway::where('is_enabled', true)->orderBy('sort_order')->get();

        return view('billing.index', compact('workspace', 'plans', 'subscription', 'invoices', 'gateways'));
    }

    public function subscribe(Request $request, StripeCheckoutService $stripe): RedirectResponse
    {
        if (\App\Models\PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $validated = $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'gateway' => ['nullable', 'string'],
        ]);

        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);
        $subtotal = $plan->priceFor($validated['billing_cycle']);
        $discount = 0;
        $coupon = null;

        if (! empty($validated['coupon_code'])) {
            $coupon = Coupon::where('code', strtoupper($validated['coupon_code']))->first();
            if (! $coupon || ! $coupon->isValid()) {
                return back()->with('error', 'The coupon code is invalid or expired.');
            }
            $discount = $coupon->discountAmount($subtotal);
        }

        $total = max($subtotal - $discount, 0);
        $gateway = $validated['gateway'] ?? 'manual';

        $subscription = Subscription::create([
            'workspace_id' => $workspace->id,
            'plan_id' => $plan->id,
            'coupon_id' => $coupon?->id,
            'status' => $total <= 0 || $plan->is_free ? 'active' : 'trialing',
            'billing_cycle' => $validated['billing_cycle'],
            'starts_at' => now(),
            'ends_at' => $validated['billing_cycle'] === 'yearly' ? now()->addYear() : now()->addMonth(),
            'trial_ends_at' => $plan->trial_days ? now()->addDays($plan->trial_days) : null,
            'gateway' => $gateway,
        ]);

        $invoice = Invoice::create([
            'workspace_id' => $workspace->id,
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'tax' => 0,
            'total' => $total,
            'currency' => $plan->currency,
            'status' => $total <= 0 ? 'paid' : 'pending',
            'gateway' => $gateway,
            'paid_at' => $total <= 0 ? now() : null,
            'due_at' => now()->addDays(7),
        ]);

        if ($total <= 0) {
            $workspace->update(['status' => 'active']);
            if ($coupon) {
                $coupon->increment('used_count');
            }

            return redirect()->route('billing.index')->with('success', 'Subscription activated.');
        }

        if ($gateway === 'stripe') {
            try {
                $url = $stripe->createSession($invoice->load('plan'));

                return redirect()->away($url);
            } catch (\Throwable $e) {
                return redirect()->route('billing.index')
                    ->with('error', $e->getMessage());
            }
        }

        return redirect()->route('billing.index')
            ->with('success', 'Subscription started. Complete payment to activate billing.');
    }
}
