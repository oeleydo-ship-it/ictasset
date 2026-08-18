<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use App\Models\Department;
use App\Models\Location;
use App\Models\Team;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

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
        if ($request->filled('department_id')) $query->where('department_id', $request->department_id);
        if ($request->filled('location_id'))   $query->where('location_id', $request->location_id);
        if ($request->filled('status'))        $query->where('status', $request->status);
        if ($request->filled('team_id'))       $query->where('team_id', $request->team_id);
        if ($request->filled('manager_id'))    $query->where('manager_id', $request->manager_id);
        if ($request->filled('employment_type')) $query->where('employment_type', $request->employment_type);
        if ($request->filled('has_login')) {
            $request->has_login == '1'
                ? $query->whereNotNull('user_id')
                : $query->whereNull('user_id');
        }

        $employees = $query->orderBy('name')->paginate(20)->withQueryString();

        $summary = [
            'total'      => Employee::count(),
            'active'     => Employee::where('status', 'active')->count(),
            'on_leave'   => Employee::where('status', 'on_leave')->count(),
            'inactive'   => Employee::whereIn('status', ['inactive', 'resigned', 'terminated'])->count(),
        ];

        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations   = Location::where('status', 'active')->orderBy('name')->get();
        $teams       = Team::orderBy('name')->get(['id', 'name']);
        $managers    = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('employees.index', compact('employees', 'summary', 'departments', 'locations', 'teams', 'managers'));
    }

    // ─── Show ─────────────────────────────────────────────────────

    public function show(Employee $employee)
    {
        $employee->load([
            'user', 'department', 'location', 'manager', 'team',
            'assignments' => fn($q) => $q->with(['asset.category', 'asset.brand', 'assignedByUser'])->latest('assigned_date'),
            'licenseAssignments' => fn($q) => $q->with('softwareLicense')->latest('assigned_date'),
        ]);

        $activeAssignments  = $employee->assignments->where('status', 'assigned');
        $historyAssignments = $employee->assignments->whereNotIn('status', ['assigned']);
        $pendingReturns     = $employee->assignments->where('status', 'assigned')
            ->whereNotNull('expected_return_date')
            ->where('expected_return_date', '<', now());

        $activeLicenses = $employee->licenseAssignments->whereNull('revoked_date');

        $activityLog = AuditLog::where(function ($q) use ($employee) {
            $q->where(function ($q2) use ($employee) {
                $q2->where('model_type', Employee::class)->where('model_id', $employee->id);
            })->orWhere(function ($q2) use ($employee) {
                $q2->where('model_type', \App\Models\Assignment::class)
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
        $locations   = Location::where('status', 'active')->orderBy('name')->get();
        $teams       = Team::orderBy('name')->get(['id', 'name']);
        $managers    = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);
        return view('employees.create', compact('departments', 'locations', 'teams', 'managers'));
    }

    public function store(Request $request)
    {
        $rules = $this->validationRules();

        if ($request->boolean('create_user_account')) {
            $rules['email']         = 'required|email|max:255|unique:users,email';
            $rules['user_password'] = 'required|string|min:6';
            $rules['user_role']     = 'required|in:' . implode(',', User::getRoles());
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        // Build display name
        if (!empty($validated['first_name'])) {
            $validated['name'] = trim(collect([$validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'] ?? null])->filter()->implode(' '));
        }

        $userId = null;
        if ($request->boolean('create_user_account')) {
            $user = User::create([
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'password'  => Hash::make($validated['user_password']),
                'role'      => $validated['user_role'],
                'phone'     => $validated['phone'] ?? null,
                'is_active' => true,
                'status'    => 'active',
            ]);
            $this->syncUserRoleAccess($user, $validated['user_role'] ?? null);
            $userId = $user->id;
        }

        $fields = collect($validated)->except(['create_user_account', 'user_role', 'user_password'])->toArray();
        $fields['user_id'] = $userId;
        $fields['status']  = $fields['status'] ?? 'active';

        $employee = Employee::create($fields);
        AuditLog::log('created', $employee, "Employee '{$employee->display_name}' was created");

        return redirect()->route('employees.show', $employee)->with('success', 'Employee created successfully.');
    }

    // ─── Edit / Update ────────────────────────────────────────────

    public function edit(Employee $employee)
    {
        $employee->load('user.roles');
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations   = Location::where('status', 'active')->orderBy('name')->get();
        $teams       = Team::orderBy('name')->get(['id', 'name']);
        $managers    = Employee::where('status', 'active')->where('id', '!=', $employee->id)->orderBy('name')->get(['id', 'name']);
        return view('employees.edit', compact('employee', 'departments', 'locations', 'teams', 'managers'));
    }

    public function update(Request $request, Employee $employee)
    {
        $employee->load('user.roles');
        $rules = $this->validationRules($employee);

        if ($request->boolean('create_user_account') && !$employee->user_id) {
            $rules['email']         = 'required|email|max:255|unique:users,email';
            $rules['user_password'] = 'required|string|min:6';
            $rules['user_role']     = 'required|in:' . implode(',', User::getRoles());
        } elseif ($employee->user_id) {
            $rules['email'] = ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->user_id)];
        }

        $validated = $request->validate($rules);

        if ($request->hasFile('photo')) {
            if ($employee->photo) {
                Storage::disk('public')->delete($employee->photo);
            }
            $validated['photo'] = $request->file('photo')->store('employees/photos', 'public');
        }

        // Build display name from parts if provided
        if (!empty($validated['first_name'])) {
            $validated['name'] = trim(collect([$validated['first_name'], $validated['middle_name'] ?? null, $validated['last_name'] ?? null])->filter()->implode(' '));
        }

        // Create new user account
        if ($request->boolean('create_user_account') && !$employee->user_id) {
            $user = User::create([
                'name'      => $validated['name'],
                'email'     => $validated['email'],
                'password'  => Hash::make($validated['user_password']),
                'role'      => $validated['user_role'],
                'is_active' => true,
                'status'    => 'active',
            ]);
            $this->syncUserRoleAccess($user, $validated['user_role'] ?? null);
            $employee->user_id = $user->id;
        }

        // Update existing linked user
        if ($employee->user_id && $employee->user) {
            $userUpdate = ['name' => $validated['name'], 'phone' => $validated['phone'] ?? null];
            if (!empty($validated['email'])) $userUpdate['email'] = $validated['email'];
            if (!empty($validated['user_role'])) $userUpdate['role'] = $validated['user_role'];
            if (!empty($validated['user_password'])) $userUpdate['password'] = Hash::make($validated['user_password']);
            $employee->user->update($userUpdate);
            if (!empty($validated['user_role'])) {
                $this->syncUserRoleAccess($employee->user, $validated['user_role']);
            }
        }

        $fields = collect($validated)->except(['create_user_account', 'user_role', 'user_password'])->toArray();
        $employee->update($fields);

        AuditLog::log('updated', $employee, "Employee '{$employee->display_name}' was updated");
        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated successfully.');
    }

    // ─── Destroy ──────────────────────────────────────────────────

    public function destroy(Employee $employee)
    {
        AuditLog::log('deleted', $employee, "Employee '{$employee->display_name}' was deleted");
        $employee->delete();
        return redirect()->route('employees.index')->with('success', 'Employee deleted successfully.');
    }

    // ─── Validation ───────────────────────────────────────────────

    private function validationRules(?Employee $employee = null): array
    {
        $codeUnique = 'required|string|max:50|unique:employees,employee_code' . ($employee ? ',' . $employee->id : '');

        return [
            'employee_code'    => $codeUnique,
            'first_name'       => 'nullable|string|max:100',
            'middle_name'      => 'nullable|string|max:100',
            'last_name'        => 'nullable|string|max:100',
            'name'             => 'nullable|string|max:255',
            'email'            => 'nullable|email|max:255',
            'work_email'       => 'nullable|email|max:255',
            'phone'            => 'nullable|string|max:50',
            'alternate_phone'  => 'nullable|string|max:50',
            'photo'            => 'nullable|image|max:5120',
            'department_id'    => 'nullable|exists:departments,id',
            'designation'      => 'nullable|string|max:255',
            'job_title'        => 'nullable|string|max:255',
            'location_id'      => 'nullable|exists:locations,id',
            'manager_id'       => 'nullable|exists:employees,id',
            'team_id'          => 'nullable|exists:teams,id',
            'employment_type'  => 'required|in:' . implode(',', Employee::EMPLOYMENT_TYPES),
            'status'           => 'required|in:' . implode(',', Employee::STATUSES),
            'joining_date'     => 'nullable|date',
            'end_date'         => 'nullable|date|after_or_equal:joining_date',
            'address'          => 'nullable|string|max:255',
            'city'             => 'nullable|string|max:100',
            'state'            => 'nullable|string|max:100',
            'country'          => 'nullable|string|max:100',
            'postal_code'      => 'nullable|string|max:20',
            'emergency_contact_name'  => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50',
            'notes'            => 'nullable|string|max:2000',
            'create_user_account' => 'nullable|boolean',
            'user_role'        => 'nullable|string',
            'user_password'    => 'nullable|string|min:6',
        ];
    }

    private function syncUserRoleAccess(User $user, ?string $legacyRole): void
    {
        if (!$legacyRole) {
            return;
        }

        $mappedSlug = match ($legacyRole) {
            'admin'      => 'admin',
            'technician' => 'technician',
            'helpdesk'   => 'helpdesk',
            'employee'   => 'employee',
            'viewer'     => 'viewer',
            'manager'    => 'admin',
            'it_staff'   => 'technician',
            default      => $legacyRole,
        };

        $role = Role::where('slug', $mappedSlug)->where('is_active', true)->first();

        if ($role) {
            $user->roles()->sync([$role->id]);
        }
    }
}
