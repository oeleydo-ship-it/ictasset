<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PermissionMiddleware
{
    /**
     * Handle permission-based access control.
     * Usage: middleware('permission:assets.view') or middleware('permission:assets.view,assets.create')
     */
    public function handle(Request $request, Closure $next, ...$permissions): mixed
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Super Admin bypasses all permission checks
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check if user has any of the specified permissions
        if (!$user->hasAnyPermission($permissions)) {
            abort(403, 'Unauthorized. You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
