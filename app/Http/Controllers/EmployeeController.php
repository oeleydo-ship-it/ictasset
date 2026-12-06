<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:employees.view', only: ['index', 'show']),
            new Middleware('permission:employees.create', only: ['create', 'store']),
            new Middleware('permission:employees.edit', only: ['edit', 'update']),
            new Middleware('permission:employees.delete', only: ['destroy']),
        ];
    }

    // ─── Index ────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Employee::with(['department', 'location', 'manager', 'team', 'user'])
            ->withCount('activeAssignments');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('employee_code', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('job_title', 'like', "%{$s}%")
                    ->orWhere('designation', 'like', "%{$s}%");
            });
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('team_id')) {
            $query->where('team_id', $request->team_id);
        }
        if ($request->filled('manager_id')) {
            $query->where('manager_id', $request->manager_id);
        }
        if ($request->filled('employment_type')) {
            $query->where('employment_type', $request->employment_type);
        }
        if ($request->filled('has_login')) {
            $request->has_login == '1'
                ? $query->whereNotNull('user_id')
                : $query->whereNull('user_id');
        }

        $employees = $query->orderBy('name')->paginate(20)->withQueryString();

        $summary = [
            'total' => Employee::count(),
            'active' => Employee::where('status', 'active')->count(),
            'on_leave' => Employee::where('status', 'on_leave')->count(),
            'inactive' => Employee::whereIn('status', ['inactive', 'resigned', 'terminated'])->count(),
        ];

        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $teams = Team::orderBy('name')->get(['id', 'name']);
        $managers = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('employees.index', compact('employees', 'summary', 'departments', 'locations', 'teams', 'managers'));
    }

    // ─── Show ─────────────────────────────────────────────────────

    public function show(Employee $employee)
    {
        $employee->load([
            'user', 'department', 'location', 'manager', 'team',
            'assignments' => fn ($q) => $q->with(['asset.category', 'asset.brand', 'assignedByUser'])->latest('assigned_date'),
            'licenseAssignments' => fn ($q) => $q->with('softwareLicense')->latest('assigned_at'),
        ]);

        $activeAssignments = $employee->assignments->where('status', 'assigned');
        $historyAssignments = $employee->assignments->whereNotIn('status', ['assigned']);
        $pendingReturns = $employee->assignments->where('status', 'assigned')
            ->whereNotNull('expected_return_date')
            ->where('expected_return_date', '<', now());

        $activeLicenses = $employee->activeLicenseAssignments()->with('softwareLicense')->get();

        $activityLog = AuditLog::where(function ($q) use ($employee) {
            $q->where(function ($q2) use ($employee) {
                $q2->where('model_type', Employee::class)->where('model_id', $employee->id);
            })->orWhere(function ($q2) use ($employee) {
                $q2->where('model_type', Assignment::class)
                    ->whereIn('model_id', $employee->assignments->pluck('id'));
            });
        })->with('user')->latest()->take(30)->get();

        return view('employees.show', compact(
            'employee', 'activeAssignments', 'historyAssignments',
            'pendingReturns', 'activeLicenses', 'activityLog'
        ));
    }

    // ─── Create / Store ───────────────────────────────────────────

    public function create()
    {
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $teams = Team::orderBy('name')->get(['id', 'name']);
        $managers = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('employees.create', compact('departments', 'locations', 'teams', 'managers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeAccountChanges($request);

        $quota = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();

        if ($workspace && ! $quota->canCreate($workspace, 'employees')) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'employees'));
        }

        if ($workspace && $request->boolean('create_user_account') && ! $quota->canCreateUser($workspace)) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'users'));
        }

        $rules = $this->validationRules();

        if ($request->boolean('create_user_account')) {
            $rules['email'] = 'required|email|max:255|unique:users,email';
            $rules['user_password'] = 'required|string|min:8';
            $rules['user_role'] = 'required|in:'.implode(',', User::getRoles());
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            if ($workspace && ! $quota->canUploadBytes($workspace, (int) $request->file('photo')->getSize())) {
                return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'storage_mb'));
            }
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        // Build display name
        if (! empty($validated['first_name'])) {
            $validated['name'] = trim(collect([$validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'] ?? null])->filter()->implode(' '));
        }

        $createEmployee = function () use ($request, $validated, $workspace, $quota): Employee {
            if ($workspace && ! $quota->canCreate($workspace, 'employees')) {
                throw new QuotaExceededException($quota->quotaExceededMessage($workspace, 'employees'));
            }

            $userId = null;
            if ($request->boolean('create_user_account')) {
                if ($workspace && ! $quota->canCreateUser($workspace)) {
                    throw new QuotaExceededException($quota->quotaExceededMessage($workspace, 'users'));
                }
                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => Hash::make($validated['user_password']),
                    'role' => $validated['user_role'],
                    'phone' => $validated['phone'] ?? null,
                    'is_active' => true,
                    'status' => 'active',
                    'current_workspace_id' => WorkspaceContext::id(),
                ]);
                $user->workspaces()->attach(WorkspaceContext::id(), ['role' => 'member']);
                $this->syncUserRoleAccess($user, $validated['user_role'] ?? null);
                $userId = $user->id;
            }

            $fields = collect($validated)->except(['create_user_account', 'user_role', 'user_password'])->toArray();
            $fields['user_id'] = $userId;
            $fields['status'] = $fields['status'] ?? 'active';

            return Employee::create($fields);
        };

        try {
            $employee = $workspace
                ? $quota->withLock($workspace, 'employees', 1, $createEmployee)
                : DB::transaction($createEmployee);
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLog::log('created', $employee, "Employee '{$employee->display_name}' was created");

        return redirect()->route('employees.show', $employee)->with('success', 'Employee created successfully.');
    }

    // ─── Edit / Update ────────────────────────────────────────────

    public function edit(Employee $employee)
    {
        $employee->load('user.roles');
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $teams = Team::orderBy('name')->get(['id', 'name']);
        $managers = Employee::where('status', 'active')->where('id', '!=', $employee->id)->orderBy('name')->get(['id', 'name']);

        return view('employees.edit', compact('employee', 'departments', 'locations', 'teams', 'managers'));
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorizeAccountChanges($request);

        $employee->load('user.roles');
        $quota = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();

        if ($workspace && $request->boolean('create_user_account') && ! $employee->user_id && ! $quota->canCreateUser($workspace)) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'users'));
        }

        $rules = $this->validationRules($employee);

        if ($request->boolean('create_user_account') && ! $employee->user_id) {
            $rules['email'] = 'required|email|max:255|unique:users,email';
            $rules['user_password'] = 'required|string|min:8';
            $rules['user_role'] = 'required|in:'.implode(',', User::getRoles());
        } elseif ($employee->user_id) {
            $rules['email'] = ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->user_id)];
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            if ($workspace && ! $quota->canUploadBytes($workspace, (int) $request->file('photo')->getSize())) {
                return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'storage_mb'));
            }
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        // Build display name from parts if provided
        if (! empty($validated['first_name'])) {
            $validated['name'] = trim(collect([$validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'] ?? null])->filter()->implode(' '));
        }

        try {
            $persistUpdate = function () use ($request, $employee, $validated): void {
                // Create new user account
                if ($request->boolean('create_user_account') && ! $employee->user_id) {
                    $user = User::create([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => Hash::make($validated['user_password']),
                        'role' => $validated['user_role'],
                        'is_active' => true,
                        'status' => 'active',
                        'current_workspace_id' => WorkspaceContext::id(),
                    ]);
                    $user->workspaces()->attach(WorkspaceContext::id(), ['role' => 'member']);
                    $this->syncUserRoleAccess($user, $validated['user_role'] ?? null);
                    $employee->user_id = $user->id;
                }

                // Update existing linked user
                if ($employee->user_id && $employee->user && $this->canManageUserAccounts()) {
                    abort_unless(User::forWorkspace(WorkspaceContext::id())->whereKey($employee->user_id)->exists(), 404);

                    $userUpdate = ['name' => $validated['name'], 'phone' => $validated['phone'] ?? null];
                    if (! empty($validated['email'])) {
                        $userUpdate['email'] = $validated['email'];
                    }
                    if (! empty($validated['user_role'])) {
                        $userUpdate['role'] = $validated['user_role'];
                    }
                    if (! empty($validated['user_password'])) {
                        $userUpdate['password'] = Hash::make($validated['user_password']);
                    }
                    $employee->user->update($userUpdate);
                    if (! empty($validated['user_role'])) {
                        $this->syncUserRoleAccess($employee->user, $validated['user_role']);
                    }
                }

                $fields = collect($validated)->except(['create_user_account', 'user_role', 'user_password'])->toArray();
                $employee->update($fields);
            };

            if ($workspace && $request->boolean('create_user_account') && ! $employee->user_id) {
                $quota->withLock($workspace, 'users', 1, $persistUpdate);
            } else {
                DB::transaction($persistUpdate);
            }
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        AuditLog::log('updated', $employee, "Employee '{$employee->display_name}' was updated");

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated successfully.');
    }

    // ─── Destroy ──────────────────────────────────────────────────

    public function destroy(Employee $employee)
    {
        if ($employee->assignments()->whereIn('status', ['assigned', 'deployed'])->exists()) {
            return back()->with('error', 'Cannot delete employee with active asset assignments. Return their assets first.');
        }

        DB::transaction(function () use ($employee): void {
            User::query()->where('employee_id', $employee->id)->update(['employee_id' => null]);

            if ($employee->photo && Storage::disk('public')->exists($employee->photo)) {
                Storage::disk('public')->delete($employee->photo);
            }

            AuditLog::log('deleted', $employee, "Employee '{$employee->display_name}' was deleted");
            $employee->delete();
        });

        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }

    // ─── Validation ───────────────────────────────────────────────

    private function validationRules(?Employee $employee = null): array
    {
        $codeUnique = ['required', 'string', 'max:50', WorkspaceRules::unique(Employee::class, 'employee_code', $employee?->id)];

        return [
            'employee_code' => $codeUnique,
            'first_name' => 'nullable|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'nullable|string|max:100',
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'work_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'alternate_phone' => 'nullable|string|max:50',
            'photo' => 'nullable|image|max:5120',
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'designation' => 'nullable|string|max:255',
            'job_title' => 'nullable|string|max:255',
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'manager_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'team_id' => ['nullable', WorkspaceRules::exists(Team::class)],
            'employment_type' => 'required|in:'.implode(',', Employee::EMPLOYMENT_TYPES),
            'status' => 'required|in:'.implode(',', Employee::STATUSES),
            'joining_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:joining_date',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:2000',
            'create_user_account' => 'nullable|boolean',
            'user_role' => ['nullable', Rule::in(User::getRoles())],
            'user_password' => 'nullable|string|min:8',
        ];
    }

    private function syncUserRoleAccess(User $user, ?string $legacyRole): void
    {
        if (! $legacyRole) {
            return;
        }

        $mappedSlug = match ($legacyRole) {
            'admin' => 'admin',
            'technician' => 'technician',
            'helpdesk' => 'helpdesk',
            'employee' => 'employee',
            'viewer' => 'viewer',
            'manager' => 'admin',
            'it_staff' => 'technician',
            default => $legacyRole,
        };

        $role = Role::where('slug', $mappedSlug)->where('is_active', true)->first();

        if ($role) {
            $user->roles()->sync([$role->id]);
        }
    }

    private function authorizeAccountChanges(Request $request): void
    {
        if ($request->boolean('create_user_account') || $request->filled('user_role') || $request->filled('user_password')) {
            abort_unless($this->canManageUserAccounts(), 403, 'Only administrators can manage employee login accounts.');
        }
    }

    private function canManageUserAccounts(): bool
    {
        $user = auth()->user();

        return $user->isAdmin() || $user->isSuperAdmin() || $user->hasRole('admin');
    }
}
