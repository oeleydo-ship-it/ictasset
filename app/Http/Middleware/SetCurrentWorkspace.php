<?php

namespace App\Http\Middleware;

use App\Support\WorkspaceContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetCurrentWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        WorkspaceContext::forget();

        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->is('superadmin') || $request->is('superadmin/*')) {
            return $next($request);
        }

        if (
            \App\Models\PlatformSetting::isSaas()
            && $user->isPlatformAdmin()
            && ! $request->session()->has('impersonator_id')
            && ! $request->is('logout')
            && ! $request->is('impersonation/*')
        ) {
            return redirect()->route('superadmin.dashboard');
        }

        $workspaceId = $user->current_workspace_id
            ?: $user->workspaces()->orderByPivot('id')->value('workspaces.id');

        if ($workspaceId && (int) $user->current_workspace_id !== (int) $workspaceId) {
            $user->forceFill(['current_workspace_id' => $workspaceId])->save();
        }

        if ($workspaceId) {
            WorkspaceContext::set((int) $workspaceId);
        }

        return $next($request);
    }
}
