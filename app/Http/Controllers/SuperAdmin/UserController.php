<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['currentWorkspace', 'workspaces']);

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->filled('workspace_id')) {
            $workspaceId = $request->integer('workspace_id');
            $query->where(function ($builder) use ($workspaceId) {
                $builder->where('current_workspace_id', $workspaceId)
                    ->orWhereHas('workspaces', fn ($workspaceQuery) => $workspaceQuery->where('workspaces.id', $workspaceId));
            });
        }

        if ($request->boolean('platform_admins')) {
            $query->where('is_platform_admin', true);
        }

        $users = $query->latest()->paginate(20)->withQueryString();
        $workspaces = Workspace::orderBy('name')->get(['id', 'name']);

        $summary = [
            'total' => User::count(),
            'platform_admins' => User::where('is_platform_admin', true)->count(),
            'active' => User::where('status', 'active')->count(),
        ];

        return view('superadmin.users.index', compact('users', 'workspaces', 'summary'));
    }

    public function create(): View
    {
        $workspaces = Workspace::orderBy('name')->get();
        $roles = Role::where('is_active', true)->orderBy('name')->get();

        return view('superadmin.users.create', compact('workspaces', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'workspace_id' => ['nullable', 'exists:workspaces,id'],
            'is_platform_admin' => ['nullable', 'boolean'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'role' => ['required', 'in:'.implode(',', User::getRoles())],
        ]);

        $user = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => $validated['status'],
            'is_active' => $validated['status'] === 'active',
            'current_workspace_id' => $validated['workspace_id'] ?? null,
        ]);
        $user->forceFill([
            'is_platform_admin' => $request->boolean('is_platform_admin'),
        ])->save();

        if (! empty($validated['workspace_id'])) {
            $user->workspaces()->syncWithoutDetaching([
                $validated['workspace_id'] => ['role' => $request->boolean('is_platform_admin') ? 'admin' : 'member'],
            ]);
        }

        $this->syncRbacRole($user, $validated['role'], $request->boolean('is_platform_admin'));

        return redirect()->route('superadmin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        $workspaces = Workspace::orderBy('name')->get();
        $user->load('workspaces');

        return view('superadmin.users.edit', compact('user', 'workspaces'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'workspace_id' => ['nullable', 'exists:workspaces,id'],
            'status' => ['required', 'in:active,inactive,suspended'],
            'role' => ['required', 'in:'.implode(',', User::getRoles())],
        ]);

        if ($user->id === auth()->id() && ! $request->boolean('is_platform_admin')) {
            return back()->with('error', 'You cannot remove your own superadmin access.');
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'status' => $validated['status'],
            'is_active' => $validated['status'] === 'active',
            'current_workspace_id' => $validated['workspace_id'] ?? $user->current_workspace_id,
        ])->forceFill([
            'is_platform_admin' => $request->boolean('is_platform_admin'),
        ])->save();

        if (! empty($validated['workspace_id'])) {
            $user->workspaces()->syncWithoutDetaching([$validated['workspace_id'] => ['role' => 'member']]);
        }

        $this->syncRbacRole($user, $validated['role'], $request->boolean('is_platform_admin'));

        return redirect()->route('superadmin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('superadmin.users.index')->with('success', 'User deleted successfully.');
    }

    private function syncRbacRole(User $user, string $legacyRole, bool $isPlatformAdmin): void
    {
        $slug = $isPlatformAdmin ? 'super-admin' : match ($legacyRole) {
            'admin', 'manager' => 'admin',
            'it_staff', 'technician' => 'technician',
            'helpdesk' => 'helpdesk',
            'viewer' => 'viewer',
            default => 'employee',
        };

        $role = Role::where('slug', $slug)->where('is_active', true)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }
    }
}
