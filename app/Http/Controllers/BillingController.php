<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\CouponRedemption;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Services\StripeCheckoutService;
use App\Services\WorkspaceFeatureService;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(
        WorkspaceQuotaService $quotaService,
        WorkspaceFeatureService $featureService
    ): View|RedirectResponse {
        if (PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $plans = Plan::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $subscription = $workspace->currentSubscription();
        $invoices = $workspace->invoices()->with('plan')->latest()->take(25)->get();
        $gateways = PaymentGateway::where('is_enabled', true)
            ->whereIn('slug', ['stripe', 'offline'])
            ->orderBy('sort_order')
            ->get();
        $offlineGateway = $gateways->firstWhere('slug', 'offline');
        $usage = $quotaService->usage($workspace);
        $features = $featureService->allFor($workspace);

        $graceEndsAt = null;
        if ($subscription && ! ($subscription->plan?->is_free) && $subscription->ends_at) {
            $graceEndsAt = $subscription->ends_at->copy()->addDays((int) ($subscription->plan?->grace_period_days ?? 7));
        }

        $downgradeWarnings = [];
        foreach ($plans as $plan) {
            $conflicts = $quotaService->downgradeConflicts($workspace, $plan);
            if ($conflicts !== []) {
                $downgradeWarnings[$plan->id] = $conflicts;
            }
        }

        return view('billing.index', compact(
            'workspace',
            'plans',
            'subscription',
            'invoices',
            'gateways',
            'offlineGateway',
            'usage',
            'features',
            'graceEndsAt',
            'downgradeWarnings'
        ));
    }

    public function subscribe(
        Request $request,
        StripeCheckoutService $stripe,
        WorkspaceQuotaService $quotaService
    ): RedirectResponse {
        if (PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $enabledGateways = PaymentGateway::where('is_enabled', true)->pluck('slug')->all();
        $allowedGateways = array_values(array_unique(array_merge(['manual'], array_intersect($enabledGateways, ['stripe', 'offline']))));

        $validated = $request->validate([
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'gateway' => ['nullable', 'string', Rule::in($allowedGateways)],
        ]);

        $plan = Plan::where('is_active', true)->findOrFail($validated['plan_id']);

        $conflicts = $quotaService->downgradeConflicts($workspace, $plan);
        if ($conflicts !== []) {
            return back()->with('error', 'Cannot switch to '.$plan->name.' because current workspace usage exceeds plan limits: '.implode('; ', $conflicts).'.');
        }

        $subtotal = $plan->priceFor($validated['billing_cycle']);
        $gateway = $validated['gateway'] ?? 'manual';

        $couponError = null;
        [$subscription, $invoice] = DB::transaction(function () use ($workspace, $plan, $validated, $subtotal, $gateway, &$couponError) {
            $discount = 0.0;
            $coupon = null;

            if (! empty($validated['coupon_code'])) {
                $coupon = Coupon::query()->lockForUpdate()->where('code', strtoupper($validated['coupon_code']))->first();
                if (! $coupon) {
                    $couponError = 'The coupon code is invalid or expired.';

                    return [null, null];
                }

                $error = $coupon->validationErrorFor($workspace, $plan, $subtotal);
                if ($error !== null) {
                    $couponError = $error;

                    return [null, null];
                }

                $discount = $coupon->discountAmount($subtotal);
            }

            $total = max($subtotal - $discount, 0);
            $isImmediatelyActive = $total <= 0 || $plan->is_free;

            // Cancel previous pending checkout attempts so duplicates don't pile up
            Invoice::query()
                ->where('workspace_id', $workspace->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            Subscription::query()
                ->where('workspace_id', $workspace->id)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            if ($isImmediatelyActive) {
                Subscription::query()
                    ->where('workspace_id', $workspace->id)
                    ->whereIn('status', ['trialing', 'active', 'past_due'])
                    ->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            }

            $hasPriorPaidOrActiveSub = Subscription::query()
                ->where('workspace_id', $workspace->id)
                ->whereIn('status', ['active', 'past_due'])
                ->exists();

            $trialEndsAt = (! $hasPriorPaidOrActiveSub && $workspace->status === 'trial' && $plan->trial_days > 0)
                ? now()->addDays((int) $plan->trial_days)
                : null;

            $subscription = Subscription::create([
                'workspace_id' => $workspace->id,
                'plan_id' => $plan->id,
                'coupon_id' => $coupon?->id,
                'status' => $isImmediatelyActive ? 'active' : 'pending',
                'billing_cycle' => $validated['billing_cycle'],
                'starts_at' => now(),
                'ends_at' => $validated['billing_cycle'] === 'yearly' ? now()->addYear() : now()->addMonth(),
                'trial_ends_at' => $trialEndsAt,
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
                    $redemption = CouponRedemption::firstOrCreate(
                        ['coupon_id' => $coupon->id, 'invoice_id' => $invoice->id],
                        [
                            'workspace_id' => $workspace->id,
                            'subscription_id' => $subscription->id,
                            'redeemed_at' => now(),
                        ]
                    );
                    if ($redemption->wasRecentlyCreated) {
                        $coupon->increment('used_count');
                    }
                }
            }

            return [$subscription, $invoice];
        });

        if ($couponError !== null || ! $invoice) {
            return back()->with('error', $couponError ?? 'Unable to apply coupon.');
        }

        if ((float) $invoice->total <= 0) {
            return redirect()->route('billing.index')->with('success', 'Subscription activated.');
        }

        if ($gateway === 'stripe') {
            try {
                $url = $stripe->createSession($invoice->load('plan'));

                return redirect()->away($url);
            } catch (\Throwable $e) {
                $invoice->update(['status' => 'cancelled']);
                $subscription->update(['status' => 'cancelled', 'cancelled_at' => now()]);

                return redirect()->route('billing.index')
                    ->with('error', $e->getMessage());
            }
        }

        $message = $gateway === 'offline'
            ? "Invoice {$invoice->number} created. Follow the offline transfer instructions below so SuperAdmin can mark it paid."
            : 'Subscription started. Complete payment to activate billing.';

        return redirect()->route('billing.index')->with('success', $message);
    }

    public function couponPreview(Request $request): JsonResponse
    {
        if (PlatformSetting::isSingleCompany()) {
            return response()->json(['valid' => false, 'message' => 'Billing is disabled in single-company mode.'], 400);
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $validated = $request->validate([
            'coupon_code' => ['required', 'string', 'max:50'],
            'plan_id' => ['required', Rule::exists('plans', 'id')->where('is_active', true)],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
        ]);

        $plan = Plan::findOrFail($validated['plan_id']);
        $subtotal = $plan->priceFor($validated['billing_cycle']);
        $coupon = Coupon::where('code', strtoupper($validated['coupon_code']))->first();

        if (! $coupon) {
            return response()->json(['valid' => false, 'message' => 'Coupon not found.']);
        }

        $error = $coupon->validationErrorFor($workspace, $plan, $subtotal);
        if ($error !== null) {
            return response()->json(['valid' => false, 'message' => $error]);
        }

        $discount = $coupon->discountAmount($subtotal);
        $total = max(0, $subtotal - $discount);

        return response()->json([
            'valid' => true,
            'message' => "Coupon {$coupon->code} applied.",
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'discount' => number_format($discount, 2, '.', ''),
            'total' => number_format($total, 2, '.', ''),
            'currency' => $plan->currency,
        ]);
    }

    public function cancelSubscription(): RedirectResponse
    {
        if (PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $subscription = $workspace->currentSubscription();
        if (! $subscription) {
            return back()->with('error', 'No active subscription to cancel.');
        }

        DB::transaction(function () use ($workspace, $subscription): void {
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
            ]);

            if ($workspace->status === 'active' || $workspace->status === 'trial') {
                $workspace->update(['status' => 'cancelled']);
            }
        });

        return redirect()->route('billing.index')->with('success', 'Subscription cancelled.');
    }

    public function invoicePdf(Invoice $invoice)
    {
        $workspace = WorkspaceContext::current();
        abort_unless($workspace && (int) $invoice->workspace_id === (int) $workspace->id, 404);

        $invoice->load(['workspace', 'plan', 'subscription']);

        $pdf = Pdf::loadView('billing.invoice-pdf', compact('invoice'));

        return $pdf->download("invoice-{$invoice->number}.pdf");
    }
}
