<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::with(['department', 'location', 'roles']);

        if ($workspaceId = WorkspaceContext::id()) {
            $query->forWorkspace($workspaceId);
        }

        $workspaceUsers = clone $query;

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('job_title', 'like', "%{$s}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        $summary = [
            'total' => (clone $workspaceUsers)->count(),
            'active' => (clone $workspaceUsers)->where('status', 'active')->count(),
            'inactive' => (clone $workspaceUsers)->where('status', 'inactive')->count(),
            'suspended' => (clone $workspaceUsers)->where('status', 'suspended')->count(),
        ];

        $departments = Department::where('status', 'active')->orderBy('name')->get();

        return view('admin.users.index', compact('users', 'summary', 'departments'));
    }

    public function create()
    {
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $roles = $this->assignableRolesQuery()->orderBy('name')->get();

        return view('admin.users.create', compact('departments', 'locations', 'employees', 'roles'));
    }

    public function store(Request $request)
    {
        $quotaService = app(WorkspaceQuotaService::class);
        if ($workspace = WorkspaceContext::current()) {
            if (! $quotaService->canCreateUser($workspace)) {
                return back()->withInput()->with('error', $quotaService->quotaExceededMessage($workspace, 'users'));
            }
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'avatar' => 'nullable|image|max:5120',
            'role' => 'required|in:'.implode(',', User::getRoles()),
            'phone' => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:255',
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'employee_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'status' => 'required|in:active,inactive,suspended',
            'roles' => 'nullable|array',
            'roles.*' => ['integer', $this->assignableRoleRule()],
        ]);

        if ($request->hasFile('avatar')) {
            if ($workspace && ! $quotaService->canUploadBytes($workspace, (int) $request->file('avatar')->getSize())) {
                return back()->withInput()->with('error', $quotaService->quotaExceededMessage($workspace, 'storage_mb'));
            }
            $validated['avatar'] = $request->file('avatar')->store('users/avatars', 'public');
        }

        $createUser = function () use ($validated): void {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'avatar' => $validated['avatar'] ?? null,
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'status' => $validated['status'],
                'is_active' => $validated['status'] === 'active',
                'password_changed_at' => now(),
                'current_workspace_id' => WorkspaceContext::id(),
            ]);

            if ($workspaceId = WorkspaceContext::id()) {
                $user->workspaces()->syncWithoutDetaching([$workspaceId => ['role' => 'member']]);
            }

            if (! empty($validated['roles'])) {
                $user->roles()->sync($validated['roles']);
            }

            AuditLog::log('user_created', $user, "User {$user->name} created");
        };

        try {
            if ($workspace) {
                $quotaService->withLock($workspace, 'users', 1, $createUser);
            } else {
                DB::transaction($createUser);
            }
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        $user->load(['department', 'location', 'linkedEmployee', 'roles.permissions', 'activeTeams']);

        $recentActivity = AuditLog::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhere(function ($q2) use ($user) {
                    $q2->where('model_type', User::class)->where('model_id', $user->id);
                });
        })->latest()->take(20)->get();

        return view('admin.users.show', compact('user', 'recentActivity'));
    }

    public function edit(User $user)
    {
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $roles = $this->assignableRolesQuery()->orderBy('name')->get();
        $user->load('roles');

        return view('admin.users.edit', compact('user', 'departments', 'locations', 'employees', 'roles'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'avatar' => 'nullable|image|max:5120',
            'role' => 'required|in:'.implode(',', User::getRoles()),
            'phone' => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:255',
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'employee_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'status' => 'required|in:active,inactive,suspended',
            'roles' => 'nullable|array',
            'roles.*' => ['integer', $this->assignableRoleRule()],
        ]);

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('users/avatars', 'public');
        }

        $oldValues = $user->only(['name', 'email', 'role', 'status', 'department_id', 'location_id']);

        DB::transaction(function () use ($validated, $user) {
            $user->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'avatar' => $validated['avatar'] ?? $user->avatar,
                'role' => $validated['role'],
                'phone' => $validated['phone'] ?? null,
                'job_title' => $validated['job_title'] ?? null,
                'department_id' => $validated['department_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'status' => $validated['status'],
                'is_active' => $validated['status'] === 'active',
            ]);

            $user->roles()->sync($validated['roles'] ?? []);
        });

        AuditLog::log('user_updated', $user, "User {$user->name} updated", $oldValues, $validated);

        return redirect()->route('admin.users.show', $user)->with('success', 'User updated successfully.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update([
            'password' => $request->password,
            'password_changed_at' => now(),
        ]);

        AuditLog::log('password_reset', $user, "Password reset for {$user->name} by ".auth()->user()->name);

        return redirect()->route('admin.users.show', $user)->with('success', 'Password reset successfully.');
    }

    public function changeStatus(Request $request, User $user)
    {
        $request->validate([
            'status' => 'required|in:active,inactive,suspended',
        ]);

        if ($user->id === auth()->id() && $request->status !== 'active') {
            return back()->with('error', 'You cannot suspend or deactivate your own account.');
        }

        $oldStatus = $user->status;

        $user->update([
            'status' => $request->status,
            'is_active' => $request->status === 'active',
        ]);

        AuditLog::log('status_changed', $user, "User {$user->name} status changed from {$oldStatus} to {$request->status}");

        return redirect()->route('admin.users.show', $user)->with('success', 'User status updated.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $userName = $user->name;

        DB::transaction(function () use ($user, $userName) {
            AuditLog::log('user_deleted', $user, "User {$userName} deleted");

            if ($user->employee_id) {
                Employee::where('id', $user->employee_id)->update(['user_id' => null]);
            }

            Employee::where('user_id', $user->id)->update(['user_id' => null]);

            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->roles()->detach();
            $user->directPermissions()->detach();
            $user->teams()->detach();
            $user->delete();
        });

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }

    private function canAssignSuperAdminRole(): bool
    {
        return (bool) (auth()->user()?->isPlatformAdmin() && ! request()->session()->has('impersonator_id'));
    }

    private function assignableRolesQuery()
    {
        return Role::query()
            ->where('is_active', true)
            ->when(! $this->canAssignSuperAdminRole(), fn ($q) => $q->where('slug', '!=', 'super-admin'));
    }

    private function assignableRoleRule()
    {
        return Rule::exists('roles', 'id')->where(function ($query) {
            $query->where('is_active', true);
            if (! $this->canAssignSuperAdminRole()) {
                $query->where('slug', '!=', 'super-admin');
            }
        });
    }
}
