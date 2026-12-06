<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function stop(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        $workspaceId = $request->session()->pull('impersonating_workspace_id');

        if (! $impersonatorId) {
            return redirect()->route('dashboard');
        }

        $impersonator = User::query()->find($impersonatorId);

        if (! $impersonator || ! $impersonator->isPlatformAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }

        AuditLog::create([
            'workspace_id' => $workspaceId ?: null,
            'user_id' => $impersonator->id,
            'action' => 'impersonation_stopped',
            'model_type' => Workspace::class,
            'model_id' => $workspaceId ?: null,
            'description' => 'Superadmin stopped impersonating workspace',
            'ip_address' => $request->ip(),
        ]);

        Auth::login($impersonator);
        $request->session()->regenerate();

        return redirect()->route('superadmin.workspaces.index')
            ->with('success', 'Stopped impersonating the workspace.');
    }
}
