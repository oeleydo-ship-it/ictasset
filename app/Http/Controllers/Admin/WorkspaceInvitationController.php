<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Models\WorkspaceInvitation;
use App\Services\SaasLifecycleService;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceInvitationController extends Controller
{
    public function index(): View
    {
        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        $invitations = $workspace->invitations()
            ->with(['inviter', 'assignedRole'])
            ->latest()
            ->paginate(20);

        $roles = Role::where('slug', '!=', 'admin')->orderBy('name')->get();
        $usage = app(WorkspaceQuotaService::class)->usage($workspace);

        return view('admin.invitations.index', compact('workspace', 'invitations', 'roles', 'usage'));
    }

    public function store(
        Request $request,
        WorkspaceQuotaService $quota,
        SaasLifecycleService $lifecycle
    ): RedirectResponse {
        $workspace = WorkspaceContext::current();
        abort_unless($workspace, 404);

        if (! $quota->canInviteUser($workspace)) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'users'));
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:'.implode(',', User::getRoles())],
            'role_id' => [
                'nullable',
                'integer',
                Rule::exists('roles', 'id')->where(fn ($q) => $q->whereNull('workspace_id')->orWhere('workspace_id', $workspace->id)),
            ],
        ]);

        $email = strtolower($validated['email']);

        $alreadyMember = User::query()
            ->forWorkspace($workspace->id)
            ->where('email', $email)
            ->exists();

        if ($alreadyMember) {
            return back()->withInput()->with('error', 'A user with that email already belongs to this workspace.');
        }

        $alreadyInvited = $workspace->invitations()
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($alreadyInvited) {
            return back()->withInput()->with('error', 'An active invitation has already been sent to that email.');
        }

        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'email' => $email,
            'role' => $validated['role'],
            'role_id' => $validated['role_id'] ?? null,
            'token' => Str::random(64),
            'invited_by' => auth()->id(),
            'expires_at' => now()->addDays(7),
        ]);

        $inviteUrl = route('invitations.show', $invitation->token);
        $lifecycle->sendTemplateEmail('welcome', $invitation->email, [
            'name' => $invitation->email,
            'workspace' => $workspace->name,
            'invite_url' => $inviteUrl,
        ]);

        AuditLog::log('invited', $workspace, "Invited {$invitation->email} to workspace '{$workspace->name}'");

        return redirect()->route('admin.invitations.index')
            ->with('success', "Invitation created for {$invitation->email}. Shareable link: {$inviteUrl}");
    }

    public function destroy(WorkspaceInvitation $invitation): RedirectResponse
    {
        $workspace = WorkspaceContext::current();
        abort_unless($workspace && (int) $invitation->workspace_id === (int) $workspace->id, 404);

        $invitation->delete();

        return back()->with('success', 'Invitation revoked.');
    }
}
