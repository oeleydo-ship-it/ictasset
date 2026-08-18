<?php

namespace App\Http\Controllers;

use App\Models\Component;
use App\Models\ComponentUnit;
use App\Models\ComponentInstallation;
use App\Models\ComponentStockMovement;
use App\Models\Category;
use App\Models\Brand;
use App\Models\AssetModel;
use App\Models\Supplier;
use App\Models\Location;
use App\Models\Department;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Traits\ExportHelper;

class ComponentController extends Controller implements HasMiddleware
{
    use ExportHelper;

    private const CUSTOM_FIELD_APPLIES_TO = 'component';

    private const MORPH = 'App\\Models\\Component';

    public static function middleware(): array
    {
        return [
            new Middleware('permission:components.view',    only: ['index', 'show', 'history']),
            new Middleware('permission:components.create',  only: ['create', 'store', 'addUnit']),
            new Middleware('permission:components.edit',    only: ['edit', 'update', 'stockIn', 'stockAdjust']),
            new Middleware('permission:components.delete',  only: ['destroy']),
            new Middleware('permission:components.install', only: ['install', 'remove', 'replace']),
        ];
    }

    // ─── Index ─────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = Component::with(['category', 'brand', 'supplier', 'location']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('sku', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%")
                  ->orWhere('part_number', 'like', "%{$s}%")
                  ->orWhere('serial_number', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('tracking_type')) {
            $query->where('tracking_type', $request->tracking_type);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('stock_status')) {
            match ($request->stock_status) {
                'in'  => $query->whereColumn('available_quantity', '>', 'min_stock_level'),
                'low' => $query->where('available_quantity', '>', 0)
                               ->whereColumn('available_quantity', '<=', 'min_stock_level'),
                'out' => $query->where('available_quantity', '<=', 0),
                default => null,
            };
        }

        $components = $query->orderBy('name')->paginate(20)->withQueryString();

        $categories = Category::orderBy('name')->get();

        $summary = [
            'total'     => Component::count(),
            'available' => Component::where('available_quantity', '>', 0)->count(),
            'low_stock' => Component::where('available_quantity', '>', 0)
                                    ->whereColumn('available_quantity', '<=', 'min_stock_level')->count(),
            'out'       => Component::where('available_quantity', '<=', 0)->count(),
            'installed' => Component::where('installed_quantity', '>', 0)->count(),
            'value'     => Component::selectRaw('SUM(total_quantity * unit_price) as v')->value('v') ?? 0,
        ];

        // CSV export
        if ($request->get('export') === 'csv') {
            return $this->exportCsv($query);
        }

        return view('components.index', compact('components', 'categories', 'summary'));
    }

    // ─── Create / Store ────────────────────────────────────────────

    public function create()
    {
        $categories  = Category::orderBy('name')->get();
        $brands      = Brand::where('is_active', true)->orderBy('name')->get();
        $assetModels = AssetModel::orderBy('name')->get();
        $suppliers   = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations   = Location::where('status', 'active')->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', self::CUSTOM_FIELD_APPLIES_TO)->where('is_active', true)->orderBy('sort_order')->get();

        return view('components.create', compact(
            'categories', 'brands', 'assetModels', 'suppliers', 'locations', 'customFields'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'sku'              => 'nullable|string|max:100|unique:components,sku',
            'barcode'          => 'nullable|string|max:100',
            'serial_number'    => 'nullable|string|max:100',
            'part_number'      => 'nullable|string|max:100',
            'category_id'      => 'nullable|exists:categories,id',
            'brand_id'         => 'nullable|exists:brands,id',
            'model_id'         => 'nullable|exists:asset_models,id',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'location_id'      => 'nullable|exists:locations,id',
            'compatible_with'  => 'nullable|string|max:500',
            'specification'    => 'nullable|string',
            'description'      => 'nullable|string',
            'tracking_type'    => 'required|in:quantity_only,serialized',
            'issue_type'       => 'required|in:returnable,non_returnable',
            'unit_price'       => 'nullable|numeric|min:0',
            'total_quantity'   => 'nullable|integer|min:0',
            'min_stock_level'  => 'nullable|integer|min:0',
            'reorder_point'    => 'nullable|integer|min:0',
            'max_stock_level'  => 'nullable|integer|min:0',
            'purchase_date'    => 'nullable|date',
            'warranty_expiry'  => 'nullable|date',
            'status'           => 'nullable|in:active,inactive,discontinued',
            'notes'            => 'nullable|string',
            'image'            => 'nullable|image|max:5120',
            'attachment'       => 'nullable|file|max:10240',
        ]);

        $initialQty = (int) ($validated['total_quantity'] ?? 0);
        $validated['total_quantity']     = $initialQty;
        $validated['available_quantity'] = $initialQty;
        $validated['installed_quantity'] = 0;
        $validated['damaged_quantity']   = 0;
        $validated['lost_quantity']      = 0;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('components/images', 'public');
        }
        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('components/attachments', 'public');
        }

        $component = Component::create($validated);

        // Auto-create units for serialized
        if ($component->is_serialized && $initialQty > 0) {
            for ($i = 1; $i <= $initialQty; $i++) {
                ComponentUnit::create([
                    'component_id' => $component->id,
                    'status'       => 'available',
                ]);
            }
        }

        // Initial stock movement
        if ($initialQty > 0) {
            ComponentStockMovement::create([
                'component_id' => $component->id,
                'type'         => 'stock_in',
                'quantity'     => $initialQty,
                'stock_before' => 0,
                'stock_after'  => $initialQty,
                'performed_by' => auth()->id(),
                'reason'       => 'Initial stock on creation',
            ]);
        }

        // Custom fields
        $this->saveCustomFields($component, $request);

        AuditLog::log('created', $component, "Component '{$component->name}' was created");

        return redirect()->route('components.show', $component)->with('success', 'Component created successfully.');
    }

    // ─── Show ──────────────────────────────────────────────────────

    public function show(Component $component)
    {
        $component->load([
            'category', 'brand', 'assetModel', 'supplier', 'location',
            'units.installedInAsset', 'installations.asset', 'installations.performedByUser',
            'installations.component', 'installations.componentUnit',
            'stockMovements.performedBy', 'stockMovements.asset',
        ]);

        $assets = Asset::orderBy('name')->get(['id', 'name', 'asset_code']);
        $allComponents = Component::where('id', '!=', $component->id)
            ->where('status', 'active')
            ->where('available_quantity', '>', 0)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'tracking_type']);

        $customFields = CustomField::where('applies_to', self::CUSTOM_FIELD_APPLIES_TO)->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH)
            ->where('model_id', $component->id)
            ->pluck('value', 'custom_field_id');

        $locations   = Location::with('parent')->where('status', 'active')->orderBy('name')->get();
        $departments = \App\Models\Department::where('status', 'active')->orderBy('name')->get();

        return view('components.show', compact(
            'component', 'assets', 'allComponents', 'customFields', 'customFieldValues',
            'locations', 'departments'
        ));
    }

    // ─── Edit / Update ─────────────────────────────────────────────

    public function edit(Component $component)
    {
        $categories  = Category::orderBy('name')->get();
        $brands      = Brand::where('is_active', true)->orderBy('name')->get();
        $assetModels = AssetModel::orderBy('name')->get();
        $suppliers   = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations   = Location::where('status', 'active')->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', self::CUSTOM_FIELD_APPLIES_TO)->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', self::MORPH)
            ->where('model_id', $component->id)
            ->pluck('value', 'custom_field_id');

        return view('components.create', compact(
            'component', 'categories', 'brands', 'assetModels', 'suppliers', 'locations',
            'customFields', 'customFieldValues'
        ));
    }

    public function update(Request $request, Component $component)
    {
        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'sku'              => 'nullable|string|max:100|unique:components,sku,' . $component->id,
            'barcode'          => 'nullable|string|max:100',
            'serial_number'    => 'nullable|string|max:100',
            'part_number'      => 'nullable|string|max:100',
            'category_id'      => 'nullable|exists:categories,id',
            'brand_id'         => 'nullable|exists:brands,id',
            'model_id'         => 'nullable|exists:asset_models,id',
            'supplier_id'      => 'nullable|exists:suppliers,id',
            'location_id'      => 'nullable|exists:locations,id',
            'compatible_with'  => 'nullable|string|max:500',
            'specification'    => 'nullable|string',
            'description'      => 'nullable|string',
            'tracking_type'    => 'required|in:quantity_only,serialized',
            'issue_type'       => 'required|in:returnable,non_returnable',
            'unit_price'       => 'nullable|numeric|min:0',
            'min_stock_level'  => 'nullable|integer|min:0',
            'reorder_point'    => 'nullable|integer|min:0',
            'max_stock_level'  => 'nullable|integer|min:0',
            'purchase_date'    => 'nullable|date',
            'warranty_expiry'  => 'nullable|date',
            'status'           => 'nullable|in:active,inactive,discontinued',
            'notes'            => 'nullable|string',
            'image'            => 'nullable|image|max:5120',
            'attachment'       => 'nullable|file|max:10240',
        ]);

        // Don't allow editing quantities directly
        unset($validated['total_quantity'], $validated['available_quantity'],
              $validated['installed_quantity'], $validated['damaged_quantity'], $validated['lost_quantity']);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('components/images', 'public');
        }
        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('components/attachments', 'public');
        }

        $component->update($validated);
        $this->saveCustomFields($component, $request);

        AuditLog::log('updated', $component, "Component '{$component->name}' was updated");

        return redirect()->route('components.show', $component)->with('success', 'Component updated successfully.');
    }

    // ─── Destroy ───────────────────────────────────────────────────

    public function destroy(Component $component)
    {
        if ($component->installed_quantity > 0) {
            return back()->with('error', 'Cannot delete component with active installations.');
        }

        AuditLog::log('deleted', $component, "Component '{$component->name}' was deleted");
        CustomFieldValue::where('model_type', self::MORPH)->where('model_id', $component->id)->delete();
        $component->delete();

        return redirect()->route('components.index')->with('success', 'Component deleted.');
    }

    // ─── Stock In ──────────────────────────────────────────────────

    public function stockIn(Request $request, Component $component)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'reason'   => 'nullable|string|max:500',
        ]);

        $qty    = (int) $request->quantity;
        $before = (int) $component->available_quantity;

        DB::transaction(function () use ($component, $qty, $before, $request) {
            $component->increment('total_quantity', $qty);
            $component->increment('available_quantity', $qty);

            if ($component->is_serialized) {
                for ($i = 0; $i < $qty; $i++) {
                    ComponentUnit::create([
                        'component_id' => $component->id,
                        'status'       => 'available',
                    ]);
                }
            }

            ComponentStockMovement::create([
                'component_id' => $component->id,
                'type'         => 'stock_in',
                'quantity'     => $qty,
                'stock_before' => $before,
                'stock_after'  => $before + $qty,
                'performed_by' => auth()->id(),
                'reason'       => $request->reason ?? 'Stock added',
            ]);

            AuditLog::log('stock_in', $component, "Added {$qty} units to '{$component->name}'");
        });

        return back()->with('success', "Added {$qty} units to stock.");
    }

    // ─── Stock Adjust ──────────────────────────────────────────────

    public function stockAdjust(Request $request, Component $component)
    {
        $request->validate([
            'adjustment_type' => 'required|in:correction_add,correction_remove,damaged,lost',
            'quantity'        => 'required|integer|min:1',
            'reason'          => 'nullable|string|max:500',
        ]);

        $qty    = (int) $request->quantity;
        $type   = $request->adjustment_type;
        $before = (int) $component->available_quantity;

        DB::transaction(function () use ($component, $qty, $type, $before, $request) {
            switch ($type) {
                case 'correction_add':
                    $component->increment('total_quantity', $qty);
                    $component->increment('available_quantity', $qty);
                    $movementType = 'adjustment';
                    break;
                case 'correction_remove':
                    $component->decrement('total_quantity', min($qty, $component->total_quantity));
                    $component->decrement('available_quantity', min($qty, $component->available_quantity));
                    $movementType = 'adjustment';
                    $qty = -$qty;
                    break;
                case 'damaged':
                    $component->decrement('available_quantity', min($qty, $component->available_quantity));
                    $component->increment('damaged_quantity', $qty);
                    $movementType = 'damaged';
                    $qty = -$qty;
                    break;
                case 'lost':
                    $component->decrement('available_quantity', min($qty, $component->available_quantity));
                    $component->increment('lost_quantity', $qty);
                    $movementType = 'lost';
                    $qty = -$qty;
                    break;
            }

            ComponentStockMovement::create([
                'component_id' => $component->id,
                'type'         => $movementType,
                'quantity'     => $qty,
                'stock_before' => $before,
                'stock_after'  => (int) $component->fresh()->available_quantity,
                'performed_by' => auth()->id(),
                'reason'       => $request->reason ?? ucfirst(str_replace('_', ' ', $request->adjustment_type)),
            ]);

            AuditLog::log('stock_adjust', $component, "Stock adjusted ({$request->adjustment_type}) for '{$component->name}'");
        });

        return back()->with('success', 'Stock adjusted successfully.');
    }

    // ─── Install Component to Asset ────────────────────────────────

    public function install(Request $request, Component $component)
    {
        $rules = [
            'asset_id' => 'required|exists:assets,id',
            'notes'    => 'nullable|string|max:500',
        ];

        if ($component->is_serialized) {
            $rules['component_unit_id'] = 'required|exists:component_units,id';
        } else {
            $rules['quantity'] = 'required|integer|min:1|max:' . $component->available_quantity;
        }

        $request->validate($rules);

        $qty = $component->is_serialized ? 1 : (int) $request->quantity;
        $before = (int) $component->available_quantity;

        DB::transaction(function () use ($component, $request, $qty, $before) {
            $component->decrement('available_quantity', $qty);
            $component->increment('installed_quantity', $qty);

            $unitId = null;
            if ($component->is_serialized) {
                $unit = ComponentUnit::findOrFail($request->component_unit_id);
                $unit->update([
                    'status'               => 'installed',
                    'installed_in_asset_id' => $request->asset_id,
                ]);
                $unitId = $unit->id;
            }

            ComponentInstallation::create([
                'component_id'      => $component->id,
                'component_unit_id' => $unitId,
                'asset_id'          => $request->asset_id,
                'action'            => 'install',
                'quantity'          => $qty,
                'performed_by'      => auth()->id(),
                'performed_at'      => now(),
                'notes'             => $request->notes,
            ]);

            ComponentStockMovement::create([
                'component_id'      => $component->id,
                'component_unit_id' => $unitId,
                'type'              => 'install',
                'quantity'          => -$qty,
                'stock_before'      => $before,
                'stock_after'       => $before - $qty,
                'asset_id'          => $request->asset_id,
                'performed_by'      => auth()->id(),
                'reason'            => 'Installed in asset',
            ]);

            $asset = Asset::find($request->asset_id);
            AuditLog::log('component_installed', $asset, "Installed {$qty}x '{$component->name}' in asset '{$asset->name}'");
        });

        return back()->with('success', 'Component installed successfully.');
    }

    // ─── Remove Component from Asset ───────────────────────────────

    public function remove(Request $request, Component $component)
    {
        $rules = [
            'asset_id'             => 'required|exists:assets,id',
            'return_stock'         => 'nullable|boolean',
            'condition'            => 'nullable|in:good,damaged,lost',
            'notes'                => 'nullable|string|max:500',
            'return_location_id'   => 'nullable|exists:locations,id',
            'return_department_id' => 'nullable|exists:departments,id',
        ];

        if ($component->is_serialized) {
            $rules['component_unit_id'] = 'required|exists:component_units,id';
        } else {
            $rules['quantity'] = 'required|integer|min:1';
        }

        $request->validate($rules);

        $qty       = $component->is_serialized ? 1 : (int) $request->quantity;
        $before    = (int) $component->available_quantity;
        $condition = $request->condition ?? 'good';
        $returnDepartment = $request->filled('return_department_id')
            ? Department::find($request->return_department_id)
            : null;
        $resolvedLocationId = $returnDepartment?->location_id ?: $request->return_location_id;

        DB::transaction(function () use ($component, $request, $qty, $before, $condition, $resolvedLocationId) {
            $component->decrement('installed_quantity', min($qty, $component->installed_quantity));

            if ($condition === 'good') {
                $component->increment('available_quantity', $qty);
                $movementType = 'remove';
            } elseif ($condition === 'damaged') {
                $component->increment('damaged_quantity', $qty);
                $movementType = 'damaged';
            } else {
                $component->increment('lost_quantity', $qty);
                $movementType = 'lost';
            }

            $unitId = null;
            if ($component->is_serialized && $request->component_unit_id) {
                $unit = ComponentUnit::findOrFail($request->component_unit_id);
                $newStatus = match ($condition) {
                    'damaged' => 'damaged',
                    'lost'    => 'lost',
                    default   => 'available',
                };
                $unit->update([
                    'status'               => $newStatus,
                    'installed_in_asset_id' => null,
                    'condition'             => $condition,
                ]);
                $unitId = $unit->id;
            }

            ComponentInstallation::create([
                'component_id'      => $component->id,
                'component_unit_id' => $unitId,
                'asset_id'          => $request->asset_id,
                'action'            => 'remove',
                'quantity'          => $qty,
                'condition_after'   => $condition,
                'performed_by'      => auth()->id(),
                'performed_at'      => now(),
                'notes'             => $request->notes,
            ]);

            ComponentStockMovement::create([
                'component_id'      => $component->id,
                'component_unit_id' => $unitId,
                'type'              => $movementType,
                'quantity'          => $qty,
                'stock_before'      => $before,
                'stock_after'       => (int) $component->fresh()->available_quantity,
                'asset_id'          => $request->asset_id,
                'performed_by'      => auth()->id(),
                'reason'            => "Removed from asset ({$condition})",
            ]);

            // Update component location/department if specified
            if ($resolvedLocationId) {
                $component->update(['location_id' => $resolvedLocationId]);
            }

            $asset = Asset::find($request->asset_id);
            AuditLog::log('component_removed', $asset, "Removed {$qty}x '{$component->name}' from asset '{$asset->name}'");
        });

        return back()->with('success', 'Component removed successfully.');
    }

    // ─── Replace Component ─────────────────────────────────────────

    public function replace(Request $request, Component $component)
    {
        $request->validate([
            'asset_id'                => 'required|exists:assets,id',
            'new_component_id'        => 'required|exists:components,id',
            'new_component_unit_id'   => 'nullable|exists:component_units,id',
            'old_component_unit_id'   => 'nullable|exists:component_units,id',
            'quantity'                => 'nullable|integer|min:1',
            'old_condition'           => 'nullable|in:good,damaged,lost',
            'notes'                   => 'nullable|string|max:500',
        ]);

        $newComponent = Component::findOrFail($request->new_component_id);
        $qty          = $component->is_serialized ? 1 : (int) ($request->quantity ?? 1);
        $oldCondition = $request->old_condition ?? 'damaged';

        if ($newComponent->available_quantity < $qty) {
            return back()->with('error', 'Replacement component does not have enough stock.');
        }

        DB::transaction(function () use ($component, $newComponent, $request, $qty, $oldCondition) {
            // Remove old
            $component->decrement('installed_quantity', min($qty, $component->installed_quantity));
            if ($oldCondition === 'good') {
                $component->increment('available_quantity', $qty);
            } elseif ($oldCondition === 'damaged') {
                $component->increment('damaged_quantity', $qty);
            } else {
                $component->increment('lost_quantity', $qty);
            }

            $oldUnitId = null;
            if ($component->is_serialized && $request->old_component_unit_id) {
                $oldUnit = ComponentUnit::findOrFail($request->old_component_unit_id);
                $oldUnit->update([
                    'status'               => $oldCondition === 'good' ? 'available' : $oldCondition,
                    'installed_in_asset_id' => null,
                    'condition'             => $oldCondition,
                ]);
                $oldUnitId = $oldUnit->id;
            }

            // Install new
            $newComponent->decrement('available_quantity', $qty);
            $newComponent->increment('installed_quantity', $qty);

            $newUnitId = null;
            if ($newComponent->is_serialized && $request->new_component_unit_id) {
                $newUnit = ComponentUnit::findOrFail($request->new_component_unit_id);
                $newUnit->update([
                    'status'               => 'installed',
                    'installed_in_asset_id' => $request->asset_id,
                ]);
                $newUnitId = $newUnit->id;
            }

            ComponentInstallation::create([
                'component_id'             => $component->id,
                'component_unit_id'        => $oldUnitId,
                'asset_id'                 => $request->asset_id,
                'action'                   => 'replace',
                'quantity'                 => $qty,
                'replaced_by_component_id' => $newComponent->id,
                'replaced_by_unit_id'      => $newUnitId,
                'condition_after'          => $oldCondition,
                'performed_by'             => auth()->id(),
                'performed_at'             => now(),
                'notes'                    => $request->notes,
            ]);

            $asset = Asset::find($request->asset_id);
            AuditLog::log('component_replaced', $asset,
                "Replaced '{$component->name}' with '{$newComponent->name}' in asset '{$asset->name}'"
            );
        });

        return back()->with('success', 'Component replaced successfully.');
    }

    // ─── Add Unit (serialized) ─────────────────────────────────────

    public function addUnit(Request $request, Component $component)
    {
        $request->validate([
            'serial_number' => 'nullable|string|max:100',
            'asset_tag'     => 'nullable|string|max:100',
            'condition'     => 'nullable|string|max:100',
            'notes'         => 'nullable|string|max:500',
        ]);

        ComponentUnit::create([
            'component_id'  => $component->id,
            'serial_number' => $request->serial_number,
            'asset_tag'     => $request->asset_tag,
            'status'        => 'available',
            'condition'     => $request->condition,
            'notes'         => $request->notes,
        ]);

        $component->increment('total_quantity');
        $component->increment('available_quantity');

        ComponentStockMovement::create([
            'component_id' => $component->id,
            'type'         => 'stock_in',
            'quantity'     => 1,
            'stock_before' => $component->available_quantity - 1,
            'stock_after'  => $component->available_quantity,
            'performed_by' => auth()->id(),
            'reason'       => 'Unit added',
        ]);

        return back()->with('success', 'Unit added.');
    }

    // ─── History ───────────────────────────────────────────────────

    public function history(Component $component)
    {
        $movements = $component->stockMovements()
            ->with('performedBy', 'asset', 'componentUnit')
            ->paginate(50);

        return view('components.history', compact('component', 'movements'));
    }

    // ─── Export ────────────────────────────────────────────────────

    public function export(Request $request, string $format)
    {
        $query = Component::with(['category', 'brand', 'supplier', 'location']);
        if ($request->filled('search'))      $query->where(function ($q) use ($request) { $q->where('name', 'like', '%'.$request->search.'%')->orWhere('sku', 'like', '%'.$request->search.'%'); });
        if ($request->filled('category_id')) $query->where('category_id', $request->category_id);
        if ($request->filled('status'))      $query->where('status', $request->status);

        $items   = $query->orderBy('name')->get();
        $headers = ['Name', 'SKU', 'Part Number', 'Category', 'Brand', 'Tracking', 'Total', 'Available', 'Installed', 'Status', 'Unit Price', 'Location', 'Supplier'];
        $rows    = $items->map(fn($c) => [
            $c->name, $c->sku, $c->part_number,
            $c->category?->name, $c->brand?->name,
            ucfirst($c->tracking_type), $c->total_quantity, $c->available_quantity,
            $c->installed_quantity, ucfirst($c->status), $c->unit_price,
            $c->location?->full_location ?? $c->location?->name, $c->supplier?->name,
        ]);
        return match ($format) {
            'csv'   => $this->downloadCsv($headers, $rows, 'components_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'components_export_'.now()->format('Ymd')),
            'pdf'   => $this->downloadPdf('exports.components_pdf', ['items' => $items, 'generatedAt' => now()], 'components_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }

    // ─── Custom Fields Helper ──────────────────────────────────────

    private function saveCustomFields(Component $component, Request $request): void
    {
        $customFields = CustomField::where('applies_to', self::CUSTOM_FIELD_APPLIES_TO)->where('is_active', true)->get();

        foreach ($customFields as $field) {
            $value = $request->input('custom_field.' . $field->id);

            if (is_array($value)) {
                $value = json_encode($value);
            }

            if ($field->field_type === 'checkbox' && $value === null) {
                $value = '0';
            }

            CustomFieldValue::updateOrCreate(
                ['custom_field_id' => $field->id, 'model_type' => self::MORPH, 'model_id' => $component->id],
                ['value' => $value]
            );
        }
    }
}
