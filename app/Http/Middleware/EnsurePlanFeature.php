<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Services\WorkspaceFeatureService;
use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlanFeature
{
    public function __construct(protected WorkspaceFeatureService $features) {}

    public function handle(Request $request, Closure $next, string $feature): Response
    {
        $user = $request->user();

        if (! $user || PlatformSetting::isSingleCompany()) {
            return $next($request);
        }

        if ($user->isPlatformAdmin() && ! $request->session()->has('impersonator_id')) {
            return $next($request);
        }

        $workspace = WorkspaceContext::current();

        if ($this->features->allows($workspace, $feature)) {
            return $next($request);
        }

        $message = $this->features->upgradeMessage($workspace, $feature);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $message,
                'feature' => $feature,
                'upgrade_url' => route('billing.index'),
            ], 403);
        }

        if ($user->isAdmin() && $request->isMethod('GET')) {
            return redirect()->route('billing.index')->with('warning', $message);
        }

        abort(403, $message);
    }
}
