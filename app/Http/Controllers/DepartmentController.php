<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Support\WorkspaceRules;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DepartmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:departments.view', only: ['index', 'show']),
            new Middleware('permission:departments.create', only: ['create', 'store']),
            new Middleware('permission:departments.edit', only: ['edit', 'update']),
            new Middleware('permission:departments.delete', only: ['destroy']),
        ];
    }

    // ─── Index ────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Department::with(['location', 'manager'])
            ->withCount(['employees', 'assets']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('manager_id')) {
            $query->where('manager_id', $request->manager_id);
        }

        $departments = $query->orderBy('name')->paginate(15)->withQueryString();

        $summary = [
            'total' => Department::count(),
            'active' => Department::where('status', 'active')->count(),
            'inactive' => Department::where('status', 'inactive')->count(),
            'archived' => Department::where('status', 'archived')->count(),
        ];

        $locations = Location::with('parent')->orderBy('name')->get();
        $managers = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('departments.index', compact('departments', 'summary', 'locations', 'managers'));
    }

    // ─── Show ─────────────────────────────────────────────────────

    public function show(Department $department)
    {
        $department->load([
            'location', 'manager', 'createdBy', 'updatedBy',
            'employees' => fn ($q) => $q->where('status', 'active')->orderBy('name'),
            'assets' => fn ($q) => $q->with(['category', 'brand'])->orderBy('name'),
        ]);

        $department->loadCount(['employees', 'assets']);

        return view('departments.show', compact('department'));
    }

    // ─── Create / Store ───────────────────────────────────────────

    public function create()
    {
        $locations = Location::with('parent')->orderBy('name')->get(['id', 'name', 'building', 'floor', 'room', 'section', 'rack', 'shelf', 'bin', 'parent_id']);
        $employees = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('departments.create', compact('locations', 'employees'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateDepartment($request);
        $validated['created_by'] = auth()->id();

        $dept = Department::create($validated);
        AuditLog::log('created', $dept, "Department '{$dept->name}' was created");

        return redirect()->route('departments.index')->with('success', 'Department created successfully.');
    }

    // ─── Edit / Update ────────────────────────────────────────────

    public function edit(Department $department)
    {
        $locations = Location::with('parent')->orderBy('name')->get(['id', 'name', 'building', 'floor', 'room', 'section', 'rack', 'shelf', 'bin', 'parent_id']);
        $employees = Employee::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('departments.edit', compact('department', 'locations', 'employees'));
    }

    public function update(Request $request, Department $department)
    {
        $validated = $this->validateDepartment($request, $department);
        $validated['updated_by'] = auth()->id();

        $department->update($validated);
        AuditLog::log('updated', $department, "Department '{$department->name}' was updated");

        return redirect()->route('departments.show', $department)->with('success', 'Department updated successfully.');
    }

    // ─── Destroy ──────────────────────────────────────────────────

    public function destroy(Department $department)
    {
        AuditLog::log('deleted', $department, "Department '{$department->name}' was deleted");
        $department->delete();

        return redirect()->route('departments.index')->with('success', 'Department deleted successfully.');
    }

    // ─── Validation ───────────────────────────────────────────────

    private function validateDepartment(Request $request, ?Department $department = null): array
    {
        $uniqueCode = ['nullable', 'string', 'max:50', WorkspaceRules::unique(Department::class, 'code', $department?->id)];
        $uniqueEmail = ['nullable', 'email', 'max:255', WorkspaceRules::unique(Department::class, 'email', $department?->id)];

        return $request->validate([
            'name' => 'required|string|max:255',
            'code' => $uniqueCode,
            'description' => 'nullable|string|max:1000',
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'manager_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'phone' => 'nullable|string|max:50',
            'email' => $uniqueEmail,
            'extension' => 'nullable|string|max:20',
            'cost_center' => 'nullable|string|max:100',
            'budget_code' => 'nullable|string|max:100',
            'status' => 'required|in:'.implode(',', Department::STATUSES),
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
