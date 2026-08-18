<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\AccessoryUnit;
use App\Models\AccessoryIssue;
use App\Models\AccessoryStockMovement;
use App\Models\Category;
use App\Models\Brand;
use App\Models\AssetModel;
use App\Models\Supplier;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Location;
use App\Models\AuditLog;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Traits\ExportHelper;
use App\Services\NotificationService;

class AccessoryController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:accessories.view', only: ['index', 'show', 'history', 'manageUnits']),
            new Middleware('permission:accessories.create', only: ['create', 'store', 'addUnit', 'updateUnit']),
            new Middleware('permission:accessories.edit', only: ['edit', 'update', 'stockIn', 'stockAdjust']),
            new Middleware('permission:accessories.delete', only: ['destroy', 'deleteUnit']),
            new Middleware('permission:accessories.issue', only: ['issue', 'voidIssue']),
            new Middleware('permission:accessories.return', only: ['returnIssue']),
        ];
    }

    private const MORPH_TYPE = 'App\\Models\\AccessoryItem';

    // -------------------------------------------------------------------------
    // CRUD
    // -------------------------------------------------------------------------

    public function index(Request $request)
    {
        $query = Accessory::with(['category', 'brand', 'supplier', 'location']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%')
                  ->orWhere('barcode', 'like', '%' . $request->search . '%');
            });
        }
        if ($request->filled('category_id'))    { $query->where('category_id', $request->category_id); }
        if ($request->filled('tracking_type'))   { $query->where('tracking_type', $request->tracking_type); }
        if ($request->filled('issue_type'))      { $query->where('issue_type', $request->issue_type); }
        if ($request->filled('status'))          { $query->where('status', $request->status); }
        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'out') {
                $query->where('available_quantity', '<=', 0);
            } elseif ($request->stock_status === 'low') {
                $query->where('available_quantity', '>', 0)
                      ->whereColumn('available_quantity', '<=', 'min_stock_level');
            } elseif ($request->stock_status === 'in') {
                $query->whereColumn('available_quantity', '>', 'min_stock_level');
            }
        }

        $accessories = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories  = Category::orderBy('name')->get();

        return view('accessories.index', compact('accessories', 'categories'));
    }

    public function create()
    {
        $categories   = Category::orderBy('name')->get();
        $brands       = Brand::where('is_active', true)->orderBy('name')->get();
        $assetModels  = AssetModel::where('is_active', true)->orderBy('name')->get();
        $suppliers    = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations    = Location::with('parent')->where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'accessory')->where('is_active', true)->orderBy('sort_order')->get();
        return view('accessories.create', compact('categories', 'brands', 'assetModels', 'suppliers', 'locations', 'customFields'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'sku'              => 'nullable|string|max:100|unique:accessories,sku',
            'barcode'          => 'nullable|string|max:100',
            'description'      => 'nullable|string',
            'category_id'      => 'nullable|exists:categories,id',
            'brand_id'         => 'nullable|exists:brands,id',
            'model_id'         => 'nullable|exists:asset_models,id',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'location_id'      => 'nullable|exists:locations,id',
            'tracking_type'    => 'required|in:quantity_only,serialized',
            'issue_type'       => 'required|in:returnable,non_returnable',
            'unit_of_measure'  => 'nullable|string|max:50',
            'unit_price'       => 'nullable|numeric|min:0',
            'min_stock_level'  => 'required|integer|min:0',
            'reorder_point'    => 'nullable|integer|min:0',
            'max_stock_level'  => 'nullable|integer|min:0',
            'opening_stock'    => 'nullable|integer|min:0',
            'serial_numbers'   => 'nullable|string',
            'status'           => 'required|in:active,inactive,discontinued',
            'notes'            => 'nullable|string',
        ]);

        $serialNumbers = collect(preg_split('/\r\n|\r|\n/', (string) $request->input('serial_numbers', '')))
            ->map(fn ($serial) => trim($serial))
            ->filter()
            ->values();

        if (($validated['tracking_type'] ?? null) === 'serialized') {
            if ($serialNumbers->isEmpty()) {
                return back()
                    ->withErrors(['serial_numbers' => 'Please enter at least one serial number for serialized accessories.'])
                    ->withInput();
            }

            $duplicatesInRequest = $serialNumbers->duplicates();
            if ($duplicatesInRequest->isNotEmpty()) {
                return back()
                    ->withErrors(['serial_numbers' => 'Duplicate serial numbers were entered. Each serialized unit must be unique.'])
                    ->withInput();
            }

            $existingSerials = AccessoryUnit::whereIn('serial_number', $serialNumbers)->pluck('serial_number');
            if ($existingSerials->isNotEmpty()) {
                return back()
                    ->withErrors(['serial_numbers' => 'These serial numbers already exist: ' . $existingSerials->implode(', ')])
                    ->withInput();
            }
        }

        $openingStock = ($validated['tracking_type'] ?? null) === 'serialized'
            ? $serialNumbers->count()
            : (int) ($request->input('opening_stock', 0));

        DB::transaction(function () use ($request, $validated, $openingStock, $serialNumbers, &$accessory) {
            $accessory = Accessory::create(array_merge(
                collect($validated)->except(['opening_stock', 'serial_numbers'])->toArray(),
                [
                    'total_quantity'     => $openingStock,
                    'available_quantity' => $openingStock,
                    'issued_quantity'    => 0,
                    'damaged_quantity'   => 0,
                    'lost_quantity'      => 0,
                ]
            ));

            if (($validated['tracking_type'] ?? null) === 'serialized' && $serialNumbers->isNotEmpty()) {
                foreach ($serialNumbers as $serialNumber) {
                    AccessoryUnit::create([
                        'accessory_id'  => $accessory->id,
                        'serial_number' => $serialNumber,
                        'status'        => 'available',
                        'condition'     => 'new',
                        'location_id'   => $validated['location_id'] ?? null,
                        'notes'         => 'Created from opening serialized stock',
                    ]);
                }
            }

            if ($openingStock > 0) {
                AccessoryStockMovement::create([
                    'accessory_id'  => $accessory->id,
                    'movement_type' => 'stock_in',
                    'quantity'      => $openingStock,
                    'notes'         => ($validated['tracking_type'] ?? null) === 'serialized'
                        ? 'Opening serialized stock'
                        : 'Opening stock',
                    'performed_by'  => auth()->id(),
                ]);
            }
        });

        $this->saveCustomFieldValues($request, $accessory);
        AuditLog::log('created', $accessory, "Accessory '{$accessory->name}' was created");
        return redirect()->route('accessories.show', $accessory)->with('success', 'Accessory created successfully.');
    }

    public function show(Accessory $accessory)
    {
        $accessory->load([
            'category', 'brand', 'assetModel', 'supplier', 'location',
            'issues.issuedByUser', 'issues.returnedByUser', 'issues.accessoryUnit',
            'stockMovements.performedBy',
        ]);

        if ($accessory->is_serialized) {
            $accessory->load('units.location.parent', 'units.assignedEmployee', 'units.assignedDepartment');
        }

        // Recalculate stock from movement history and persist if drifted
        self::syncAccessoryStock($accessory);

        $employees  = Employee::where('status', 'active')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $locations   = Location::with('parent')->where('is_active', true)->orderBy('name')->get();

        $customFields = CustomField::where('applies_to', 'accessory')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH_TYPE)
            ->where('model_id', $accessory->id)
            ->pluck('value', 'custom_field_id');

        return view('accessories.show', compact(
            'accessory', 'employees', 'departments', 'locations',
            'customFields', 'customFieldValues'
        ));
    }

    public function edit(Accessory $accessory)
    {
        $categories   = Category::orderBy('name')->get();
        $brands       = Brand::where('is_active', true)->orderBy('name')->get();
        $assetModels  = AssetModel::where('is_active', true)->orderBy('name')->get();
        $suppliers    = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations    = Location::where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'accessory')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH_TYPE)
            ->where('model_id', $accessory->id)
            ->pluck('value', 'custom_field_id');
        return view('accessories.create', compact(
            'accessory', 'categories', 'brands', 'assetModels', 'suppliers',
            'locations', 'customFields', 'customFieldValues'
        ));
    }

    public function update(Request $request, Accessory $accessory)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'sku'              => 'nullable|string|max:100|unique:accessories,sku,' . $accessory->id,
            'barcode'          => 'nullable|string|max:100',
            'description'      => 'nullable|string',
            'category_id'      => 'nullable|exists:categories,id',
            'brand_id'         => 'nullable|exists:brands,id',
            'model_id'         => 'nullable|exists:asset_models,id',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'location_id'      => 'nullable|exists:locations,id',
            'tracking_type'    => 'required|in:quantity_only,serialized',
            'issue_type'       => 'required|in:returnable,non_returnable',
            'unit_of_measure'  => 'nullable|string|max:50',
            'unit_price'       => 'nullable|numeric|min:0',
            'min_stock_level'  => 'required|integer|min:0',
            'reorder_point'    => 'nullable|integer|min:0',
            'max_stock_level'  => 'nullable|integer|min:0',
            'status'           => 'required|in:active,inactive,discontinued',
            'notes'            => 'nullable|string',
        ]);

        $accessory->update($validated);
        $this->saveCustomFieldValues($request, $accessory);
        AuditLog::log('updated', $accessory, "Accessory '{$accessory->name}' was updated");
        return redirect()->route('accessories.show', $accessory)->with('success', 'Accessory updated successfully.');
    }

    public function destroy(Accessory $accessory)
    {
        if ($accessory->activeIssues()->exists()) {
            return redirect()->route('accessories.show', $accessory)
                ->with('error', 'Cannot delete: this accessory has active issues outstanding.');
        }
        AuditLog::log('deleted', $accessory, "Accessory '{$accessory->name}' was deleted");
        CustomFieldValue::where('model_type', self::MORPH_TYPE)->where('model_id', $accessory->id)->delete();
        $accessory->delete();
        return redirect()->route('accessories.index')->with('success', 'Accessory deleted successfully.');
    }

    // -------------------------------------------------------------------------
    // Stock In
    // -------------------------------------------------------------------------

    public function stockIn(Request $request, Accessory $accessory)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'notes'    => 'nullable|string|max:500',
        ]);

        $qty = (int) $request->quantity;

        $accessory->increment('total_quantity', $qty);
        $accessory->increment('available_quantity', $qty);

        AccessoryStockMovement::create([
            'accessory_id'  => $accessory->id,
            'movement_type' => 'stock_in',
            'quantity'      => $qty,
            'notes'         => $request->notes,
            'performed_by'  => auth()->id(),
        ]);

        AuditLog::log('stock_in', $accessory, "Stock in: {$qty} units of '{$accessory->name}'");
        return redirect()->route('accessories.show', $accessory)->with('success', "{$qty} units added to stock.");
    }

    // -------------------------------------------------------------------------
    // Issue
    // -------------------------------------------------------------------------

    public function issue(Request $request, Accessory $accessory)
    {
        $rules = [
            'issued_to_type'       => 'required|in:employee,department,location',
            'issued_to_id'         => 'required|integer',
            'issued_at'            => 'required|date',
            'remarks'              => 'nullable|string|max:1000',
            'condition_on_issue'   => 'nullable|string|max:100',
        ];

        if ($accessory->is_returnable) {
            $rules['expected_return_date'] = 'nullable|date|after_or_equal:issued_at';
        }

        if ($accessory->is_serialized) {
            $rules['accessory_unit_id'] = 'required|exists:accessory_units,id';
        } else {
            $rules['quantity'] = 'required|integer|min:1|max:' . $accessory->available_quantity;
        }

        $validated = $request->validate($rules);

        if ($accessory->is_serialized) {
            $unit = AccessoryUnit::where('id', $validated['accessory_unit_id'])
                ->where('accessory_id', $accessory->id)
                ->whereIn('status', ['available', 'returned'])
                ->first();

            if (!$unit) {
                return back()->with('error', 'Selected unit is not available for issue.');
            }
        }

        DB::transaction(function () use ($request, $accessory, $validated) {
            $qty    = $accessory->is_serialized ? 1 : (int) $validated['quantity'];
            $status = $accessory->is_returnable ? 'issued' : 'consumed';

            $issue = AccessoryIssue::create([
                'accessory_id'         => $accessory->id,
                'accessory_unit_id'    => $accessory->is_serialized ? $validated['accessory_unit_id'] : null,
                'issue_type'           => $accessory->issue_type,
                'tracking_type'        => $accessory->tracking_type,
                'issued_to_type'       => $validated['issued_to_type'],
                'issued_to_id'         => $validated['issued_to_id'],
                'quantity'             => $qty,
                'issued_by'            => auth()->id(),
                'issued_at'            => $validated['issued_at'],
                'expected_return_date' => $request->expected_return_date ?? null,
                'status'               => $status,
                'condition_on_issue'   => $request->condition_on_issue ?? null,
                'remarks'              => $request->remarks ?? null,
            ]);

            // Update unit if serialized
            if ($accessory->is_serialized) {
                $unit = AccessoryUnit::find($validated['accessory_unit_id']);
                if ($unit) {
                    $unit->update([
                        'status'                    => 'assigned',
                        'assigned_to_employee_id'   => $validated['issued_to_type'] === 'employee'   ? $validated['issued_to_id'] : null,
                        'assigned_to_department_id' => $validated['issued_to_type'] === 'department' ? $validated['issued_to_id'] : null,
                    ]);
                }
            }

            // Update stock counters
            $accessory->decrement('available_quantity', $qty);
            $accessory->increment('issued_quantity', $qty); // tracks issued (returnable) or consumed (non-returnable)

            // Record movement
            AccessoryStockMovement::create([
                'accessory_id'      => $accessory->id,
                'accessory_unit_id' => $issue->accessory_unit_id,
                'movement_type'     => 'issue',
                'quantity'          => $qty,
                'reference_type'    => AccessoryIssue::class,
                'reference_id'      => $issue->id,
                'performed_by'      => auth()->id(),
                'notes'             => $request->remarks,
            ]);
        });

        $accessory->refresh();
        if ((int) $accessory->available_quantity <= (int) $accessory->min_stock_level) {
            NotificationService::stockAlert(
                'Accessory',
                $accessory->name,
                (int) $accessory->available_quantity,
                (int) $accessory->min_stock_level,
                route('accessories.show', $accessory)
            );
        }

        return redirect()->route('accessories.show', $accessory)->with('success', 'Accessory issued successfully.');
    }

    // -------------------------------------------------------------------------
    // Return
    // -------------------------------------------------------------------------

    public function returnIssue(Request $request, Accessory $accessory, AccessoryIssue $issue)
    {
        $request->validate([
            'condition_on_return'  => 'nullable|string|max:100',
            'remarks'              => 'nullable|string|max:1000',
            'return_quantity'      => 'nullable|integer|min:1|max:' . max(1, $issue->remaining_quantity),
            'return_location_id'   => 'nullable|exists:locations,id',
            'return_department_id' => 'nullable|exists:departments,id',
        ]);

        $returnDepartment = $request->filled('return_department_id')
            ? Department::find($request->return_department_id)
            : null;
        $resolvedLocationId = $returnDepartment?->location_id ?: $request->return_location_id;

        if (!$accessory->is_returnable) {
            return back()->with('error', 'This accessory is non-returnable.');
        }
        if (!in_array($issue->status, ['issued', 'partially_returned'])) {
            return back()->with('error', 'This issue record cannot be returned.');
        }
        if ($issue->remaining_quantity <= 0) {
            return back()->with('error', 'This issue has already been fully returned.');
        }

        DB::transaction(function () use ($request, $accessory, $issue, $resolvedLocationId) {
            $currentReturned = (int) ($issue->returned_quantity ?? 0);
            $remainingQty = max(0, $issue->quantity - $currentReturned);
            $returnQty = (int) ($request->return_quantity ?? $remainingQty);
            $returnQty = min($returnQty, $remainingQty);
            $newReturnedQty = $currentReturned + $returnQty;
            $fullyReturned = $newReturnedQty >= (int) $issue->quantity;
            $newStatus = $fullyReturned ? 'returned' : 'partially_returned';

            $issue->update([
                'returned_at'         => $fullyReturned ? now() : null,
                'returned_by'         => auth()->id(),
                'returned_quantity'   => $newReturnedQty,
                'status'              => $newStatus,
                'condition_on_return' => $request->condition_on_return,
                'remarks'             => trim(($issue->remarks ? $issue->remarks : '') . ($request->remarks ? ' | Return: ' . $request->remarks : ''), ' |'),
            ]);

            // Update unit if serialized
            if ($accessory->is_serialized && $issue->accessory_unit_id && $fullyReturned) {
                AccessoryUnit::where('id', $issue->accessory_unit_id)->update([
                    'status'                    => 'available',
                    'assigned_to_employee_id'   => null,
                    'assigned_to_department_id' => null,
                ]);
            }

            // Update stock counters
            $accessory->increment('available_quantity', $returnQty);
            $accessory->decrement('issued_quantity', $returnQty);

            // Update accessory location/department if specified
            if ($resolvedLocationId) {
                $accessory->update(['location_id' => $resolvedLocationId]);
            }

            // Record movement
            AccessoryStockMovement::create([
                'accessory_id'      => $accessory->id,
                'accessory_unit_id' => $issue->accessory_unit_id,
                'movement_type'     => 'return',
                'quantity'          => $returnQty,
                'reference_type'    => AccessoryIssue::class,
                'reference_id'      => $issue->id,
                'performed_by'      => auth()->id(),
                'notes'             => $request->remarks,
            ]);
        });

        return redirect()->route('accessories.show', $accessory)->with('success', 'Return processed successfully.');
    }

    // -------------------------------------------------------------------------
    // Void Consumed Issue
    // -------------------------------------------------------------------------

    public function voidIssue(Request $request, Accessory $accessory, AccessoryIssue $issue)
    {
        if ($issue->accessory_id !== $accessory->id) {
            abort(404);
        }

        if ($issue->status !== 'consumed') {
            return back()->with('error', 'Only consumed (non-returnable) issues can be voided. Use Return for returnable items.');
        }

        DB::transaction(function () use ($request, $accessory, $issue) {
            $qty = (int) $issue->quantity;

            // Restore stock counters
            $accessory->increment('available_quantity', $qty);
            $accessory->decrement('issued_quantity', $qty);

            // Restore serialized unit if applicable
            if ($accessory->is_serialized && $issue->accessory_unit_id) {
                AccessoryUnit::where('id', $issue->accessory_unit_id)->update([
                    'status'                    => 'available',
                    'assigned_to_employee_id'   => null,
                    'assigned_to_department_id' => null,
                ]);
            }

            // Record reversal movement
            AccessoryStockMovement::create([
                'accessory_id'      => $accessory->id,
                'accessory_unit_id' => $issue->accessory_unit_id,
                'movement_type'     => 'return',
                'quantity'          => $qty,
                'reference_type'    => AccessoryIssue::class,
                'reference_id'      => $issue->id,
                'performed_by'      => auth()->id(),
                'notes'             => 'Voided consumed issue' . ($request->remarks ? ': ' . $request->remarks : ''),
            ]);

            // Mark the issue as reversed using an allowed status value
            $issue->update([
                'status'            => 'returned',
                'returned_at'       => now(),
                'returned_by'       => auth()->id(),
                'returned_quantity' => $qty,
                'remarks'           => trim(($issue->remarks ?? '') . ' | Void reversal by ' . auth()->user()->name . ' on ' . now()->format('M d, Y'), ' |'),
            ]);
        });

        AuditLog::log('voided', $accessory, "Voided consumed issue of {$issue->quantity} units of '{$accessory->name}'");
        return redirect()->route('accessories.show', $accessory)->with('success', 'Consumed issue voided and stock restored.');
    }

    // -------------------------------------------------------------------------
    // Stock Adjustment
    // -------------------------------------------------------------------------

    public function stockAdjust(Request $request, Accessory $accessory)
    {
        $rules = [
            'adjustment_type' => $accessory->is_serialized
                ? 'required|in:correction_remove,damaged,lost'
                : 'required|in:correction_add,correction_remove,damaged,lost',
            'quantity'        => 'required|integer|min:1',
            'notes'           => 'nullable|string|max:500',
        ];

        if ($accessory->is_serialized) {
            $rules['accessory_unit_id'] = 'required|exists:accessory_units,id';
        }

        $request->validate($rules);

        $qty  = (int) $request->quantity;
        $type = $request->adjustment_type;

        // Pre-validate sufficient stock for deductions
        if (in_array($type, ['correction_remove', 'damaged', 'lost'])) {
            if ($qty > $accessory->available_quantity) {
                return back()->with('error', "Cannot adjust {$qty} units — only {$accessory->available_quantity} available.");
            }
        }

        // For serialized items, verify the unit belongs to this accessory and is available
        $unitId = null;
        if ($accessory->is_serialized) {
            $unit = AccessoryUnit::where('id', $request->accessory_unit_id)
                ->where('accessory_id', $accessory->id)
                ->whereIn('status', ['available', 'returned'])
                ->first();

            if (!$unit) {
                return back()->with('error', 'Selected unit is not available for adjustment.');
            }
            $unitId = $unit->id;
        }

        DB::transaction(function () use ($request, $accessory, $qty, $type, $unitId) {
            $movementType = 'adjustment';

            switch ($type) {
                case 'correction_add':
                    $accessory->increment('available_quantity', $qty);
                    $accessory->increment('total_quantity', $qty);
                    $movementType = 'adjustment';
                    break;

                case 'correction_remove':
                    $accessory->decrement('available_quantity', $qty);
                    $accessory->decrement('total_quantity', $qty);
                    $movementType = 'stock_out';
                    break;

                case 'damaged':
                    $accessory->decrement('available_quantity', $qty);
                    $accessory->decrement('total_quantity', $qty);
                    $accessory->increment('damaged_quantity', $qty);
                    $movementType = 'damage';
                    break;

                case 'lost':
                    $accessory->decrement('available_quantity', $qty);
                    $accessory->decrement('total_quantity', $qty);
                    $accessory->increment('lost_quantity', $qty);
                    $movementType = 'lost';
                    break;
            }

            // Update the unit status for serialized accessories
            if ($unitId) {
                $newUnitStatus = match ($type) {
                    'correction_remove' => 'disposed',
                    'damaged'           => 'damaged',
                    'lost'              => 'lost',
                    default             => 'available',
                };
                AccessoryUnit::where('id', $unitId)->update([
                    'status'                    => $newUnitStatus,
                    'assigned_to_employee_id'   => null,
                    'assigned_to_department_id' => null,
                ]);
            }

            AccessoryStockMovement::create([
                'accessory_id'      => $accessory->id,
                'accessory_unit_id' => $unitId,
                'movement_type'     => $movementType,
                'quantity'          => $qty,
                'performed_by'      => auth()->id(),
                'notes'             => $request->notes,
            ]);
        });

        AuditLog::log('adjusted', $accessory, "Stock adjustment ({$type}): {$qty} units of '{$accessory->name}'");
        return redirect()->route('accessories.show', $accessory)->with('success', 'Stock adjusted successfully.');
    }

    // -------------------------------------------------------------------------
    // Manage Units (serialized)
    // -------------------------------------------------------------------------

    public function manageUnits(Accessory $accessory)
    {
        if (!$accessory->is_serialized) {
            return redirect()->route('accessories.show', $accessory)->with('error', 'This accessory does not use serialized tracking.');
        }

        $units     = $accessory->units()->with(['location', 'assignedEmployee', 'assignedDepartment'])->orderBy('id', 'desc')->paginate(20);
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('accessories.manage-units', compact('accessory', 'units', 'locations'));
    }

    public function addUnit(Request $request, Accessory $accessory)
    {
        $request->validate([
            'serial_number'  => 'nullable|string|max:100|unique:accessory_units,serial_number',
            'asset_tag'      => 'nullable|string|max:100|unique:accessory_units,asset_tag',
            'barcode'        => 'nullable|string|max:100',
            'condition'      => 'required|in:new,good,fair,damaged',
            'location_id'    => 'nullable|exists:locations,id',
            'purchase_date'  => 'nullable|date',
            'warranty_expiry'=> 'nullable|date',
            'notes'          => 'nullable|string',
        ]);

        AccessoryUnit::create([
            'accessory_id'   => $accessory->id,
            'serial_number'  => $request->serial_number,
            'asset_tag'      => $request->asset_tag,
            'barcode'        => $request->barcode,
            'condition'      => $request->condition,
            'location_id'    => $request->location_id,
            'purchase_date'  => $request->purchase_date,
            'warranty_expiry'=> $request->warranty_expiry,
            'notes'          => $request->notes,
            'status'         => 'available',
        ]);

        $accessory->increment('total_quantity');
        $accessory->increment('available_quantity');

        AccessoryStockMovement::create([
            'accessory_id'  => $accessory->id,
            'movement_type' => 'stock_in',
            'quantity'      => 1,
            'notes'         => 'Unit added: ' . ($request->serial_number ?? $request->asset_tag ?? 'N/A'),
            'performed_by'  => auth()->id(),
        ]);

        return redirect()->route('accessories.manage-units', $accessory)->with('success', 'Unit added successfully.');
    }

    public function updateUnit(Request $request, Accessory $accessory, AccessoryUnit $unit)
    {
        $request->validate([
            'serial_number'   => 'nullable|string|max:100|unique:accessory_units,serial_number,' . $unit->id,
            'asset_tag'       => 'nullable|string|max:100|unique:accessory_units,asset_tag,' . $unit->id,
            'condition'       => 'required|in:new,good,fair,damaged',
            'status'          => 'required|in:available,assigned,returned,damaged,lost,disposed',
            'location_id'     => 'nullable|exists:locations,id',
            'warranty_expiry' => 'nullable|date',
            'notes'           => 'nullable|string',
        ]);

        $oldStatus = $unit->status;
        $newStatus = $request->status;

        $unit->update($request->only([
            'serial_number', 'asset_tag', 'barcode', 'condition',
            'status', 'location_id', 'warranty_expiry', 'notes',
        ]));

        // Sync accessory counters if status changed
        if ($oldStatus !== $newStatus) {
            $this->syncUnitStatusCounters($accessory, $oldStatus, $newStatus);
        }

        return redirect()->route('accessories.manage-units', $accessory)->with('success', 'Unit updated.');
    }

    public function deleteUnit(Accessory $accessory, AccessoryUnit $unit)
    {
        if ($unit->accessory_id !== $accessory->id) {
            abort(404);
        }

        if ($unit->assigned_to_employee_id || $unit->assigned_to_department_id || $unit->status === 'assigned') {
            return redirect()->route('accessories.manage-units', $accessory)
                ->with('error', 'Assigned units cannot be deleted. Return or unassign the unit first.');
        }

        DB::transaction(function () use ($accessory, $unit) {
            $status = $unit->status;
            $identifier = $unit->serial_number ?: ($unit->asset_tag ?: ('Unit #' . $unit->id));

            if ($status === 'available') {
                $accessory->decrement('available_quantity');
            } elseif ($status === 'damaged') {
                $accessory->decrement('damaged_quantity');
            } elseif ($status === 'lost') {
                $accessory->decrement('lost_quantity');
            } elseif ($status === 'assigned') {
                $accessory->decrement('issued_quantity');
            }

            $accessory->decrement('total_quantity');

            AccessoryStockMovement::create([
                'accessory_id'  => $accessory->id,
                'movement_type' => 'stock_out',
                'quantity'      => 1,
                'notes'         => 'Unit deleted: ' . $identifier,
                'performed_by'  => auth()->id(),
                'accessory_unit_id' => $unit->id,
            ]);

            $unit->delete();
        });

        AuditLog::log('deleted', $accessory, "Accessory unit deleted from '{$accessory->name}'");

        return redirect()->route('accessories.manage-units', $accessory)->with('success', 'Unit deleted successfully.');
    }

    // -------------------------------------------------------------------------
    // History
    // -------------------------------------------------------------------------

    public function history(Accessory $accessory)
    {
        $movements = $accessory->stockMovements()
            ->with('performedBy', 'accessoryUnit', 'fromLocation', 'toLocation')
            ->paginate(25);

 
        return view('accessories.history', compact('accessory', 'movements'));
    }

    public function issueHistory(Accessory $accessory)
    {
        $issues = $accessory->issues()
            ->with(['issuedByUser', 'returnedByUser', 'accessoryUnit'])
            ->paginate(25);

        return view('accessories.issue-history', compact('accessory', 'issues'));
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    private function syncUnitStatusCounters(Accessory $accessory, string $old, string $new): void
    {
        // Remove from old bucket
        if ($old === 'available')                    { $accessory->decrement('available_quantity'); }
        elseif (in_array($old, ['assigned']))        { $accessory->decrement('issued_quantity'); }
        elseif ($old === 'damaged')                  { $accessory->decrement('damaged_quantity'); }
        elseif ($old === 'lost')                     { $accessory->decrement('lost_quantity'); }

        // Add to new bucket
        if ($new === 'available')                    { $accessory->increment('available_quantity'); }
        elseif (in_array($new, ['assigned']))        { $accessory->increment('issued_quantity'); }
        elseif ($new === 'damaged')                  { $accessory->increment('damaged_quantity'); }
        elseif ($new === 'lost')                     { $accessory->increment('lost_quantity'); }
    }

    public function export(Request $request, string $format)
    {
        $query = Accessory::with(['category', 'brand', 'supplier', 'location']);
        if ($request->filled('search'))       $query->where(function ($q) use ($request) { $q->where('name', 'like', '%'.$request->search.'%')->orWhere('sku', 'like', '%'.$request->search.'%'); });
        if ($request->filled('category_id'))   $query->where('category_id', $request->category_id);
        if ($request->filled('status'))        $query->where('status', $request->status);

        $items   = $query->orderBy('name')->get();
        $headers = ['Name', 'SKU', 'Category', 'Brand', 'Tracking', 'Issue Type', 'Total Qty', 'Available', 'Issued', 'Status', 'Unit Price', 'Location', 'Supplier'];
        $rows    = $items->map(fn($a) => [
            $a->name, $a->sku, $a->category?->name, $a->brand?->name,
            ucfirst($a->tracking_type), ucfirst($a->issue_type),
            $a->total_quantity, $a->available_quantity, $a->issued_quantity,
            ucfirst($a->status), $a->unit_price, $a->location?->full_location ?? $a->location?->name, $a->supplier?->name,
        ]);
        return match ($format) {
            'csv'   => $this->downloadCsv($headers, $rows, 'accessories_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'accessories_export_'.now()->format('Ymd')),
            'pdf'   => $this->downloadPdf('exports.accessories_pdf', ['items' => $items, 'generatedAt' => now()], 'accessories_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }

    /**
     * Recalculate accessory stock from movement history and persist if drifted.
     * Movement types: stock_in adds, issue/stock_out/damage/lost subtracts, return adds back.
     */
    private static function syncAccessoryStock(Accessory $accessory): void
    {
        $movements = $accessory->stockMovements->sortBy('created_at');

        $total     = 0;
        $issued    = 0;
        $damaged   = 0;
        $lost      = 0;

        foreach ($movements as $mv) {
            $qty = abs((int) $mv->quantity);

            switch ($mv->movement_type) {
                case 'stock_in':
                case 'opening_stock':
                    $total += $qty;
                    break;

                case 'issue':
                    $issued += $qty;
                    break;

                case 'return':
                    $issued -= $qty;
                    break;

                case 'stock_out':
                case 'dispose':
                    $total -= $qty;
                    break;

                case 'damage':
                    $total   -= $qty;
                    $damaged += $qty;
                    break;

                case 'lost':
                    $total -= $qty;
                    $lost  += $qty;
                    break;

                case 'adjustment':
                    // Signed: positive adds, negative removes
                    $total += (int) $mv->quantity;
                    break;
            }
        }

        $total   = max(0, $total);
        $issued  = max(0, $issued);
        $damaged = max(0, $damaged);
        $lost    = max(0, $lost);

        $available = max(0, $total - $issued);

        $needsSync = (int) $accessory->total_quantity !== $total
            || (int) $accessory->available_quantity !== $available
            || (int) $accessory->issued_quantity !== $issued
            || (int) $accessory->damaged_quantity !== $damaged
            || (int) $accessory->lost_quantity !== $lost;

        if ($needsSync) {
            $accessory->update([
                'total_quantity'     => $total,
                'available_quantity' => $available,
                'issued_quantity'    => $issued,
                'damaged_quantity'   => $damaged,
                'lost_quantity'      => $lost,
            ]);
            $accessory->refresh();
        }
    }

    private function saveCustomFieldValues(Request $request, Accessory $accessory): void
    {
        $customFields = CustomField::where('applies_to', 'accessory')->where('is_active', true)->get();

        foreach ($customFields as $field) {
            $value = $request->input('custom_field.' . $field->id);
            if ($field->field_type === 'checkbox') {
                $value = $request->boolean('custom_field.' . $field->id) ? '1' : '0';
            }
            CustomFieldValue::updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'model_type'      => self::MORPH_TYPE,
                    'model_id'        => $accessory->id,
                ],
                ['value' => $value]
            );
        }
    }
}
