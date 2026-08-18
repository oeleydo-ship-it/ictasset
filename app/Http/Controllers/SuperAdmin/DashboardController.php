<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'workspaces' => Workspace::count(),
            'active_workspaces' => Workspace::where('status', 'active')->count(),
            'trial_workspaces' => Workspace::where('status', 'trial')->count(),
            'users' => User::count(),
            'plans' => Plan::where('is_active', true)->count(),
            'mrr' => Subscription::where('status', 'active')->where('billing_cycle', 'monthly')
                ->with('plan')
                ->get()
                ->sum(fn (Subscription $subscription) => (float) $subscription->plan?->price_monthly),
            'pending_invoices' => Invoice::where('status', 'pending')->count(),
            'paid_invoices' => Invoice::where('status', 'paid')->sum('total'),
        ];

        $recentWorkspaces = Workspace::with('owner')->latest()->take(8)->get();
        $recentInvoices = Invoice::with('workspace')->latest()->take(8)->get();

        return view('superadmin.dashboard', compact('stats', 'recentWorkspaces', 'recentInvoices'));
    }
}
