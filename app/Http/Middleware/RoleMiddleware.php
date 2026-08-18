<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    /**
     * Handle role-based access control.
     * Usage: middleware('role:admin') or middleware('role:admin,it_staff')
     */
    public function handle(Request $request, Closure $next, ...$roles): mixed
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Super Admin bypasses all role checks
        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        // Check legacy role field
        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        // Check RBAC roles (slug-based)
        if ($user->roles()->whereIn('slug', $roles)->exists()) {
            return $next($request);
        }

        abort(403, 'Unauthorized. You do not have permission to access this resource.');
    }
}
