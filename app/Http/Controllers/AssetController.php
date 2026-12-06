<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetAudit;
use App\Models\AssetDocument;
use App\Models\AssetModel;
use App\Models\AssetTransfer;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Component;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\MaintenanceRecord;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\AssetDefaultResolverService;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use App\Traits\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssetController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:assets.view', only: ['index', 'show', 'qrcode', 'printLabel', 'bulkPrintLabels', 'scan', 'scanLookup']),
            new Middleware('permission:assets.create', only: ['create', 'store', 'duplicate']),
            new Middleware('permission:assets.edit', only: ['edit', 'update', 'uploadDocument', 'linkAccessory', 'bulkAction']),
            new Middleware('permission:assets.view,assets.create,assets.edit', only: ['resolveDefaults']),
            new Middleware('permission:assets.delete', only: ['destroy']),
            new Middleware('permission:assets.assign', only: ['assign']),
            new Middleware('permission:assets.return', only: ['returnAsset']),
            new Middleware('permission:assets.transfer', only: ['transfer']),
            new Middleware('permission:assets.retire', only: ['retire', 'dispose']),
            new Middleware('permission:maintenance.create', only: ['startMaintenance']),
            new Middleware('permission:assets.audit', only: ['recordAudit']),
        ];
    }

    private const MORPH = 'App\\Models\\Asset';

    private const STATUSES = [
        'draft', 'in_stock', 'available', 'assigned', 'deployed', 'reserved',
        'maintenance', 'in_repair', 'retired', 'disposed', 'lost', 'stolen',
    ];

    private const CONDITIONS = ['new', 'excellent', 'good', 'fair', 'poor', 'damaged'];

    // ─── Index ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Asset::with([
            'category',
            'brand',
            'assetModel',
            'location.parent',
            'department',
            'employee',
            'activeAssignment.employee',
            'activeAssignment.location.parent',
            'activeAssignment.department',
        ]);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('asset_code', 'like', "%{$s}%")
                    ->orWhere('name', 'like', "%{$s}%")
                    ->orWhere('serial_number', 'like', "%{$s}%")
                    ->orWhere('service_tag', 'like', "%{$s}%")
                    ->orWhere('hostname', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }
        if ($request->filled('ownership')) {
            $query->where('ownership_type', $request->ownership);
        }
        if ($request->filled('criticality')) {
            $query->where('criticality_level', $request->criticality);
        }

        $allowedSorts = [
            'asset_code', 'name', 'status', 'condition', 'purchase_cost',
            'purchase_date', 'warranty_end', 'created_at',
        ];
        $sortBy = in_array($request->get('sort'), $allowedSorts, true) ? $request->get('sort') : 'created_at';
        $sortDir = strtolower((string) $request->get('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $query->orderBy($sortBy, $sortDir);

        $assets = $query->paginate(20)->withQueryString();

        $summary = [
            'total' => Asset::count(),
            'available' => Asset::where('status', 'available')->count(),
            'assigned' => Asset::where('status', 'assigned')->count(),
            'maintenance' => Asset::whereIn('status', ['maintenance', 'in_repair'])->count(),
            'total_value' => Asset::sum('purchase_cost'),
        ];

        $categories = Category::forType('asset')->active()->orderBy('name')->get();
        $brands = Brand::active()->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::with('parent')->where('status', 'active')->orderBy('name')->get();

        return view('assets.index', compact('assets', 'summary', 'categories', 'brands', 'departments', 'locations'));
    }

    // ─── Create / Store ────────────────────────────────────────────

    public function create()
    {
        $categories = Category::forType('asset')->active()->with('parent')->orderBy('sort_order')->orderBy('name')->get();
        $brands = Brand::active()->orderBy('name')->get();
        $assetModels = AssetModel::active()->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $assetCode = Asset::generateAssetCode();
        $customFields = CustomField::where('applies_to', 'asset')->where('is_active', true)->orderBy('sort_order')->get();
        $categoryDefaults = $categories->mapWithKeys(fn ($category) => [$category->id => $category->inheritedDefaults()]);

        return view('assets.create', compact(
            'categories', 'brands', 'assetModels', 'suppliers', 'departments',
            'locations', 'employees', 'assetCode', 'customFields', 'categoryDefaults'
        ));
    }

    public function store(Request $request)
    {
        $quotaService = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();

        if ($workspace && ! $quotaService->canCreateAsset($workspace)) {
            return back()->withInput()->with('error', 'Your workspace has reached its plan asset limit. Upgrade your plan in Billing to add more assets.');
        }

        $validated = $this->validateAsset($request);
        $validated = $this->applyResolvedDefaults($validated, $request);

        $uploadBytes = $request->hasFile('image') ? (int) $request->file('image')->getSize() : 0;
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $doc) {
                $uploadBytes += (int) $doc->getSize();
            }
        }
        if ($workspace && $uploadBytes > 0 && ! $quotaService->canUploadBytes($workspace, $uploadBytes)) {
            return back()->withInput()->with('error', $quotaService->quotaExceededMessage($workspace, 'storage_mb'));
        }

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('assets/images', 'public');
        }
        $validated['created_by'] = auth()->id();

        try {
            $createAsset = fn () => Asset::create($validated);
            $asset = $workspace
                ? $quotaService->withLock($workspace, 'assets', 1, $createAsset)
                : $createAsset();
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->handleDocumentUploads($request, $asset);
        $this->saveCustomFieldValues($request, $asset);
        AuditLog::log('created', $asset, "Asset '{$asset->name}' was created");

        return redirect()->route('assets.show', $asset)->with('success', 'Asset created successfully.');
    }

    // ─── Show ──────────────────────────────────────────────────────

    public function show(Asset $asset)
    {
        $asset->load([
            'category', 'brand', 'assetModel', 'supplier', 'location', 'department',
            'employee', 'maintenanceVendor', 'documents.uploadedByUser',
            'assignments.employee', 'assignments.assignedByUser',
            'maintenanceRecords.createdByUser',
            'audits.auditedBy', 'audits.location',
            'transfers.fromLocation', 'transfers.toLocation', 'transfers.transferredBy',
            'accessories',
            'componentInstallations.component', 'componentInstallations.componentUnit',
            'componentInstallations.performedByUser', 'componentInstallations.replacedByComponent',
        ]);

        $activeComponentInstallations = $asset->componentInstallations
            ->sortBy('performed_at')
            ->groupBy(function ($installation) {
                return $installation->component_unit_id
                    ? 'unit:'.$installation->component_unit_id
                    : 'component:'.$installation->component_id;
            })
            ->flatMap(function ($installations) {
                $openInstalls = collect();

                foreach ($installations as $installation) {
                    if ($installation->action === 'install') {
                        $installation->remaining_quantity = (int) $installation->quantity;
                        $openInstalls->push($installation);

                        continue;
                    }

                    if ($installation->action !== 'remove') {
                        continue;
                    }

                    $remainingToMatch = (int) $installation->quantity;

                    for ($i = 0; $i < $openInstalls->count() && $remainingToMatch > 0; $i++) {
                        $openInstall = $openInstalls[$i];
                        $openQuantity = (int) ($openInstall->remaining_quantity ?? $openInstall->quantity);

                        if ($openQuantity <= 0) {
                            continue;
                        }

                        $matchedQuantity = min($openQuantity, $remainingToMatch);
                        $openInstall->remaining_quantity = $openQuantity - $matchedQuantity;
                        $remainingToMatch -= $matchedQuantity;
                    }
                }

                return $openInstalls->filter(function ($installation) {
                    return (int) ($installation->remaining_quantity ?? 0) > 0;
                });
            })
            ->sortByDesc('performed_at')
            ->values();

        $customFields = CustomField::where('applies_to', 'asset')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH)
            ->where('model_id', $asset->id)
            ->pluck('value', 'custom_field_id');

        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $locations = Location::with('parent')->where('status', 'active')->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $allAccessories = Accessory::where('status', 'active')->orderBy('name')->get();
        $allComponents = Component::with(['availableUnits:id,component_id,serial_number,asset_tag'])
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'tracking_type', 'available_quantity']);

        return view('assets.show', compact(
            'asset', 'customFields', 'customFieldValues',
            'employees', 'locations', 'departments', 'allAccessories', 'allComponents', 'activeComponentInstallations'
        ));
    }

    public function assignmentHistory(Asset $asset)
    {
        $assignments = $asset->assignments()
            ->with(['employee', 'location', 'department', 'assignedByUser'])
            ->latest('assigned_date')
            ->paginate(25);

        return view('assets.assignment-history', compact('asset', 'assignments'));
    }

    // ─── Edit / Update ─────────────────────────────────────────────

    public function edit(Asset $asset)
    {
        $categories = Category::forType('asset')->active()->with('parent')->orderBy('sort_order')->orderBy('name')->get();
        $brands = Brand::active()->orderBy('name')->get();
        $assetModels = AssetModel::active()->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('status', 'active')->orderBy('name')->get();
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'asset')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH)
            ->where('model_id', $asset->id)
            ->pluck('value', 'custom_field_id');
        $categoryDefaults = $categories->mapWithKeys(fn ($category) => [$category->id => $category->inheritedDefaults()]);

        return view('assets.create', compact(
            'asset', 'categories', 'brands', 'assetModels', 'suppliers', 'departments',
            'locations', 'employees', 'customFields', 'customFieldValues', 'categoryDefaults'
        ));
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $this->validateAsset($request, $asset);
        $validated = $this->applyResolvedDefaults($validated, $request, $asset);
        $oldValues = $asset->toArray();

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('assets/images', 'public');
        }
        $validated['updated_by'] = auth()->id();

        $asset->update($validated);
        $this->handleDocumentUploads($request, $asset);
        $this->saveCustomFieldValues($request, $asset);
        AuditLog::log('updated', $asset, "Asset '{$asset->name}' was updated", $oldValues, $asset->fresh()->toArray());

        return redirect()->route('assets.show', $asset)->with('success', 'Asset updated successfully.');
    }

    // ─── Destroy ───────────────────────────────────────────────────

    public function destroy(Asset $asset)
    {
        // Block deletion if asset is actively assigned or deployed
        if (in_array($asset->status, ['assigned', 'deployed'])) {
            return back()->with('error', 'Cannot delete an asset that is currently assigned or deployed. Return it first.');
        }

        // Block if asset is in active maintenance
        if (in_array($asset->status, ['maintenance', 'in_repair'])) {
            return back()->with('error', 'Cannot delete an asset that is currently in maintenance. Complete the maintenance first.');
        }

        $assetName = $asset->name;
        $assetCode = $asset->asset_code;

        DB::transaction(function () use ($asset) {
            // Mark status as disposed-like state before soft delete for clarity
            $asset->update([
                'status' => 'disposed',
                'updated_by' => auth()->id(),
            ]);

            // Soft delete the asset (preserves all related history)
            $asset->delete();
        });

        AuditLog::log('deleted', $asset, "Asset '{$assetName}' ({$assetCode}) was soft-deleted by ".auth()->user()->name);

        return redirect()->route('assets.index')->with('success', "Asset '{$assetName}' deleted successfully.");
    }

    // ─── Assign ────────────────────────────────────────────────────

    public function assign(Request $request, Asset $asset)
    {
        if ($asset->category && ! ($asset->category->inheritedDefaults()['allow_assignment'] ?? true)) {
            return back()->with('error', 'Assets in this category are configured to disallow assignment.');
        }

        $activeAssignment = $asset->activeAssignment;
        if ($activeAssignment && $activeAssignment->assignment_type === 'location') {
            return back()->with('error', 'This asset is deployed to a location and cannot be assigned to an employee or department. Return it from the location first.');
        }
        if ($activeAssignment) {
            return back()->with('error', 'This asset already has an active assignment. Return it first before reassigning.');
        }

        $request->validate([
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
        $assetStatus = $type === 'employee' ? 'assigned' : 'deployed';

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

        DB::transaction(function () use ($request, $asset, $type, $assetStatus, $employeeId, $departmentId, $locationId) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            if (! in_array($asset->status, ['available', 'in_stock'], true) || $asset->assignments()->whereIn('status', ['assigned', 'deployed'])->exists()) {
                throw ValidationException::withMessages(['asset_id' => 'This asset is no longer available for assignment.']);
            }
            Assignment::create([
                'asset_id' => $asset->id,
                'assignment_type' => $type,
                'employee_id' => $employeeId,
                'location_id' => $locationId,
                'department_id' => $departmentId,
                'assigned_by' => auth()->id(),
                'assigned_date' => $request->assigned_date,
                'expected_return_date' => $request->expected_return_date,
                'condition_on_issue' => $request->condition_on_issue,
                'purpose' => $request->purpose,
                'status' => $assetStatus,
                'notes' => $request->notes,
            ]);

            $updates = [
                'status' => $assetStatus,
                'assigned_at' => now(),
                'expected_return_date' => $request->expected_return_date,
            ];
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

        $target = match ($type) {
            'employee' => 'employee #'.$employeeId,
            'location' => 'location #'.$locationId,
            'department' => 'department #'.$departmentId,
        };
        AuditLog::log('assigned', $asset, "Asset {$assetStatus} to {$target}");

        return redirect()->route('assets.show', $asset)->with('success', 'Asset assigned successfully.');
    }

    // ─── Return ────────────────────────────────────────────────────

    public function returnAsset(Request $request, Asset $asset)
    {
        $request->validate([
            'return_condition' => 'nullable|in:'.implode(',', self::CONDITIONS),
            'return_notes' => 'nullable|string|max:1000',
            'return_location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'return_department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
        ]);

        $active = $asset->activeAssignment;
        if (! $active) {
            return back()->with('error', 'No active assignment found.');
        }

        $returnDepartment = $request->filled('return_department_id')
         ? Department::find($request->return_department_id)
         : null;
        $resolvedLocationId = $returnDepartment?->location_id ?: $request->return_location_id;

        DB::transaction(function () use ($request, $asset, $active, $resolvedLocationId) {
            $asset = Asset::query()->lockForUpdate()->findOrFail($asset->id);
            $active = $asset->assignments()->lockForUpdate()->findOrFail($active->id);
            if (! in_array($active->status, ['assigned', 'deployed'], true)) {
                throw ValidationException::withMessages(['assignment' => 'This assignment has already been returned or transferred.']);
            }
            $active->update([
                'returned_date' => now(),
                'status' => 'returned',
                'return_notes' => $request->return_notes,
                'condition_on_return' => $request->return_condition,
            ]);

            $updates = [
                'status' => 'available',
                'employee_id' => null,
                'last_returned_at' => now(),
            ];
            if ($request->filled('return_condition')) {
                $updates['condition'] = $request->return_condition;
            }
            if ($resolvedLocationId) {
                $updates['location_id'] = $resolvedLocationId;
            }
            if ($request->filled('return_department_id')) {
                $updates['department_id'] = $request->return_department_id;
            }
            $asset->update($updates);
        });

        AuditLog::log('returned', $asset, 'Asset returned');

        return redirect()->route('assets.show', $asset)->with('success', 'Asset returned successfully.');
    }

    // ─── Transfer ──────────────────────────────────────────────────

    public function transfer(Request $request, Asset $asset)
    {
        if (in_array($asset->status, ['retired', 'disposed', 'lost', 'stolen', 'maintenance', 'in_repair'], true)) {
            return back()->with('error', 'Cannot transfer an asset that is retired, disposed, lost, stolen, or in maintenance.');
        }

        $request->validate([
            'to_location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'to_department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'to_employee_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'transfer_date' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
        ]);

        if ($request->filled('to_employee_id') && ! $asset->activeAssignment()->exists()) {
            return back()->with('error', 'Use Assign Asset to assign an unassigned asset to an employee.');
        }

        DB::transaction(function () use ($request, $asset) {
            AssetTransfer::create([
                'asset_id' => $asset->id,
                'from_location_id' => $asset->location_id,
                'to_location_id' => $request->to_location_id ?? $asset->location_id,
                'from_department_id' => $asset->department_id,
                'to_department_id' => $request->to_department_id ?? $asset->department_id,
                'from_employee_id' => $asset->employee_id,
                'to_employee_id' => $request->to_employee_id,
                'transfer_date' => $request->transfer_date,
                'reason' => $request->reason,
                'transferred_by' => auth()->id(),
                'status' => 'completed',
                'remarks' => $request->remarks,
            ]);

            $updates = [];
            if ($request->filled('to_location_id')) {
                $updates['location_id'] = $request->to_location_id;
            }
            if ($request->filled('to_department_id')) {
                $updates['department_id'] = $request->to_department_id;
            }
            if ($request->filled('to_employee_id')) {
                $newEmployeeId = (int) $request->to_employee_id;
                $updates['employee_id'] = $newEmployeeId;

                if ($activeAssignment = $asset->activeAssignment()->lockForUpdate()->first()) {
                    $activeAssignment->update([
                        'status' => 'transferred',
                        'returned_date' => $request->transfer_date,
                    ]);

                    Assignment::create([
                        'asset_id' => $asset->id,
                        'assignment_type' => 'employee',
                        'employee_id' => $newEmployeeId,
                        'department_id' => $request->to_department_id ?? $asset->department_id,
                        'location_id' => $request->to_location_id ?? $asset->location_id,
                        'assigned_by' => auth()->id(),
                        'assigned_date' => $request->transfer_date,
                        'status' => 'assigned',
                        'condition_on_issue' => $asset->condition,
                        'notes' => $request->reason ?: 'Transferred via asset transfer',
                    ]);
                    $updates['status'] = 'assigned';
                    $updates['assigned_at'] = now();
                }
            }
            if (! empty($updates)) {
                $asset->update($updates);
            }
        });

        AuditLog::log('transferred', $asset, 'Asset transferred');

        return redirect()->route('assets.show', $asset)->with('success', 'Transfer recorded successfully.');
    }

    // ─── Start Maintenance ─────────────────────────────────────────

    public function startMaintenance(Request $request, Asset $asset)
    {
        if (in_array($asset->status, ['retired', 'disposed', 'lost', 'stolen', 'maintenance', 'in_repair'], true)) {
            return back()->with('error', 'Maintenance cannot be started for an asset in its current status.');
        }
        $request->validate([
            'title' => 'nullable|string|max:255',
            'type' => 'required|in:'.implode(',', MaintenanceRecord::TYPES),
            'description' => 'required|string|max:1000',
            'issue_reported' => 'nullable|string|max:1000',
            'priority' => 'nullable|in:'.implode(',', MaintenanceRecord::PRIORITIES),
            'service_provider' => 'nullable|string|max:255',
            'technician' => 'nullable|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'warranty_claim' => 'nullable|boolean',
            'claim_number' => 'nullable|string|max:100',
            'start_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $asset): void {
            $lockedAsset = Asset::query()->lockForUpdate()->findOrFail($asset->id);

            MaintenanceRecord::create([
                'asset_id' => $lockedAsset->id,
                'title' => $request->title,
                'type' => $request->type,
                'description' => $request->description,
                'issue_reported' => $request->issue_reported,
                'priority' => $request->priority ?? 'medium',
                'service_provider' => $request->service_provider,
                'technician' => $request->technician,
                'cost' => $request->cost ?? 0,
                'warranty_claim' => $request->boolean('warranty_claim'),
                'claim_number' => $request->claim_number,
                'start_date' => $request->start_date,
                'due_date' => $request->due_date,
                'status' => 'ongoing',
                'previous_asset_status' => $lockedAsset->status,
                'notes' => $request->notes,
                'created_by' => auth()->id(),
            ]);

            $lockedAsset->update([
                'status' => 'maintenance',
                'last_maintenance_date' => $request->start_date,
            ]);
        });

        AuditLog::log('maintenance', $asset, "Maintenance started: {$request->type}");

        return redirect()->route('assets.show', $asset)->with('success', 'Maintenance record created.');
    }

    // ─── Retire ────────────────────────────────────────────────────

    public function retire(Request $request, Asset $asset)
    {
        $request->validate([
            'disposal_reason' => 'nullable|string|max:1000',
        ]);

        if ($asset->activeAssignment()->exists() || in_array($asset->status, ['assigned', 'deployed'], true)) {
            return back()->with('error', 'Cannot retire an assigned asset. Return it first.');
        }
        if (in_array($asset->status, ['maintenance', 'in_repair'], true)
            || $asset->maintenanceRecords()->whereIn('status', ['ongoing', 'pending'])->exists()) {
            return back()->with('error', 'Cannot retire an asset with active maintenance. Complete maintenance first.');
        }

        $asset->update([
            'status' => 'retired',
            'retired_at' => now(),
            'disposal_reason' => $request->disposal_reason,
        ]);

        AuditLog::log('retired', $asset, 'Asset retired');

        return redirect()->route('assets.show', $asset)->with('success', 'Asset retired.');
    }

    // ─── Dispose ───────────────────────────────────────────────────

    public function dispose(Request $request, Asset $asset)
    {
        $request->validate([
            'disposal_reason' => 'required|string|max:1000',
        ]);

        if ($asset->activeAssignment()->exists() || in_array($asset->status, ['assigned', 'deployed'], true)) {
            return back()->with('error', 'Cannot dispose of an assigned asset. Return it first.');
        }
        if (in_array($asset->status, ['maintenance', 'in_repair'], true)
            || $asset->maintenanceRecords()->whereIn('status', ['ongoing', 'pending'])->exists()) {
            return back()->with('error', 'Cannot dispose of an asset with active maintenance. Complete maintenance first.');
        }

        $asset->update([
            'status' => 'disposed',
            'disposed_at' => now(),
            'disposal_reason' => $request->disposal_reason,
        ]);

        AuditLog::log('disposed', $asset, "Asset disposed: {$request->disposal_reason}");

        return redirect()->route('assets.show', $asset)->with('success', 'Asset disposed.');
    }

    // ─── Upload Document ───────────────────────────────────────────

    public function uploadDocument(Request $request, Asset $asset)
    {
        $request->validate([
            'document' => 'required|file|mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg,webp,txt|max:10240',
            'doc_type' => 'required|in:image,invoice,document',
            'description' => 'nullable|string|max:255',
        ]);

        $file = $request->file('document');
        $quotaService = app(WorkspaceQuotaService::class);
        if (($workspace = WorkspaceContext::current()) && ! $quotaService->canUploadBytes($workspace, (int) $file->getSize())) {
            return back()->with('error', $quotaService->quotaExceededMessage($workspace, 'storage_mb'));
        }

        $path = $file->store('assets/documents', 'public');

        AssetDocument::create([
            'asset_id' => $asset->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'type' => $request->doc_type,
            'description' => $request->description,
            'file_size' => $file->getSize(),
            'uploaded_by' => auth()->id(),
        ]);

        return redirect()->route('assets.show', $asset)->with('success', 'Document uploaded.');
    }

    // ─── Record Audit ──────────────────────────────────────────────

    public function recordAudit(Request $request, Asset $asset)
    {
        $request->validate([
            'audit_date' => 'required|date',
            'audit_status' => 'required|in:verified,missing,damaged,relocated,pending',
            'condition_found' => 'nullable|in:'.implode(',', self::CONDITIONS),
            'notes' => 'nullable|string|max:1000',
        ]);

        AssetAudit::create([
            'asset_id' => $asset->id,
            'audit_date' => $request->audit_date,
            'audit_status' => $request->audit_status,
            'audited_by' => auth()->id(),
            'location_id' => $asset->location_id,
            'condition_found' => $request->condition_found,
            'notes' => $request->notes,
        ]);

        $asset->update([
            'last_audit_date' => $request->audit_date,
            'audit_status' => $request->audit_status,
            'verified_by' => auth()->id(),
            'audit_notes' => $request->notes,
        ]);

        if ($request->filled('condition_found')) {
            $asset->update(['condition' => $request->condition_found]);
        }

        AuditLog::log('audited', $asset, "Audit recorded: {$request->audit_status}");

        return redirect()->route('assets.show', $asset)->with('success', 'Audit recorded.');
    }

    // ─── Link Accessory ────────────────────────────────────────────

    public function linkAccessory(Request $request, Asset $asset)
    {
        $request->validate([
            'accessory_id' => ['required', WorkspaceRules::exists(Accessory::class)],
            'quantity' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:500',
        ]);

        $asset->accessories()->syncWithoutDetaching([
            $request->accessory_id => [
                'quantity' => $request->quantity ?? 1,
                'linked_at' => now(),
                'notes' => $request->notes,
            ],
        ]);

        return redirect()->route('assets.show', $asset)->with('success', 'Accessory linked.');
    }

    // ─── QR / Label ────────────────────────────────────────────────

    public function qrcode(Asset $asset)
    {
        return view('assets.qrcode', compact('asset'));
    }

    public function printLabel(Asset $asset)
    {
        $storedFields = Setting::get('asset_label_fields');
        $selectedFields = is_string($storedFields) ? json_decode($storedFields, true) : [];
        $selectedFields = is_array($selectedFields) && count($selectedFields)
            ? $selectedFields
            : ['asset_code', 'name', 'serial_number', 'category'];

        $labelSettings = [
            'title' => Setting::get('asset_label_title', Setting::get('company_name', 'ICT Asset Management')),
            'show_qr' => (bool) Setting::get('asset_label_show_qr', '1'),
            'width' => (int) Setting::get('asset_label_width', '350'),
            'height' => (int) Setting::get('asset_label_min_height', '0'),
        ];

        $labelValues = [
            'asset_code' => $asset->asset_code,
            'name' => $asset->name,
            'serial_number' => $asset->serial_number,
            'service_tag' => $asset->service_tag,
            'category' => $asset->category?->name,
            'brand' => $asset->brand?->name,
            'model' => $asset->assetModel?->name,
            'status' => $asset->status_label,
            'condition' => ucfirst((string) $asset->condition),
            'location' => $asset->location?->full_location,
            'department' => $asset->department?->name,
            'purchase_date' => $asset->purchase_date?->format('M d, Y'),
            'warranty_end' => $asset->warranty_end?->format('M d, Y'),
            'company_name' => Setting::get('company_name', 'ICT Asset Management'),
        ];

        $fieldLabels = [
            'asset_code' => 'Asset Code',
            'name' => 'Name',
            'serial_number' => 'S/N',
            'service_tag' => 'Service Tag',
            'category' => 'Category',
            'brand' => 'Brand',
            'model' => 'Model',
            'status' => 'Status',
            'condition' => 'Condition',
            'location' => 'Location',
            'department' => 'Department',
            'purchase_date' => 'Purchase Date',
            'warranty_end' => 'Warranty End',
            'company_name' => 'Company',
        ];

        return view('assets.print-label', compact('asset', 'selectedFields', 'labelSettings', 'labelValues', 'fieldLabels'));
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'asset_ids' => ['required', 'array', 'min:1', 'max:100'],
            'asset_ids.*' => ['integer', WorkspaceRules::exists(Asset::class)],
            'action' => ['required', 'in:update_status,transfer_location'],
            'status' => ['required_if:action,update_status', 'nullable', 'in:draft,in_stock,available,reserved,maintenance,in_repair,retired,disposed,lost,stolen'],
            'location_id' => ['required_if:action,transfer_location', 'nullable', WorkspaceRules::exists(Location::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $assets = Asset::query()->whereKey($validated['asset_ids'])->get();
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($assets, $validated, &$updated, &$skipped): void {
            foreach ($assets as $asset) {
                if ($validated['action'] === 'update_status') {
                    if ($asset->activeAssignment()->exists() && in_array($validated['status'], ['draft', 'in_stock', 'available', 'reserved', 'maintenance', 'in_repair', 'retired', 'disposed', 'lost', 'stolen'], true)) {
                        $skipped++;

                        continue;
                    }
                    if ($asset->maintenanceRecords()->whereIn('status', ['ongoing', 'pending'])->exists() && in_array($validated['status'], ['available', 'in_stock', 'retired', 'disposed'], true)) {
                        $skipped++;

                        continue;
                    }

                    $updates = ['status' => $validated['status'], 'updated_by' => auth()->id()];
                    if ($validated['status'] === 'retired') {
                        $updates['retired_at'] = now();
                    } elseif ($validated['status'] === 'disposed') {
                        $updates['disposed_at'] = now();
                        if (! empty($validated['notes'])) {
                            $updates['disposal_reason'] = $validated['notes'];
                        }
                    }

                    $asset->update($updates);
                    AuditLog::log('bulk_updated', $asset, "Bulk status update to {$validated['status']}");
                    $updated++;
                } elseif ($validated['action'] === 'transfer_location') {
                    $toLocationId = (int) $validated['location_id'];
                    if ((int) $asset->location_id === $toLocationId) {
                        $skipped++;

                        continue;
                    }

                    AssetTransfer::create([
                        'asset_id' => $asset->id,
                        'from_location_id' => $asset->location_id,
                        'to_location_id' => $toLocationId,
                        'from_department_id' => $asset->department_id,
                        'to_department_id' => $asset->department_id,
                        'from_employee_id' => $asset->employee_id,
                        'to_employee_id' => $asset->employee_id,
                        'transfer_date' => now()->toDateString(),
                        'reason' => ! empty($validated['notes']) ? $validated['notes'] : 'Bulk location transfer',
                        'transferred_by' => auth()->id(),
                        'status' => 'completed',
                    ]);

                    $asset->update([
                        'location_id' => $toLocationId,
                        'updated_by' => auth()->id(),
                    ]);
                    AuditLog::log('bulk_transferred', $asset, 'Bulk location transfer');
                    $updated++;
                }
            }
        });

        $message = "Bulk action completed: {$updated} asset(s) updated".($skipped > 0 ? ", {$skipped} skipped." : '.');

        return redirect()->route('assets.index')->with($updated > 0 ? 'success' : 'warning', $message);
    }

    public function bulkPrintLabels(Request $request)
    {
        $validated = $request->validate([
            'asset_ids' => ['required', 'array', 'min:1', 'max:100'],
            'asset_ids.*' => ['integer', WorkspaceRules::exists(Asset::class)],
        ]);

        $assets = Asset::with(['category', 'brand', 'assetModel', 'location.parent', 'department'])
            ->whereKey($validated['asset_ids'])
            ->orderBy('asset_code')
            ->get();

        $storedFields = Setting::get('asset_label_fields');
        $selectedFields = is_string($storedFields) ? json_decode($storedFields, true) : [];
        $selectedFields = is_array($selectedFields) && count($selectedFields)
            ? $selectedFields
            : ['asset_code', 'name', 'serial_number', 'category'];

        $labelSettings = [
            'title' => Setting::get('asset_label_title', Setting::get('company_name', 'ICT Asset Management')),
            'show_qr' => (bool) Setting::get('asset_label_show_qr', '1'),
            'width' => (int) Setting::get('asset_label_width', '350'),
            'height' => (int) Setting::get('asset_label_min_height', '0'),
        ];

        $fieldLabels = [
            'asset_code' => 'Asset Code',
            'name' => 'Name',
            'serial_number' => 'S/N',
            'service_tag' => 'Service Tag',
            'category' => 'Category',
            'brand' => 'Brand',
            'model' => 'Model',
            'status' => 'Status',
            'condition' => 'Condition',
            'location' => 'Location',
            'department' => 'Department',
            'purchase_date' => 'Purchase Date',
            'warranty_end' => 'Warranty End',
            'company_name' => 'Company',
        ];

        $companyName = Setting::get('company_name', 'ICT Asset Management');

        return view('assets.bulk-print-labels', compact('assets', 'selectedFields', 'labelSettings', 'fieldLabels', 'companyName'));
    }

    /**
     * Clone/duplicate an existing asset while clearing unique identifiers and custody state.
     */
    public function duplicate(Asset $asset)
    {
        $workspace = WorkspaceContext::current();
        $quotaService = app(WorkspaceQuotaService::class);
        if ($workspace && ! $quotaService->canCreateAsset($workspace)) {
            return back()->with('error', 'Your workspace has reached its plan asset limit. Upgrade your plan to duplicate assets.');
        }

        $replicateAsset = function () use ($asset): Asset {
            $replicated = $asset->replicate([
                'asset_code',
                'serial_number',
                'service_tag',
                'mac_address',
                'ip_address',
                'barcode',
                'qr_code',
                'hostname',
                'employee_id',
                'assigned_at',
                'expected_return_date',
                'last_returned_at',
                'retired_at',
                'disposed_at',
                'disposal_reason',
                'last_audit_date',
                'audit_status',
                'verified_by',
                'audit_notes',
            ]);

            $replicated->fill([
                'asset_code' => Asset::generateAssetCode(),
                'name' => $asset->name.' (Copy)',
                'status' => 'available',
                'created_by' => auth()->id(),
                'updated_by' => auth()->id(),
            ]);
            $replicated->save();

            $customValues = CustomFieldValue::where('model_type', self::MORPH)
                ->where('model_id', $asset->id)
                ->get(['custom_field_id', 'value']);

            foreach ($customValues as $cfv) {
                CustomFieldValue::create([
                    'custom_field_id' => $cfv->custom_field_id,
                    'model_type' => self::MORPH,
                    'model_id' => $replicated->id,
                    'value' => $cfv->value,
                ]);
            }

            AuditLog::log('duplicated', $replicated, "Duplicated from {$asset->asset_code}");

            return $replicated;
        };

        try {
            $clone = $workspace
                ? $quotaService->withLock($workspace, 'assets', 1, $replicateAsset)
                : DB::transaction($replicateAsset);
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.edit', $clone)
            ->with('success', "Asset duplicated as {$clone->asset_code}. Update its serial number and unique details.");
    }

    /**
     * Render the barcode / QR quick-scan lookup workspace view.
     */
    public function scan()
    {
        return view('assets.scan');
    }

    /**
     * Look up an asset within the current workspace by asset code, barcode, serial number, or service tag.
     */
    public function scanLookup(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:120'],
        ]);

        $code = trim($validated['code']);

        $asset = Asset::with(['category', 'brand', 'assetModel', 'location.parent', 'department', 'employee'])
            ->where(function ($query) use ($code): void {
                $query->where('asset_code', $code)
                    ->orWhere('barcode', $code)
                    ->orWhere('serial_number', $code)
                    ->orWhere('service_tag', $code);
                if (ctype_digit($code)) {
                    $query->orWhere('id', (int) $code);
                }
            })
            ->first();

        if (! $asset) {
            $asset = Asset::with(['category', 'brand', 'assetModel', 'location.parent', 'department', 'employee'])
                ->where(function ($query) use ($code): void {
                    $query->where('asset_code', 'like', "%{$code}%")
                        ->orWhere('barcode', 'like', "%{$code}%")
                        ->orWhere('serial_number', 'like', "%{$code}%")
                        ->orWhere('service_tag', 'like', "%{$code}%");
                })
                ->first();
        }

        if (! $asset) {
            return response()->json([
                'found' => false,
                'message' => 'No asset found matching that code.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'asset' => [
                'id' => $asset->id,
                'asset_code' => $asset->asset_code,
                'name' => $asset->name,
                'serial_number' => $asset->serial_number,
                'barcode' => $asset->barcode,
                'status' => $asset->status,
                'status_label' => $asset->status_label,
                'status_badge' => $asset->status_badge,
                'condition' => ucfirst((string) ($asset->condition ?? '')),
                'condition_badge' => $asset->condition_badge,
                'category' => $asset->category?->name,
                'brand' => $asset->brand?->name,
                'model' => $asset->assetModel?->name,
                'location' => $asset->location?->full_location ?? $asset->location?->name,
                'department' => $asset->department?->name,
                'assignee' => $asset->assigned_employee?->name,
                'warranty_status_label' => $asset->warranty_status_label,
                'warranty_status_color' => $asset->warranty_status_color,
                'urls' => [
                    'show' => route('assets.show', $asset),
                    'edit' => auth()->user()?->hasPermission('assets.edit') ? route('assets.edit', $asset) : null,
                    'print_label' => route('assets.print-label', $asset),
                    'qrcode' => route('assets.qrcode', $asset),
                ],
            ],
        ]);
    }

    // ─── Helpers ───────────────────────────────────────────────────

    private function validateAsset(Request $request, ?Asset $asset = null): array
    {
        $category = null;
        if ($request->filled('category_id')) {
            $category = Category::forType('asset')->find($request->input('category_id'));
        }
        $defaults = $category?->inheritedDefaults() ?? [];

        $rules = [
            'asset_code' => [
                ($defaults['requires_asset_code'] ?? true) ? 'required' : 'nullable',
                'string',
                'max:100',
                WorkspaceRules::unique(Asset::class, 'asset_code', $asset?->id),
            ],
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'brand_id' => ['nullable', WorkspaceRules::exists(Brand::class)],
            'asset_model_id' => ['nullable', WorkspaceRules::exists(AssetModel::class)],
            'serial_number' => (($defaults['requires_serial'] ?? false) ? 'required' : 'nullable').'|string|max:255',
            'service_tag' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'asset_type' => 'nullable|string|max:100',
            'ownership_type' => 'nullable|in:owned,leased,rented',
            'criticality_level' => 'nullable|in:low,medium,high',
            'status' => 'required|in:'.implode(',', self::STATUSES),
            'condition' => 'required|in:'.implode(',', self::CONDITIONS),
            'employee_id' => ['nullable', WorkspaceRules::exists(Employee::class)],
            'department_id' => ['nullable', WorkspaceRules::exists(Department::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'purchase_date' => (($defaults['requires_purchase_date'] ?? false) ? 'required' : 'nullable').'|date',
            'delivery_date' => 'nullable|date',
            'purchase_cost' => 'nullable|numeric|min:0',
            'invoice_number' => 'nullable|string|max:100',
            'po_number' => 'nullable|string|max:100',
            'warranty_start' => (($defaults['requires_warranty'] ?? false) ? 'required' : 'nullable').'|date',
            'warranty_end' => (($defaults['requires_warranty'] ?? false) ? 'required' : 'nullable').'|date',
            'warranty_type' => 'nullable|string|max:100',
            'depreciation_rate' => 'nullable|numeric|min:0|max:100',
            'depreciation_method' => 'nullable|in:straight_line,declining_balance',
            'depreciation_start_date' => 'nullable|date',
            'useful_life_years' => 'nullable|integer|min:1|max:50',
            'salvage_value' => 'nullable|numeric|min:0',
            'cost_center' => 'nullable|string|max:100',
            'operating_system' => 'nullable|string|max:100',
            'os_version' => 'nullable|string|max:100',
            'processor' => 'nullable|string|max:150',
            'ram' => 'nullable|string|max:50',
            'storage_capacity' => 'nullable|string|max:100',
            'graphics' => 'nullable|string|max:150',
            'hostname' => 'nullable|string|max:100',
            'ip_address' => 'nullable|string|max:45',
            'mac_address' => 'nullable|string|max:17',
            'bios_version' => 'nullable|string|max:100',
            'encrypted' => 'nullable|boolean',
            'antivirus_installed' => 'nullable|boolean',
            'domain_joined' => 'nullable|boolean',
            'mdm_enrolled' => 'nullable|boolean',
            'compliance_status' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'documents' => 'nullable|array',
            'documents.*' => 'file|mimes:pdf,doc,docx,xls,xlsx,csv,png,jpg,jpeg,webp,txt|max:10240',
        ];

        $validated = $request->validate($rules);
        $validated['encrypted'] = $request->boolean('encrypted');
        $validated['antivirus_installed'] = $request->boolean('antivirus_installed');
        $validated['domain_joined'] = $request->boolean('domain_joined');
        $validated['mdm_enrolled'] = $request->boolean('mdm_enrolled');

        // Validate model-brand-category consistency
        if (! empty($validated['asset_model_id'])) {
            $model = AssetModel::find($validated['asset_model_id']);
            if ($model) {
                if (! empty($validated['brand_id']) && $model->brand_id != $validated['brand_id']) {
                    throw ValidationException::withMessages([
                        'asset_model_id' => 'Selected model does not belong to the selected brand.',
                    ]);
                }
                if (! empty($validated['category_id']) && $model->category_id && $model->category_id != $validated['category_id']) {
                    throw ValidationException::withMessages([
                        'asset_model_id' => 'Selected model belongs to a different category.',
                    ]);
                }
            }
        }

        return $validated;
    }

    /**
     * AJAX endpoint: resolve layered defaults for Category → Brand → Model.
     */
    public function resolveDefaults(Request $request)
    {
        $resolver = new AssetDefaultResolverService;
        $result = $resolver->resolve(
            $request->input('category_id') ? (int) $request->input('category_id') : null,
            $request->input('brand_id') ? (int) $request->input('brand_id') : null,
            $request->input('model_id') ? (int) $request->input('model_id') : null,
        );

        $warnings = $resolver->validateCombination(
            $request->input('category_id') ? (int) $request->input('category_id') : null,
            $request->input('brand_id') ? (int) $request->input('brand_id') : null,
            $request->input('model_id') ? (int) $request->input('model_id') : null,
        );

        $result['warnings'] = $warnings;

        return response()->json($result);
    }

    private function applyResolvedDefaults(array $validated, Request $request, ?Asset $asset = null): array
    {
        $resolver = new AssetDefaultResolverService;
        $result = $resolver->resolve(
            ! empty($validated['category_id']) ? (int) $validated['category_id'] : null,
            ! empty($validated['brand_id']) ? (int) $validated['brand_id'] : null,
            ! empty($validated['asset_model_id']) ? (int) $validated['asset_model_id'] : null,
        );

        $defaults = $result['defaults'];
        $rules = $result['rules'];

        // Auto-generate asset code if required and empty
        if (empty($validated['asset_code']) && ($rules['requires_asset_code'] ?? true)) {
            $validated['asset_code'] = $asset?->asset_code ?: Asset::generateAssetCode();
        }

        // Fill empty fields from resolved defaults (only if user hasn't provided a value)
        if (empty($validated['useful_life_years']) && ! empty($defaults['useful_life_years'])) {
            $validated['useful_life_years'] = $defaults['useful_life_years'];
        }

        if (($validated['depreciation_rate'] ?? null) === null && isset($defaults['depreciation_rate'])) {
            $validated['depreciation_rate'] = $defaults['depreciation_rate'];
        }

        if (empty($validated['purchase_date']) && ($rules['requires_purchase_date'] ?? false)) {
            $validated['purchase_date'] = now()->toDateString();
        }

        $warrantyMonths = $defaults['default_warranty_months'] ?? null;

        if (empty($validated['warranty_start']) && ! empty($validated['purchase_date']) && $warrantyMonths) {
            $validated['warranty_start'] = $validated['purchase_date'];
        }

        if (empty($validated['warranty_end']) && ! empty($validated['warranty_start']) && $warrantyMonths) {
            $validated['warranty_end'] = now()->parse($validated['warranty_start'])
                ->addMonths((int) $warrantyMonths)->toDateString();
        }

        if (empty($validated['depreciation_method']) && ($rules['allow_depreciation'] ?? true) && ! empty($validated['depreciation_rate'])) {
            $validated['depreciation_method'] = $defaults['depreciation_method'] ?? 'straight_line';
        }

        if (empty($validated['depreciation_start_date']) && ! empty($validated['purchase_date']) && ! empty($validated['depreciation_method'])) {
            $validated['depreciation_start_date'] = $validated['purchase_date'];
        }

        return $validated;
    }

    // ─── Export ────────────────────────────────────────────────────

    public function export(Request $request, string $format)
    {
        $query = Asset::with(['category', 'brand', 'assetModel', 'location', 'department', 'employee']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')->orWhere('asset_code', 'like', '%'.$request->search.'%');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }
        if ($request->filled('location_id')) {
            $query->where('location_id', $request->location_id);
        }

        $assets = $query->orderBy('created_at', 'desc')->get();
        $headers = ['Asset Code', 'Name', 'Category', 'Brand', 'Model', 'Serial No.', 'Status', 'Condition', 'Location', 'Department', 'Assigned To', 'Purchase Cost', 'Purchase Date', 'Warranty End'];
        $rows = $assets->map(fn ($a) => [
            $a->asset_code, $a->name,
            $a->category?->name, $a->brand?->name, $a->assetModel?->name,
            $a->serial_number, ucfirst($a->status), ucfirst($a->condition ?? ''),
            $a->location?->full_location ?? $a->location?->name, $a->department?->name, $a->employee?->name,
            $a->purchase_cost, $a->purchase_date?->format('Y-m-d'), $a->warranty_end?->format('Y-m-d'),
        ]);

        return match ($format) {
            'csv' => $this->downloadCsv($headers, $rows, 'assets_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'assets_export_'.now()->format('Ymd')),
            'pdf' => $this->downloadPdf('exports.assets_pdf', ['assets' => $assets, 'generatedAt' => now()], 'assets_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }

    private function handleDocumentUploads(Request $request, Asset $asset): void
    {
        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $doc) {
                $path = $doc->store('assets/documents', 'public');
                AssetDocument::create([
                    'asset_id' => $asset->id,
                    'file_name' => $doc->getClientOriginalName(),
                    'file_path' => $path,
                    'type' => 'document',
                    'file_size' => $doc->getSize(),
                    'uploaded_by' => auth()->id(),
                ]);
            }
        }
    }

    private function saveCustomFieldValues(Request $request, Asset $asset): void
    {
        $customFields = CustomField::where('applies_to', 'asset')->where('is_active', true)->get();

        foreach ($customFields as $field) {
            $value = $request->input('custom_field.'.$field->id);
            if ($field->field_type === 'checkbox') {
                $value = $request->boolean('custom_field.'.$field->id) ? '1' : '0';
            }
            CustomFieldValue::updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'model_type' => self::MORPH,
                    'model_id' => $asset->id,
                ],
                ['value' => $value]
            );
        }
    }
}
