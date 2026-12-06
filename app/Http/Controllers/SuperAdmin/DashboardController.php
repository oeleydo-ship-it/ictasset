<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;

class DashboardController extends Controller
{
    public function index()
    {
        $currency = PlatformSetting::get('currency', 'USD') ?: 'USD';

        $stats = [
            'workspaces' => Workspace::count(),
            'active_workspaces' => Workspace::where('status', 'active')->count(),
            'trial_workspaces' => Workspace::where('status', 'trial')->count(),
            'expiring_trials' => Workspace::where('status', 'trial')
                ->whereNotNull('trial_ends_at')
                ->whereBetween('trial_ends_at', [now(), now()->addDays(7)])
                ->count(),
            'users' => User::count(),
            'plans' => Plan::where('is_active', true)->count(),
            'mrr' => Subscription::where('status', 'active')
                ->where(function ($q): void {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
                })
                ->with('plan')
                ->get()
                ->sum(function (Subscription $subscription): float {
                    if (! $subscription->plan) {
                        return 0.0;
                    }

                    return $subscription->billing_cycle === 'yearly'
                        ? ((float) $subscription->plan->price_yearly) / 12
                        : (float) $subscription->plan->price_monthly;
                }),
            'pending_invoices' => Invoice::where('status', 'pending')->count(),
            'paid_invoices' => Invoice::where('status', 'paid')->sum('total'),
        ];

        $recentWorkspaces = Workspace::with(['owner', 'subscriptions.plan'])->latest()->take(8)->get();
        $recentInvoices = Invoice::with('workspace')->latest()->take(8)->get();

        return view('superadmin.dashboard', compact('stats', 'recentWorkspaces', 'recentInvoices', 'currency'));
    }
}
