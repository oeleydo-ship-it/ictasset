<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Setting;
use App\Support\WorkspaceRules;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:assignments.view', only: ['index', 'show', 'receipt']),
            new Middleware('permission:assignments.view,assignments.create,assets.assign', only: ['lookupEmployee', 'lookupDepartment']),
            new Middleware('permission:assignments.create', only: ['create', 'store', 'bulkAssign']),
            new Middleware('permission:assignments.return', only: ['returnAsset', 'bulkReturn']),
            new Middleware('permission:assignments.transfer', only: ['transfer']),
        ];
    }

    private const CONDITIONS = ['new', 'excellent', 'good', 'fair', 'poor', 'damaged'];

    // ─── Index ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Assignment::with(['asset', 'employee', 'location', 'department', 'assignedByUser']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->whereHas('asset', fn ($aq) => $aq->where('name', 'like', "%{$s}%")->orWhere('asset_code', 'like', "%{$s}%"))
                    ->orWhereHas('employee', fn ($eq) => $eq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('location', fn ($lq) => $lq->where('name', 'like', "%{$s}%"))
                    ->orWhereHas('department', fn ($dq) => $dq->where('name', 'like', "%{$s}%"));
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('assignment_type')) {
            $query->where('assignment_type', $request->assignment_type);
        }
        if ($request->filled('overdue') && $request->overdue === '1') {
            $query->overdue();
        }

        $assignments = $query->latest('assigned_date')->paginate(20)->withQueryString();

        $summary = [
            'total' => Assignment::count(),
            'active' => Assignment::active()->count(),
            'returned' => Assignment::where('status', 'returned')->count(),
            'overdue' => Assignment::overdue()->count(),
        ];

        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $locations = Location::with('parent')->where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();

        return view('assignments.index', compact('assignments', 'summary', 'employees', 'locations', 'departments'));
    }

    // ─── Create / Store ────────────────────────────────────────────

    public function create(Request $request)
    {
        $assets = Asset::whereIn('status', ['available', 'in_stock'])->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $locations = Location::with('parent')->where('status', 'active')->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();

        // Pre-select asset if coming from asset page
        $selectedAsset = $request->get('asset_id');

        return view('assignments.create', compact('assets', 'employees', 'locations', 'departments', 'selectedAsset'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'asset_id' => ['required', WorkspaceRules::exists(Asset::class)],
            'assignment_type' => 'required|in:employee,location,department',
            'employee_id' => ['required_if:assignment_type,employee', 'nullable', WorkspaceRules::exists(Employee::class)],
            'location_id' => ['required_if:assignment_type,location', 'nullable', WorkspaceRules::exists(Location::class)],
            'loc_department_id' => ['required_if:assignment_type,location', 'nullable', WorkspaceRules::exists(Department::class)],
            'department_id' => ['required_if:assignment_type,department', 'nullable', WorkspaceRules::exists(Department::class)],
            'assigned_date' => 'required|date',
            'expected_return_date' => 'nullable|date|after_or_equal:assigned_date',
            'condition_on_issue' => 'nullable|in:'.implode(',', self::CONDITIONS),
            'purpose' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $type = $request->assignment_type;
        $status = $type === 'employee' ? 'assigned' : 'deployed';

        // Resolve department_id and location_id based on assignment type
        $employeeId = null;
        $departmentId = null;
        $locationId = null;

        if ($type === 'employee') {
            $employeeId = $request->employee_id;
            $employee = Employee::with(['department.location', 'location'])->find($employeeId);
            if ($employee) {
                $departmentId = $employee->department_id;
                $locationId = $employee->location_id ?? $employee->department?->location_id;
            }
        } elseif ($type === 'department') {
            $departmentId = $request->department_id;
            $dept = Department::with('location')->find($departmentId);
            if ($dept) {
                $locationId = $dept->location_id;
            }
        } elseif ($type === 'location') {
            $locationId = $request->location_id;
            $departmentId = $request->loc_department_id;
        }

        DB::transaction(function () use ($request, $type, $status, $employeeId, $departmentId, $locationId) {
            $asset = Asset::with('category.parent')->lockForUpdate()->findOrFail($request->asset_id);
            if ($asset->category && ! ($asset->category->inheritedDefaults()['allow_assignment'] ?? true)) {
                throw ValidationException::withMessages(['asset_id' => 'Assets in this category are configured to disallow assignment.']);
            }
            if (! in_array($asset->status, ['available', 'in_stock'], true) || $asset->assignments()->whereIn('status', ['assigned', 'deployed'])->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'This asset already has an assignment or is unavailable.']);
            }
            $assignment = Assignment::create([
                'asset_id' => $request->asset_id,
                'assignment_type' => $type,
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'department_id' => $departmentId,
                'assigned_by' => auth()->id(),
                'assigned_date' => $request->assigned_date,
                'expected_return_date' => $request->expected_return_date,
                'condition_on_issue' => $request->condition_on_issue,
                'purpose' => $request->purpose,
                'status' => $status,
                'notes' => $request->notes,
            ]);

            $assetUpdates = [
                'status' => $status,
                'assigned_at' => now(),
                'expected_return_date' => $request->expected_return_date,
            ];
            if ($employeeId) {
                $assetUpdates['employee_id'] = $employeeId;
            }
            if ($locationId) {
                $assetUpdates['location_id'] = $locationId;
            }
            if ($departmentId) {
                $assetUpdates['department_id'] = $departmentId;
            }
            $asset->update($assetUpdates);

            AuditLog::log('assigned', $assignment, "Asset {$status} via assignment");
        });

        return redirect()->route('assignments.index')->with('success', 'Asset assigned successfully.');
    }

    // ─── Show ──────────────────────────────────────────────────────

    public function show(Assignment $assignment)
    {
        $assignment->load(['asset.category', 'asset.brand', 'employee', 'location.parent', 'department', 'assignedByUser', 'transferredFrom']);
        $locations = Location::with('parent')->where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();

        return view('assignments.show', compact('assignment', 'locations', 'departments'));
    }

    // ─── Return ────────────────────────────────────────────────────

    public function returnAsset(Request $request, Assignment $assignment)
    {
        $request->validate([
            'condition_on_return' => 'nullable|in:'.implode(',', self::CONDITIONS),
            'return_notes' => 'nullable|string|max:1000',
            'return_location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'return_department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
        ]);

        $returnDepartment = $request->filled('return_department_id')
            ? Department::find($request->return_department_id)
            : null;
        $resolvedLocationId = $returnDepartment?->location_id ?: $request->return_location_id;

        DB::transaction(function () use ($request, $assignment, $resolvedLocationId) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            $assignment = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $this->assertActiveAssignment($assignment);
            $assignment->update([
                'status' => 'returned',
                'returned_date' => now(),
                'condition_on_return' => $request->condition_on_return,
                'return_notes' => $request->return_notes,
            ]);

            $updates = [
                'status' => 'available',
                'employee_id' => null,
                'last_returned_at' => now(),
                'expected_return_date' => null,
            ];
            if ($request->filled('condition_on_return')) {
                $updates['condition'] = $request->condition_on_return;
            }
            if ($resolvedLocationId) {
                $updates['location_id'] = $resolvedLocationId;
            }
            if ($request->filled('return_department_id')) {
                $updates['department_id'] = $request->return_department_id;
            }
            $asset->update($updates);
        });

        AuditLog::log('returned', $assignment, 'Asset returned');

        return redirect()->route('assignments.index')->with('success', 'Asset returned successfully.');
    }

    // ─── Transfer Assignment ───────────────────────────────────────

    public function transfer(Request $request, Assignment $assignment)
    {
        $request->validate([
            'assignment_type' => 'required|in:employee,location,department',
            'employee_id' => ['required_if:assignment_type,employee', 'nullable', WorkspaceRules::exists(Employee::class)],
            'location_id' => ['required_if:assignment_type,location', 'nullable', WorkspaceRules::exists(Location::class)],
            'loc_department_id' => ['required_if:assignment_type,location', 'nullable', WorkspaceRules::exists(Department::class)],
            'department_id' => ['required_if:assignment_type,department', 'nullable', WorkspaceRules::exists(Department::class)],
            'notes' => 'nullable|string|max:1000',
        ]);

        $type = $request->assignment_type;
        $newStatus = $type === 'employee' ? 'assigned' : 'deployed';

        // Resolve department_id and location_id based on assignment type
        $employeeId = null;
        $departmentId = null;
        $locationId = null;

        if ($type === 'employee') {
            $employeeId = $request->employee_id;
            $employee = Employee::with(['department.location', 'location'])->find($employeeId);
            if ($employee) {
                $departmentId = $employee->department_id;
                $locationId = $employee->location_id ?? $employee->department?->location_id;
            }
        } elseif ($type === 'department') {
            $departmentId = $request->department_id;
            $dept = Department::with('location')->find($departmentId);
            if ($dept) {
                $locationId = $dept->location_id;
            }
        } elseif ($type === 'location') {
            $locationId = $request->location_id;
            $departmentId = $request->loc_department_id;
        }

        DB::transaction(function () use ($request, $assignment, $type, $newStatus, $employeeId, $departmentId, $locationId) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($assignment->asset_id);
            $assignment = Assignment::query()->lockForUpdate()->findOrFail($assignment->id);
            $this->assertActiveAssignment($assignment);
            // Close old assignment
            $assignment->update(['status' => 'transferred', 'returned_date' => now()]);

            // Create new assignment
            $newAssignment = Assignment::create([
                'asset_id' => $assignment->asset_id,
                'assignment_type' => $type,
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'department_id' => $departmentId,
                'assigned_by' => auth()->id(),
                'assigned_date' => now(),
                'condition_on_issue' => $assignment->condition_on_issue,
                'purpose' => $assignment->purpose,
                'status' => $newStatus,
                'notes' => $request->notes,
                'transferred_from_id' => $assignment->id,
            ]);

            // Update asset
            $updates = ['status' => $newStatus, 'assigned_at' => now(), 'employee_id' => $employeeId, 'expected_return_date' => null];
            if ($employeeId) {
                $updates['employee_id'] = $employeeId;
            }
            if ($locationId) {
                $updates['location_id'] = $locationId;
            }
            if ($departmentId) {
                $updates['department_id'] = $departmentId;
            }
            $asset->update($updates);
        });

        AuditLog::log('transferred', $assignment, 'Assignment transferred');

        return redirect()->route('assignments.index')->with('success', 'Assignment transferred successfully.');
    }

    // ─── Bulk Assign ───────────────────────────────────────────────

    public function bulkAssign(Request $request)
    {
        $request->validate([
            'asset_ids' => 'required|array|min:1',
            'asset_ids.*' => [WorkspaceRules::exists(Asset::class)],
            'assignment_type' => 'required|in:employee,location,department',
            'employee_id' => ['required_if:assignment_type,employee', 'nullable', WorkspaceRules::exists(Employee::class)],
            'location_id' => ['required_if:assignment_type,location', 'nullable', WorkspaceRules::exists(Location::class)],
            'department_id' => ['required_if:assignment_type,department', 'nullable', WorkspaceRules::exists(Department::class)],
            'assigned_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        $type = $request->assignment_type;
        $status = $type === 'employee' ? 'assigned' : 'deployed';
        $count = 0;

        DB::transaction(function () use ($request, $type, $status, &$count) {
            foreach (collect($request->asset_ids)->map(fn (mixed $id): int => (int) $id)->unique()->sort() as $assetId) {
                $asset = Asset::with('category.parent')->lockForUpdate()->find($assetId);
                if (! $asset || ! in_array($asset->status, ['available', 'in_stock'], true) || $asset->assignments()->whereIn('status', ['assigned', 'deployed'])->exists()) {
                    continue;
                }
                if ($asset->category && ! ($asset->category->inheritedDefaults()['allow_assignment'] ?? true)) {
                    continue;
                }

                Assignment::create([
                    'asset_id' => $assetId,
                    'assignment_type' => $type,
                    'employee_id' => $type === 'employee' ? $request->employee_id : null,
                    'location_id' => $type === 'location' ? $request->location_id : null,
                    'department_id' => $type === 'department' ? $request->department_id : null,
                    'assigned_by' => auth()->id(),
                    'assigned_date' => $request->assigned_date,
                    'status' => $status,
                    'notes' => $request->notes,
                ]);

                $updates = ['status' => $status, 'assigned_at' => now()];
                if ($type === 'employee') {
                    $updates['employee_id'] = $request->employee_id;
                }
                if ($type === 'location') {
                    $updates['location_id'] = $request->location_id;
                }
                if ($type === 'department') {
                    $updates['department_id'] = $request->department_id;
                }
                $asset->update($updates);
                $count++;
            }
        });

        return redirect()->route('assignments.index')->with('success', "{$count} assets assigned successfully.");
    }

    // ─── Bulk Return ───────────────────────────────────────────────

    public function bulkReturn(Request $request)
    {
        $request->validate([
            'assignment_ids' => 'required|array|min:1',
            'assignment_ids.*' => [WorkspaceRules::exists(Assignment::class)],
        ]);

        $count = 0;
        DB::transaction(function () use ($request, &$count) {
            foreach (Assignment::whereKey($request->assignment_ids)->orderBy('asset_id')->orderBy('id')->get() as $candidate) {
                $id = $candidate->id;
                $asset = Asset::query()->lockForUpdate()->find($candidate->asset_id);
                $assignment = Assignment::query()->lockForUpdate()->find($id);
                if (! $assignment || ! in_array($assignment->status, ['assigned', 'deployed'])) {
                    continue;
                }

                $assignment->update(['status' => 'returned', 'returned_date' => now()]);
                $asset?->update(['status' => 'available', 'employee_id' => null, 'last_returned_at' => now(), 'expected_return_date' => null]);
                $count++;
            }
        });

        return redirect()->route('assignments.index')->with('success', "{$count} assets returned successfully.");
    }

    private function assertActiveAssignment(Assignment $assignment): void
    {
        if (! in_array($assignment->status, ['assigned', 'deployed'], true)) {
            throw ValidationException::withMessages(['assignment' => 'Only an active assignment can be returned or transferred.']);
        }
    }

    // ─── Lookups (JSON) ─────────────────────────────────────────────

    public function lookupEmployee(Employee $employee)
    {
        $employee->load(['department.location', 'location']);

        return response()->json([
            'department_id' => $employee->department_id,
            'department_name' => $employee->department?->name,
            'location_id' => $employee->location_id ?? $employee->department?->location_id,
            'location_name' => $employee->location?->name
                ?? $employee->department?->location?->name ?? null,
            'location_full' => $employee->location?->full_location
                ?? $employee->department?->location?->full_location ?? null,
        ]);
    }

    public function lookupDepartment(Department $department)
    {
        $department->load('location');

        return response()->json([
            'location_id' => $department->location_id,
            'location_name' => $department->location?->name ?? null,
            'location_full' => $department->location?->full_location ?? null,
        ]);
    }

    // ─── My Assets (employee self-service) ─────────────────────────

    public function myAssets()
    {
        $user = auth()->user();
        $employee = $user->employee;

        if (! $employee) {
            return view('my-assets', ['assignments' => collect()]);
        }

        $assignments = Assignment::with('asset')
            ->where('employee_id', $employee->id)
            ->latest('assigned_date')
            ->get();

        return view('my-assets', compact('assignments'));
    }

    /**
     * Render a printable/downloadable PDF handover and return receipt for an assignment.
     */
    public function receipt(Assignment $assignment, Request $request)
    {
        $assignment->load([
            'asset.category',
            'asset.brand',
            'asset.assetModel',
            'employee.department',
            'location.parent',
            'department',
            'assignedByUser',
        ]);

        $companyName = Setting::get('company_name', Setting::get('app_name', config('app.name', 'ICT Asset Management')));

        $pdf = Pdf::loadView('assignments.receipt-pdf', [
            'assignment' => $assignment,
            'companyName' => $companyName,
            'generatedAt' => now(),
        ])->setPaper('a4');

        $filename = "handover-receipt-{$assignment->id}.pdf";

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
