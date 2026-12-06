<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isPlatformAdmin() || PlatformSetting::isSingleCompany()) {
            return $next($request);
        }

        if ($request->is('billing*') || $request->is('logout') || $request->routeIs('workspaces.switch')) {
            return $next($request);
        }

        $workspace = WorkspaceContext::current();

        if (! $workspace) {
            return redirect()->route('login')->with('error', 'No workspace is assigned to this account.');
        }

        if ($workspace->status === 'suspended') {
            abort(403, 'This workspace has been suspended. Contact support.');
        }

        if ($workspace->status === 'cancelled') {
            abort(403, 'This workspace subscription is cancelled.');
        }

        if ($workspace->status === 'trial' && $workspace->trial_ends_at !== null && $workspace->trial_ends_at->isPast()) {
            if ($user->isAdmin()) {
                return redirect()->route('billing.index')
                    ->with('warning', 'Your trial has expired. Please choose a plan to continue.');
            }

            abort(403, 'This workspace trial has expired. Please contact your administrator.');
        }

        if ($workspace->status === 'active') {
            $subscription = $workspace->currentSubscription();
            if ($subscription && ! ($subscription->plan?->is_free) && $subscription->ends_at !== null) {
                $graceDays = (int) ($subscription->plan?->grace_period_days ?? 7);
                $graceEndsAt = $subscription->ends_at->copy()->addDays($graceDays);

                if ($graceEndsAt->isPast()) {
                    if ($user->isAdmin()) {
                        return redirect()->route('billing.index')
                            ->with('warning', 'Your subscription has expired. Please renew your plan to continue.');
                    }

                    abort(403, 'This workspace subscription has expired. Please contact your administrator.');
                }
            }
        }

        return $next($request);
    }
}
