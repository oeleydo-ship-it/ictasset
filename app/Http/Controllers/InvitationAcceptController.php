<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationAcceptController extends Controller
{
    public function show(string $token): View
    {
        $invitation = WorkspaceInvitation::with(['workspace', 'inviter'])
            ->where('token', $token)
            ->firstOrFail();

        $existingUser = User::where('email', $invitation->email)->first();

        return view('invitations.accept', compact('invitation', 'existingUser'));
    }

    public function accept(Request $request, string $token, WorkspaceQuotaService $quota): RedirectResponse
    {
        $invitation = WorkspaceInvitation::with('workspace')
            ->where('token', $token)
            ->firstOrFail();

        if (! $invitation->isPending() || ! $invitation->workspace) {
            return redirect()->route('login')->with('error', 'This invitation link is invalid or has expired.');
        }

        $existingUser = User::where('email', $invitation->email)->first();

        if ($existingUser) {
            try {
                $user = $quota->withLock($invitation->workspace, 'users', 1, function () use ($invitation, $existingUser): User {
                    if (! $existingUser->workspaces()->whereKey($invitation->workspace_id)->exists()) {
                        $pivotRole = $invitation->role === 'admin' ? 'admin' : 'member';
                        $existingUser->workspaces()->attach($invitation->workspace_id, ['role' => $pivotRole]);
                    }
                    $existingUser->forceFill(['current_workspace_id' => $invitation->workspace_id])->save();

                    $invitation->update(['accepted_at' => now()]);

                    return $existingUser;
                });
            } catch (QuotaExceededException $e) {
                return back()->with('error', $e->getMessage());
            }

            auth()->login($user);
            $request->session()->regenerate();
            WorkspaceContext::set($invitation->workspace_id);

            return redirect()->route('dashboard')->with('success', 'You have joined '.$invitation->workspace->name.'.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $user = $quota->withLock($invitation->workspace, 'users', 1, function () use ($invitation, $validated): User {
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $invitation->email,
                    'password' => $validated['password'],
                    'role' => $invitation->role,
                    'status' => 'active',
                    'is_active' => true,
                    'current_workspace_id' => $invitation->workspace_id,
                    'password_changed_at' => now(),
                ]);

                $pivotRole = $invitation->role === 'admin' ? 'admin' : 'member';
                $user->workspaces()->attach($invitation->workspace_id, ['role' => $pivotRole]);

                if ($invitation->role_id) {
                    $user->roles()->syncWithoutDetaching([$invitation->role_id]);
                } elseif ($roleModel = Role::where('slug', $invitation->role)->first()) {
                    $user->roles()->syncWithoutDetaching([$roleModel->id]);
                }

                $invitation->update(['accepted_at' => now()]);

                return $user;
            });
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        auth()->login($user);
        $request->session()->regenerate();
        WorkspaceContext::set($invitation->workspace_id);

        return redirect()->route('dashboard')->with('success', 'Welcome to '.$invitation->workspace->name.'!');
    }
}
