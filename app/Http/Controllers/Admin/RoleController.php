<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\WorkspaceContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount([
            'users' => fn (Builder $users): Builder => $users->when(WorkspaceContext::id(), fn (Builder $query, int $workspaceId): Builder => $query->forWorkspace($workspaceId)),
            'permissions',
        ])->orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        return view('admin.roles.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        if (! empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);
        }

        AuditLog::log('role_created', $role, "Role {$role->name} created");

        return redirect()->route('admin.roles.index')->with('success', 'Role created successfully.');
    }

    public function show(Role $role): View
    {
        $role->load([
            'permissions',
            'users' => function (BelongsToMany $users): void {
                if ($workspaceId = WorkspaceContext::id()) {
                    $users->forWorkspace($workspaceId);
                }
            },
        ]);
        $permissionsByModule = $role->permissions->groupBy('module');

        return view('admin.roles.show', compact('role', 'permissionsByModule'));
    }

    public function edit(Role $role)
    {
        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');
        $rolePermIds = $role->permissions()->pluck('permissions.id')->toArray();

        return view('admin.roles.edit', compact('role', 'permissions', 'rolePermIds'));
    }

    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,'.$role->id,
            'description' => 'nullable|string|max:500',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $oldPerms = $role->permissions()->pluck('permissions.id')->toArray();

        $role->update([
            'name' => $validated['name'],
            'slug' => $role->is_system ? $role->slug : Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        AuditLog::log('role_updated', $role, "Role {$role->name} updated", ['permissions' => $oldPerms], ['permissions' => $validated['permissions'] ?? []]);

        return redirect()->route('admin.roles.show', $role)->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->with('error', 'System roles cannot be deleted.');
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Cannot delete a role that is assigned to users.');
        }

        $roleName = $role->name;
        $role->permissions()->detach();
        $role->delete();

        AuditLog::log('role_deleted', null, "Role {$roleName} deleted");

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted successfully.');
    }

    // Assign/manage user permissions directly
    public function userPermissions(User $user)
    {
        $user->load(['roles.permissions', 'directPermissions']);
        $permissions = Permission::orderBy('module')->orderBy('name')->get()->groupBy('module');

        $rolePermIds = $user->roles->flatMap(fn ($r) => $r->permissions->pluck('id'))->unique()->toArray();
        $directGrants = $user->directPermissions()->wherePivot('type', 'grant')->pluck('permissions.id')->toArray();
        $directRevokes = $user->directPermissions()->wherePivot('type', 'revoke')->pluck('permissions.id')->toArray();
        $effectivePermissionIds = $user->getAllPermissions()->pluck('id')->toArray();

        return view('admin.roles.user-permissions', compact('user', 'permissions', 'rolePermIds', 'directGrants', 'directRevokes', 'effectivePermissionIds'));
    }

    public function updateUserPermissions(Request $request, User $user)
    {
        $request->validate([
            'grants' => 'nullable|array',
            'grants.*' => 'exists:permissions,id',
            'revokes' => 'nullable|array',
            'revokes.*' => 'exists:permissions,id',
        ]);

        $grants = $request->input('grants', []);
        $revokes = $request->input('revokes', []);

        if (! empty(array_intersect($grants, $revokes))) {
            return back()->with('error', 'The same permission cannot be granted and revoked at the same time.')->withInput();
        }

        // Clear existing direct permissions
        $user->directPermissions()->detach();

        // Attach grants
        foreach ($grants as $permId) {
            $user->directPermissions()->attach($permId, ['type' => 'grant']);
        }

        // Attach revokes
        foreach ($revokes as $permId) {
            $user->directPermissions()->attach($permId, ['type' => 'revoke']);
        }

        AuditLog::log('user_permissions_updated', $user, "Direct permissions updated for {$user->name}", null, ['grants' => $grants, 'revokes' => $revokes]);

        return redirect()->route('admin.users.show', $user)->with('success', 'Individual access updated successfully.');
    }
}
