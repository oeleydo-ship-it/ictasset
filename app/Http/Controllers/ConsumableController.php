<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Consumable;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Supplier;
use App\Services\NotificationService;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use App\Traits\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ConsumableController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:consumables.view', only: ['index', 'show', 'history']),
            new Middleware('permission:consumables.create', only: ['create', 'store']),
            new Middleware('permission:consumables.edit', only: ['edit', 'update']),
            new Middleware('permission:consumables.delete', only: ['destroy']),
            new Middleware('permission:consumables.stock', only: ['stockIn', 'stockOut', 'stockAdjust']),
        ];
    }

    public function index(Request $request)
    {
        $query = Consumable::with(['category', 'brand', 'supplier', 'location']);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('sku', 'like', '%'.$request->search.'%')
                    ->orWhere('barcode', 'like', '%'.$request->search.'%');
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('stock_status')) {
            if ($request->stock_status === 'low') {
                $query->where('available_quantity', '>', 0)
                    ->whereColumn('available_quantity', '<=', 'min_stock_level');
            } elseif ($request->stock_status === 'out') {
                $query->where('available_quantity', '<=', 0);
            } elseif ($request->stock_status === 'in') {
                $query->whereColumn('available_quantity', '>', 'min_stock_level');
            }
        }

        $consumables = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = Category::orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('consumables.index', compact('consumables', 'categories', 'suppliers'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::with('parent')->where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'consumable')->where('is_active', true)->orderBy('sort_order')->get();

        return view('consumables.create', compact('categories', 'brands', 'suppliers', 'locations', 'customFields'));
    }

    public function store(Request $request)
    {
        $quota = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();
        if ($workspace && ! $quota->canCreate($workspace, 'consumables')) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'consumables'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:100', WorkspaceRules::unique(Consumable::class, 'sku')],
            'barcode' => 'nullable|string|max:100',
            'compatible_device' => 'nullable|string|max:255',
            'category_id' => ['required', WorkspaceRules::exists(Category::class)],
            'brand_id' => ['nullable', WorkspaceRules::exists(Brand::class)],
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'location_id' => ['required', WorkspaceRules::exists(Location::class)],
            'storage_bin' => 'nullable|string|max:100',
            'unit_price' => 'nullable|numeric|min:0',
            'last_purchase_cost' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'invoice_number' => 'nullable|string|max:100',
            'opening_stock' => 'nullable|integer|min:0',
            'unit_of_measure' => 'required|string|max:50',
            'min_stock_level' => 'required|integer|min:0',
            'reorder_point' => 'nullable|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive,discontinued',
            'track_quantity' => 'nullable|boolean',
            'low_stock_alert' => 'nullable|boolean',
            'expiry_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:5120',
        ]);

        $validated['track_quantity'] = $request->boolean('track_quantity');
        $validated['low_stock_alert'] = $request->boolean('low_stock_alert');

        $openingStock = (int) ($validated['opening_stock'] ?? 0);
        $validated['opening_stock'] = $openingStock;
        $validated['total_quantity'] = $openingStock;
        $validated['available_quantity'] = $openingStock;

        $uploadBytes = ($request->hasFile('image') ? (int) $request->file('image')->getSize() : 0)
            + ($request->hasFile('attachment') ? (int) $request->file('attachment')->getSize() : 0);
        if ($workspace && $uploadBytes > 0 && ! $quota->canUploadBytes($workspace, $uploadBytes)) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'storage_mb'));
        }

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('consumables/images', 'public');
        }
        if ($request->hasFile('attachment')) {
            $validated['attachment'] = $request->file('attachment')->store('consumables/attachments', 'public');
        }

        try {
            $createConsumable = fn () => Consumable::create($validated);
            $consumable = $workspace
                ? $quota->withLock($workspace, 'consumables', 1, $createConsumable)
                : $createConsumable();
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($openingStock > 0) {
            $consumable->transactions()->create([
                'type' => 'in',
                'quantity' => $openingStock,
                'notes' => 'Opening stock',
                'created_by' => auth()->id(),
            ]);
        }

        $this->saveCustomFieldValues($request, $consumable);

        return redirect()->route('consumables.show', $consumable)->with('success', 'Consumable created successfully.');
    }

    public function show(Consumable $consumable)
    {
        $consumable->load(['category', 'brand', 'supplier', 'location', 'transactions.employee', 'transactions.department', 'transactions.createdByUser']);

        // Recalculate stock from transaction history and persist if drifted
        self::syncConsumableStock($consumable);

        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $locations = Location::with('parent')->where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'consumable')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', 'App\\Models\\Consumable')
            ->where('model_id', $consumable->id)
            ->pluck('value', 'custom_field_id');

        return view('consumables.show', compact('consumable', 'employees', 'departments', 'locations', 'customFields', 'customFieldValues'));
    }

    public function history(Consumable $consumable)
    {
        $transactions = $consumable->transactions()
            ->with(['employee', 'department', 'createdByUser'])
            ->paginate(25);

        return view('consumables.history', compact('consumable', 'transactions'));
    }

    public function edit(Consumable $consumable)
    {
        $categories = Category::orderBy('name')->get();
        $brands = Brand::where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'consumable')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', 'App\\Models\\Consumable')
            ->where('model_id', $consumable->id)
            ->pluck('value', 'custom_field_id');

        return view('consumables.create', compact('consumable', 'categories', 'brands', 'suppliers', 'locations', 'customFields', 'customFieldValues'));
    }

    public function update(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => ['nullable', 'string', 'max:100', WorkspaceRules::unique(Consumable::class, 'sku', $consumable->id)],
            'barcode' => 'nullable|string|max:100',
            'compatible_device' => 'nullable|string|max:255',
            'category_id' => ['required', WorkspaceRules::exists(Category::class)],
            'brand_id' => ['nullable', WorkspaceRules::exists(Brand::class)],
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'location_id' => ['required', WorkspaceRules::exists(Location::class)],
            'storage_bin' => 'nullable|string|max:100',
            'unit_price' => 'nullable|numeric|min:0',
            'last_purchase_cost' => 'nullable|numeric|min:0',
            'purchase_date' => 'nullable|date',
            'invoice_number' => 'nullable|string|max:100',
            'unit_of_measure' => 'required|string|max:50',
            'min_stock_level' => 'required|integer|min:0',
            'reorder_point' => 'nullable|integer|min:0',
            'max_stock_level' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive,discontinued',
            'track_quantity' => 'nullable|boolean',
            'low_stock_alert' => 'nullable|boolean',
            'expiry_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'image' => 'nullable|image|max:2048',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,xls,xlsx|max:5120',
        ]);

        $validated['track_quantity'] = $request->boolean('track_quantity');
        $validated['low_stock_alert'] = $request->boolean('low_stock_alert');

        if ($request->hasFile('image')) {
            if ($consumable->image) {
                Storage::disk('public')->delete($consumable->image);
            }
            $validated['image'] = $request->file('image')->store('consumables/images', 'public');
        }
        if ($request->hasFile('attachment')) {
            if ($consumable->attachment) {
                Storage::disk('public')->delete($consumable->attachment);
            }
            $validated['attachment'] = $request->file('attachment')->store('consumables/attachments', 'public');
        }

        $consumable->update($validated);
        $this->saveCustomFieldValues($request, $consumable);

        return redirect()->route('consumables.show', $consumable)->with('success', 'Consumable updated successfully.');
    }

    public function destroy(Consumable $consumable)
    {
        if ($consumable->available_quantity > 0) {
            return back()->with('error', 'Cannot delete consumable with remaining stock. Adjust stock to zero first.');
        }
        if ($consumable->image) {
            Storage::disk('public')->delete($consumable->image);
        }
        if ($consumable->attachment) {
            Storage::disk('public')->delete($consumable->attachment);
        }
        CustomFieldValue::where('model_type', 'App\\Models\\Consumable')->where('model_id', $consumable->id)->delete();
        $consumable->delete();

        return redirect()->route('consumables.index')->with('success', 'Consumable deleted successfully.');
    }

    public function stockIn(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($consumable, $validated) {
            $consumable = Consumable::query()->lockForUpdate()->findOrFail($consumable->id);
            $consumable->increment('total_quantity', $validated['quantity']);
            $consumable->increment('available_quantity', $validated['quantity']);

            if (! empty($validated['unit_price'])) {
                $consumable->update(['unit_price' => $validated['unit_price']]);
            }

            $consumable->transactions()->create([
                'type' => 'in',
                'quantity' => $validated['quantity'],
                'notes' => $validated['notes'] ?? 'Stock added',
                'created_by' => auth()->id(),
            ]);
        });

        return back()->with('success', 'Stock added successfully.');
    }

    public function stockOut(Request $request, Consumable $consumable)
    {
        if ($consumable->status !== 'active') {
            return back()->with('error', 'Only active consumables can be issued.');
        }

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1|max:'.$consumable->available_quantity,
            'department_id' => ['nullable', 'required_without:employee_id', WorkspaceRules::exists(Department::class)],
            'employee_id' => ['nullable', 'required_without:department_id', WorkspaceRules::exists(Employee::class)],
            'location_id' => ['nullable', WorkspaceRules::exists(Location::class)],
            'notes' => 'nullable|string',
        ]);

        $issueDepartment = ! empty($validated['department_id'])
            ? Department::find($validated['department_id'])
            : null;
        $validated['location_id'] = $issueDepartment?->location_id ?: ($validated['location_id'] ?? null);

        DB::transaction(function () use ($consumable, $validated) {
            $consumable = Consumable::query()->lockForUpdate()->findOrFail($consumable->id);
            if ($consumable->status !== 'active') {
                throw ValidationException::withMessages(['status' => 'Only active consumables can be issued.']);
            }
            if ((int) $validated['quantity'] > $consumable->available_quantity) {
                throw ValidationException::withMessages(['quantity' => 'Quantity exceeds available stock.']);
            }
            $consumable->decrement('available_quantity', $validated['quantity']);
            // total_quantity represents total stock received — do NOT decrement on stock-out

            $consumable->transactions()->create([
                'type' => 'out',
                'quantity' => $validated['quantity'],
                'department_id' => $validated['department_id'] ?? null,
                'employee_id' => $validated['employee_id'] ?? null,
                'location_id' => $validated['location_id'] ?? null,
                'notes' => $validated['notes'] ?? 'Stock issued',
                'created_by' => auth()->id(),
            ]);
        });

        $consumable->refresh();
        $this->notifyIfLowStock($consumable);

        return back()->with('success', 'Stock issued successfully.');
    }

    public function stockAdjust(Request $request, Consumable $consumable)
    {
        $minQuantity = $request->input('adjustment_type') === 'set' ? 0 : 1;
        $validated = $request->validate([
            'adjustment_type' => 'required|in:add,remove,set',
            'quantity' => 'required|integer|min:'.$minQuantity,
            'notes' => 'required|string|max:255',
        ]);

        $currentAvailable = (int) $consumable->available_quantity;

        if ($validated['adjustment_type'] === 'remove' && $validated['quantity'] > $currentAvailable) {
            return back()->withErrors([
                'quantity' => 'Adjustment quantity cannot be greater than available stock.',
            ])->withInput();
        }

        if ($validated['adjustment_type'] === 'set' && $validated['quantity'] < 0) {
            return back()->withErrors([
                'quantity' => 'Adjusted stock cannot be negative.',
            ])->withInput();
        }

        DB::transaction(function () use ($consumable, $validated) {
            $consumable = Consumable::query()->lockForUpdate()->findOrFail($consumable->id);
            $currentAvailable = (int) $consumable->available_quantity;
            $currentTotal = (int) $consumable->total_quantity;
            if ($validated['adjustment_type'] === 'remove' && $validated['quantity'] > $currentAvailable) {
                throw ValidationException::withMessages(['quantity' => 'Quantity exceeds available stock.']);
            }
            $newAvailable = $currentAvailable;
            $newTotal = $currentTotal;
            $transactionSignedQuantity = $validated['quantity'];

            if ($validated['adjustment_type'] === 'add') {
                $newAvailable = $currentAvailable + $validated['quantity'];
                $newTotal = $currentTotal + $validated['quantity'];
                $transactionSignedQuantity = $validated['quantity'];
            } elseif ($validated['adjustment_type'] === 'remove') {
                $newAvailable = $currentAvailable - $validated['quantity'];
                $newTotal = $currentTotal; // total_quantity = total received, not affected by removal
                $transactionSignedQuantity = 0 - (int) $validated['quantity'];
            } else {
                // 'set' — set available to specific value
                $difference = $validated['quantity'] - $currentAvailable;
                $transactionSignedQuantity = $difference;
                $newAvailable = $validated['quantity'];
                // Only increase total if we're adding more than current available
                $newTotal = $difference > 0 ? $currentTotal + $difference : $currentTotal;
            }

            $consumable->update([
                'available_quantity' => $newAvailable,
                'total_quantity' => $newTotal,
            ]);

            $consumable->transactions()->create([
                'type' => 'adjustment',
                'quantity' => $transactionSignedQuantity,
                'notes' => $validated['notes'],
                'created_by' => auth()->id(),
            ]);
        });

        $consumable->refresh();
        $this->notifyIfLowStock($consumable);

        return back()->with('success', 'Stock adjusted successfully.');
    }

    public function export(Request $request, string $format)
    {
        $query = Consumable::with(['category', 'brand', 'supplier', 'location']);
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')->orWhere('sku', 'like', '%'.$request->search.'%');
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->orderBy('name')->get();
        $headers = ['Name', 'SKU', 'Category', 'Brand', 'Unit', 'Total Qty', 'Available', 'Min Stock', 'Status', 'Unit Price', 'Location', 'Supplier'];
        $rows = $items->map(fn ($c) => [
            $c->name, $c->sku, $c->category?->name, $c->brand?->name,
            $c->unit_of_measure, $c->total_quantity, $c->available_quantity,
            $c->min_stock_level, ucfirst($c->status), $c->unit_price,
            $c->location?->full_location ?? $c->location?->name, $c->supplier?->name,
        ]);

        return match ($format) {
            'csv' => $this->downloadCsv($headers, $rows, 'consumables_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'consumables_export_'.now()->format('Ymd')),
            'pdf' => $this->downloadPdf('exports.consumables_pdf', ['items' => $items, 'generatedAt' => now()], 'consumables_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }

    /**
     * Recalculate consumable stock from transaction history and persist if drifted.
     * total_quantity  = total stock received (sum of 'in' + positive adjustments)
     * available_quantity = net available (in - out + adjustments)
     */
    private static function syncConsumableStock(Consumable $consumable): void
    {
        DB::transaction(function () use ($consumable): void {
            $locked = Consumable::query()->lockForUpdate()->findOrFail($consumable->id);
            $allTx = $locked->transactions()->orderBy('created_at')->orderBy('id')->get();

            $totalReceived = 0;
            $available = 0;

            foreach ($allTx as $tx) {
                $qty = (int) $tx->quantity;

                if ($tx->type === 'in') {
                    $totalReceived += abs($qty);
                    $available += abs($qty);
                } elseif ($tx->type === 'out') {
                    $available -= abs($qty);
                } elseif ($tx->type === 'adjustment') {
                    // Positive adjustments count as received stock too
                    if ($qty > 0) {
                        $totalReceived += $qty;
                    }
                    $available += $qty; // signed
                }
            }

            $totalReceived = max(0, $totalReceived);
            $available = max(0, $available);

            $needsSync = (int) $locked->total_quantity !== $totalReceived
                      || (int) $locked->available_quantity !== $available;

            if ($needsSync) {
                $locked->update([
                    'total_quantity' => $totalReceived,
                    'available_quantity' => $available,
                ]);
                $consumable->refresh();
            }
        });
    }

    private function notifyIfLowStock(Consumable $consumable): void
    {
        if ($consumable->low_stock_alert && (int) $consumable->available_quantity <= (int) $consumable->min_stock_level) {
            NotificationService::stockAlert(
                'Consumable',
                $consumable->name,
                (int) $consumable->available_quantity,
                (int) $consumable->min_stock_level,
                route('consumables.show', $consumable)
            );
        }
    }

    private function saveCustomFieldValues(Request $request, Consumable $consumable): void
    {
        $customFields = CustomField::where('applies_to', 'consumable')->where('is_active', true)->get();

        foreach ($customFields as $field) {
            $value = $request->input('custom_field.'.$field->id);

            if ($field->field_type === 'checkbox') {
                $value = $request->boolean('custom_field.'.$field->id) ? '1' : '0';
            }

            CustomFieldValue::updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'model_type' => 'App\\Models\\Consumable',
                    'model_id' => $consumable->id,
                ],
                ['value' => $value]
            );
        }
    }
}
