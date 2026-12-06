<?php

namespace App\Http\Controllers;

use App\Models\PlatformSetting;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkspaceSwitcherController extends Controller
{
    public function switch(Request $request, Workspace $workspace): RedirectResponse
    {
        $user = $request->user();

        if (! $user || PlatformSetting::isSingleCompany()) {
            return redirect()->route('dashboard');
        }

        abort_unless(
            $user->workspaces()->whereKey($workspace->id)->exists(),
            403,
            'You do not belong to that workspace.'
        );

        $user->forceFill(['current_workspace_id' => $workspace->id])->save();
        WorkspaceContext::set($workspace->id);

        return redirect()->route('dashboard')
            ->with('success', 'Switched workspace to '.$workspace->name.'.');
    }
}
