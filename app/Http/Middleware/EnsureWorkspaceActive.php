<?php

namespace App\Http\Middleware;

use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->isPlatformAdmin() || \App\Models\PlatformSetting::isSingleCompany()) {
            return $next($request);
        }

        if ($request->is('billing*') || $request->is('logout')) {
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

        return $next($request);
    }
}
