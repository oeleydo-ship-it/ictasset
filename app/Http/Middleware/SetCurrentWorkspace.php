<?php

namespace App\Http\Middleware;

use App\Models\PlatformSetting;
use App\Services\MailConfigService;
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

        if ($request->routeIs('impersonation.stop')) {
            return $next($request);
        }

        abort_unless($user->is_active && ! in_array($user->status, ['inactive', 'suspended'], true), 403, 'This account is inactive.');

        if ($request->is('superadmin') || $request->is('superadmin/*')) {
            return $next($request);
        }

        if ($user->isPlatformAdmin() && ! $request->session()->has('impersonator_id') && $request->routeIs('audit-logs.index')) {
            return $next($request);
        }

        if (
            PlatformSetting::isSaas()
            && $user->isPlatformAdmin()
            && ! $request->session()->has('impersonator_id')
            && ! $request->is('logout')
            && ! $request->is('impersonation/*')
        ) {
            if ($request->routeIs('admin.updates.*', 'admin.roles.*', 'audit-logs.index')) {
                return $next($request);
            }

            return redirect()->route('superadmin.dashboard');
        }

        $workspaceId = $user->workspaces()->where('workspaces.id', $user->current_workspace_id)->value('workspaces.id')
            ?: $user->workspaces()->orderByPivot('id')->value('workspaces.id');

        abort_unless($workspaceId, 403, 'No workspace is assigned to this account.');

        if ($workspaceId && (int) $user->current_workspace_id !== (int) $workspaceId) {
            $user->forceFill(['current_workspace_id' => $workspaceId])->save();
        }

        if ($workspaceId) {
            WorkspaceContext::set((int) $workspaceId);
            MailConfigService::applyPlatformOrDefault();
        }

        try {
            return $next($request);
        } finally {
            WorkspaceContext::forget();
        }
    }
}
