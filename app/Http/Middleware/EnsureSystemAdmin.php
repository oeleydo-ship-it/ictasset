<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSystemAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 403);
        abort_unless($user->isAdmin() || $user->isSuperAdmin(), 403);
        abort_if(
            PlatformSetting::isSaas()
                && (! $user->isPlatformAdmin() || $request->session()->has('impersonator_id')),
            403,
            'Only the platform administrator can manage shared system settings.',
        );

        return $next($request);
    }
}
