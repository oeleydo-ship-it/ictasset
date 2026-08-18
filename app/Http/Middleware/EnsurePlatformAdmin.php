<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePlatformAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        if ($request->session()->has('impersonator_id')) {
            return redirect()->route('dashboard')
                ->with('error', 'Stop impersonating before opening Superadmin.');
        }

        if (! auth()->user()->isPlatformAdmin()) {
            abort(403, 'Only the platform superadmin can access this area.');
        }

        return $next($request);
    }
}
