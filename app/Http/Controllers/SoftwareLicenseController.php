<?php

namespace App\Http\Controllers;

use App\Exceptions\QuotaExceededException;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Location;
use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseAssignment;
use App\Models\SoftwareLicenseAudit;
use App\Models\SoftwareLicenseKey;
use App\Models\Supplier;
use App\Models\User;
use App\Services\LicenseRenewalService;
use App\Services\LicenseSeatService;
use App\Services\WorkspaceQuotaService;
use App\Support\WorkspaceContext;
use App\Support\WorkspaceRules;
use App\Traits\ExportHelper;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SoftwareLicenseController extends Controller implements HasMiddleware
{
    use ExportHelper;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:licenses.view', only: ['index', 'show']),
            new Middleware('permission:licenses.create', only: ['create', 'store']),
            new Middleware('permission:licenses.edit', only: ['edit', 'update']),
            new Middleware('permission:licenses.delete', only: ['destroy']),
            new Middleware('permission:licenses.keys', only: ['storeKey', 'updateKey', 'destroyKey']),
            new Middleware('permission:licenses.assign', only: ['assignSeat']),
            new Middleware('permission:licenses.revoke', only: ['revokeSeat']),
            new Middleware('permission:licenses.renew', only: ['storeRenewal', 'renewKey']),
            new Middleware('permission:licenses.audit', only: ['storeAudit']),
        ];
    }

    // ── Index with filters & summary ──

    public function index(Request $request)
    {
        $query = SoftwareLicense::with(['category', 'supplier']);

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('publisher', 'like', "%{$search}%")
                    ->orWhere('license_key', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('license_type')) {
            $query->where('license_type', $request->license_type);
        }
        if ($request->filled('assignment_type')) {
            $query->where('assignment_type', $request->assignment_type);
        }
        if ($request->filled('compliance_status')) {
            $query->where('compliance_status', $request->compliance_status);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('auto_renew')) {
            $query->where('auto_renew', $request->auto_renew);
        }

        if ($request->filled('expiry_filter')) {
            if ($request->expiry_filter === 'expiring_soon') {
                $query->whereNotNull('expiry_date')->whereBetween('expiry_date', [now(), now()->addDays(30)]);
            } elseif ($request->expiry_filter === 'expired') {
                $query->whereNotNull('expiry_date')->where('expiry_date', '<', now());
            }
        }

        $licenses = $query->latest()->paginate(15)->withQueryString();

        // Summary stats
        $summary = [
            'total' => SoftwareLicense::count(),
            'active' => SoftwareLicense::where('status', 'active')->count(),
            'expiring_soon' => SoftwareLicense::where('status', 'expiring_soon')->count(),
            'expired' => SoftwareLicense::where('status', 'expired')->count(),
            'overused' => SoftwareLicense::where('status', 'overused')->count(),
            'total_seats' => SoftwareLicense::sum('total_seats'),
            'used_seats' => SoftwareLicense::sum('used_seats'),
            'available_seats' => SoftwareLicense::sum('total_seats') - SoftwareLicense::sum('used_seats') - SoftwareLicense::sum('reserved_seats'),
        ];

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        return view('software-licenses.index', compact('licenses', 'summary', 'suppliers'));
    }

    // ── Create ──

    public function create()
    {
        $categories = Category::forType('software')->active()->with('parent')->orderBy('sort_order')->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'software_license')->where('is_active', true)->orderBy('sort_order')->get();
        $categoryDefaults = $categories->mapWithKeys(fn ($category) => [$category->id => $category->inheritedDefaults()]);

        return view('software-licenses.create', compact('categories', 'suppliers', 'customFields', 'categoryDefaults'));
    }

    // ── Store ──

    public function store(Request $request)
    {
        $quota = app(WorkspaceQuotaService::class);
        $workspace = WorkspaceContext::current();
        if ($workspace && ! $quota->canCreate($workspace, 'licenses')) {
            return back()->withInput()->with('error', $quota->quotaExceededMessage($workspace, 'licenses'));
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'publisher' => 'nullable|string|max:255',
            'version' => 'nullable|string|max:255',
            'edition' => 'nullable|string|max:255',
            'license_type' => 'required|in:perpetual,subscription,trial,annual,monthly,volume,oem,enterprise',
            'assignment_type' => 'required|in:per_user,per_device,concurrent,site_license',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly,one_time',
            'purchase_date' => 'nullable|date',
            'activation_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'renewal_due_date' => 'nullable|date',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date',
            'grace_period_days' => 'nullable|integer|min:0',
            'auto_renew' => 'nullable|boolean',
            'renewal_cost' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'reseller' => 'nullable|string|max:255',
            'purchase_order_number' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'contract_number' => 'nullable|string|max:255',
            'platform' => 'nullable|string|max:255',
            'deployment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            // Primary key
            'license_key' => 'nullable|string',
        ]);

        $validated = $this->applyCategoryDefaults($validated);

        $validated['auto_renew'] = $request->boolean('auto_renew');
        $validated['grace_period_days'] = $validated['grace_period_days'] ?? 0;
        $validated['total_seats'] = 0;
        $validated['used_seats'] = 0;
        $validated['reserved_seats'] = 0;
        $validated['revoked_seats'] = 0;
        $validated['created_by'] = auth()->id();

        $createLicense = function () use ($validated): SoftwareLicense {
            $license = SoftwareLicense::create($validated);

            // Create primary key if provided
            if (! empty($validated['license_key'])) {
                SoftwareLicenseKey::create([
                    'software_license_id' => $license->id,
                    'key_label' => 'Primary Key',
                    'license_key' => $validated['license_key'],
                    'seat_count' => 1,
                    'is_primary' => true,
                    'activation_date' => $license->purchase_date,
                    'expiry_date' => $license->expiry_date,
                    'grace_period_days' => (int) ($license->grace_period_days ?? 0),
                    'auto_renew' => (bool) ($license->auto_renew ?? false),
                ]);
            }

            $license->syncSeatState();

            return $license;
        };

        try {
            $license = $workspace
                ? $quota->withLock($workspace, 'licenses', 1, $createLicense)
                : $createLicense();
        } catch (QuotaExceededException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        $this->saveCustomFieldValues($request, $license);
        AuditLog::log('created', $license, "License '{$license->name}' was created");

        return redirect()->route('software-licenses.show', $license)->with('success', 'Software license created successfully.');
    }

    // ── Show (detail page with tabs) ──

    public function show(SoftwareLicense $software_license)
    {
        $software_license->load(['category', 'supplier', 'keys', 'activeAssignments', 'renewals', 'audits']);

        $customFields = CustomField::where('applies_to', 'software_license')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', 'App\\Models\\SoftwareLicense')
            ->where('model_id', $software_license->id)
            ->pluck('value', 'custom_field_id');

        // For assign modal
        $employees = Employee::where('status', 'active')->orderBy('name')->get();
        $users = User::forWorkspace(WorkspaceContext::id() ?? 0)->where('status', 'active')->orderBy('name')->get();
        $assets = Asset::whereIn('status', ['available', 'assigned', 'deployed'])->orderBy('name')->get();
        $departments = Department::where('status', 'active')->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();

        return view('software-licenses.show', compact(
            'software_license', 'customFields', 'customFieldValues',
            'employees', 'users', 'assets', 'departments', 'locations'
        ));
    }

    // ── Edit ──

    public function edit(SoftwareLicense $software_license)
    {
        $categories = Category::forType('software')->active()->with('parent')->orderBy('sort_order')->orderBy('name')->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $customFields = CustomField::where('applies_to', 'software_license')->where('is_active', true)->orderBy('sort_order')->get();
        $customFieldValues = CustomFieldValue::where('model_type', 'App\\Models\\SoftwareLicense')
            ->where('model_id', $software_license->id)
            ->pluck('value', 'custom_field_id');
        $categoryDefaults = $categories->mapWithKeys(fn ($category) => [$category->id => $category->inheritedDefaults()]);

        return view('software-licenses.edit', compact('software_license', 'categories', 'suppliers', 'customFields', 'customFieldValues', 'categoryDefaults'));
    }

    // ── Update ──

    public function update(Request $request, SoftwareLicense $software_license)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => ['nullable', WorkspaceRules::exists(Category::class)],
            'publisher' => 'nullable|string|max:255',
            'version' => 'nullable|string|max:255',
            'edition' => 'nullable|string|max:255',
            'license_type' => 'required|in:perpetual,subscription,trial,annual,monthly,volume,oem,enterprise',
            'assignment_type' => 'required|in:per_user,per_device,concurrent,site_license',
            'billing_cycle' => 'nullable|in:monthly,quarterly,yearly,one_time',
            'purchase_date' => 'nullable|date',
            'activation_date' => 'nullable|date',
            'expiry_date' => 'nullable|date',
            'renewal_due_date' => 'nullable|date',
            'contract_start_date' => 'nullable|date',
            'contract_end_date' => 'nullable|date',
            'grace_period_days' => 'nullable|integer|min:0',
            'auto_renew' => 'nullable|boolean',
            'renewal_cost' => 'nullable|numeric|min:0',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:10',
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'reseller' => 'nullable|string|max:255',
            'purchase_order_number' => 'nullable|string|max:255',
            'invoice_number' => 'nullable|string|max:255',
            'contract_number' => 'nullable|string|max:255',
            'platform' => 'nullable|string|max:255',
            'deployment_method' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $validated = $this->applyCategoryDefaults($validated, $software_license);

        $validated['auto_renew'] = $request->boolean('auto_renew');
        $validated['grace_period_days'] = $validated['grace_period_days'] ?? 0;
        $validated['updated_by'] = auth()->id();

        $software_license->update($validated);
        $software_license->syncSeatState();
        $this->saveCustomFieldValues($request, $software_license);
        AuditLog::log('updated', $software_license, "License '{$software_license->name}' was updated");

        return redirect()->route('software-licenses.show', $software_license)->with('success', 'Software license updated successfully.');
    }

    private function applyCategoryDefaults(array $validated, ?SoftwareLicense $softwareLicense = null): array
    {
        if (empty($validated['category_id'])) {
            return $validated;
        }

        $category = Category::forType('software')->find($validated['category_id']);
        if (! $category) {
            return $validated;
        }

        $defaults = $category->inheritedDefaults();

        if (empty($validated['purchase_date']) && ($defaults['requires_purchase_date'] ?? false)) {
            $validated['purchase_date'] = now()->toDateString();
        }

        if (empty($validated['expiry_date']) && ! empty($validated['purchase_date']) && ! empty($defaults['default_warranty_months'])) {
            $validated['expiry_date'] = now()->parse($validated['purchase_date'])->addMonths((int) $defaults['default_warranty_months'])->toDateString();
        }

        return $validated;
    }

    // ── Delete ──

    public function destroy(SoftwareLicense $software_license)
    {
        if ($software_license->activeAssignments()->exists() || (int) $software_license->used_seats > 0) {
            return back()->with('error', 'Cannot delete a software license with active seat assignments. Revoke seats first.');
        }

        AuditLog::log('deleted', $software_license, "License '{$software_license->name}' was deleted");
        CustomFieldValue::where('model_type', 'App\\Models\\SoftwareLicense')->where('model_id', $software_license->id)->delete();
        $software_license->delete();

        return redirect()->route('software-licenses.index')->with('success', 'Software license deleted successfully.');
    }

    // ── Key Management ──

    public function storeKey(Request $request, SoftwareLicense $software_license)
    {
        $validated = $request->validate([
            'key_label' => 'nullable|string|max:255',
            'license_key' => 'required|string',
            'seat_count' => 'required|integer|min:1',
            'expiry_date' => 'nullable|date',
            'activation_date' => 'nullable|date',
            'grace_period_days' => 'nullable|integer|min:0',
            'auto_renew' => 'nullable|boolean',
            'is_primary' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['software_license_id'] = $software_license->id;
        $validated['is_primary'] = $request->boolean('is_primary');
        $validated['auto_renew'] = $request->boolean('auto_renew');

        // Inherit parent expiry if no key expiry set
        if (empty($validated['expiry_date']) && $software_license->expiry_date) {
            $validated['expiry_date'] = $software_license->expiry_date;
            $validated['is_overridden_expiry'] = false;
        } elseif (! empty($validated['expiry_date'])) {
            $validated['is_overridden_expiry'] = $validated['expiry_date'] != $software_license->expiry_date?->toDateString();
        }

        if ($validated['is_primary']) {
            $software_license->keys()->update(['is_primary' => false]);
        }

        $key = SoftwareLicenseKey::create($validated);
        $software_license->syncSeatState();
        AuditLog::log('key_added', $software_license, "License key '{$key->key_label}' added to '{$software_license->name}'");

        return back()->with('success', 'License key added successfully.');
    }

    public function updateKey(Request $request, SoftwareLicense $software_license, SoftwareLicenseKey $key)
    {
        if ($key->software_license_id !== $software_license->id) {
            abort(404);
        }

        $validated = $request->validate([
            'key_label' => 'nullable|string|max:255',
            'seat_count' => 'required|integer|min:1',
            'expiry_date' => 'nullable|date',
            'activation_date' => 'nullable|date',
            'grace_period_days' => 'nullable|integer|min:0',
            'auto_renew' => 'nullable|boolean',
            'status' => 'nullable|in:active,expiring_soon,expired,suspended,inactive',
            'notes' => 'nullable|string',
        ]);

        // Prevent reducing seats below used count
        if ($validated['seat_count'] < $key->used_count) {
            return back()->with('error', "Cannot reduce seats below current usage ({$key->used_count}). Unassign seats first.");
        }

        $validated['auto_renew'] = $request->boolean('auto_renew');
        $validated['is_overridden_expiry'] = ! empty($validated['expiry_date'])
            && $validated['expiry_date'] != $software_license->expiry_date?->toDateString();

        $oldValues = $key->only(['seat_count', 'expiry_date', 'status']);
        $key->update($validated);
        $software_license->syncSeatState();

        AuditLog::log('key_updated', $software_license, "License key '{$key->key_label}' updated on '{$software_license->name}'");

        return back()->with('success', 'License key updated successfully.');
    }

    public function destroyKey(SoftwareLicense $software_license, SoftwareLicenseKey $key)
    {
        if ($key->software_license_id !== $software_license->id) {
            abort(404);
        }

        if ($key->used_count > 0) {
            return back()->with('error', 'This key cannot be removed because it has active seat usage.');
        }

        $label = $key->key_label;
        $key->delete();
        $software_license->syncSeatState();
        AuditLog::log('key_removed', $software_license, "License key '{$label}' removed from '{$software_license->name}'");

        return back()->with('success', 'License key removed.');
    }

    // ── Seat Assignment ──

    public function assignSeat(Request $request, SoftwareLicense $software_license)
    {
        $validated = $request->validate([
            'assignment_target_type' => 'required|in:user,employee,asset,department,location',
            'assignment_target_id' => ['required', 'integer', WorkspaceRules::exists(match ($request->input('assignment_target_type')) {
                'user' => User::class, 'employee' => Employee::class, 'asset' => Asset::class, 'department' => Department::class, default => Location::class,
            })],
            'software_license_key_id' => 'nullable|exists:software_license_keys,id',
            'seat_count' => 'required|integer|min:1',
            'device_name' => 'nullable|string|max:255',
            'hostname' => 'nullable|string|max:255',
            'installation_path' => 'nullable|string|max:255',
            'version_installed' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $seatService = app(LicenseSeatService::class);
        $keyId = $validated['software_license_key_id'] ?? null;

        // Validate key assignment rules
        $error = $seatService->validateAssignment($software_license, $keyId, $validated['seat_count']);
        if ($error) {
            return back()->with('error', $error);
        }

        try {
            $assignment = $seatService->assignSeat($software_license, $validated, $keyId);
        } catch (\Exception $e) {
            return back()->with('error', 'Assignment failed: '.$e->getMessage());
        }

        AuditLog::log('seat_assigned', $software_license, "Seat assigned on '{$software_license->name}' to {$validated['assignment_target_type']} #{$validated['assignment_target_id']}");

        return back()->with('success', 'Seat assigned successfully.');
    }

    public function revokeSeat(SoftwareLicense $software_license, SoftwareLicenseAssignment $assignment)
    {
        if ($assignment->software_license_id !== $software_license->id) {
            abort(404);
        }

        app(LicenseSeatService::class)->revokeSeat($assignment);
        $software_license->syncSeatState();

        AuditLog::log('seat_revoked', $software_license, "Seat revoked on '{$software_license->name}' from {$assignment->assignment_target_type} #{$assignment->assignment_target_id}");

        return back()->with('success', 'Seat revoked successfully.');
    }

    // ── Renewal ──

    public function storeRenewal(Request $request, SoftwareLicense $software_license)
    {
        $validated = $request->validate([
            'renewal_date' => 'required|date',
            'new_expiry_date' => 'required|date',
            'new_renewal_due_date' => 'nullable|date',
            'renewal_cost' => 'nullable|numeric|min:0',
            'supplier_id' => ['nullable', WorkspaceRules::exists(Supplier::class)],
            'invoice_number' => 'nullable|string|max:255',
            'purchase_order_number' => 'nullable|string|max:255',
            'key_update_strategy' => 'nullable|in:all_keys,matching_keys,no_keys',
            'notes' => 'nullable|string',
        ]);

        $strategy = $validated['key_update_strategy'] ?? 'no_keys';

        $renewalService = app(LicenseRenewalService::class);
        $renewalService->renewParentLicense($software_license, $validated, $strategy);

        return back()->with('success', 'License renewed successfully.');
    }

    public function renewKey(Request $request, SoftwareLicense $software_license, SoftwareLicenseKey $key)
    {
        if ($key->software_license_id !== $software_license->id) {
            abort(404);
        }

        $validated = $request->validate([
            'renewal_date' => 'required|date',
            'new_expiry_date' => 'required|date',
            'new_renewal_due_date' => 'nullable|date',
            'renewal_cost' => 'nullable|numeric|min:0',
            'invoice_number' => 'nullable|string|max:255',
            'purchase_order_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $renewalService = app(LicenseRenewalService::class);
        $renewalService->renewKey($software_license, $key, $validated);

        return back()->with('success', "Key '{$key->key_label}' renewed successfully.");
    }

    // ── Compliance Audit ──

    public function storeAudit(Request $request, SoftwareLicense $software_license)
    {
        $validated = $request->validate([
            'audit_date' => 'required|date',
            'detected_usage' => 'required|integer|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['software_license_id'] = $software_license->id;
        $validated['audited_by'] = auth()->id();
        $validated['licensed_seats'] = $software_license->total_seats;

        if ($validated['detected_usage'] > $software_license->total_seats) {
            $validated['compliance_status'] = 'overutilized';
        } elseif ((int) $software_license->total_seats === 0 && (int) $validated['detected_usage'] === 0) {
            $validated['compliance_status'] = 'compliant';
        } elseif ($validated['detected_usage'] == $software_license->total_seats) {
            $validated['compliance_status'] = 'fully_utilized';
        } elseif ($validated['detected_usage'] < ($software_license->total_seats * 0.3)) {
            $validated['compliance_status'] = 'underutilized';
        } else {
            $validated['compliance_status'] = 'compliant';
        }

        SoftwareLicenseAudit::create($validated);
        AuditLog::log('compliance_audit', $software_license, "Compliance audit recorded for '{$software_license->name}'");

        return back()->with('success', 'Compliance audit recorded.');
    }

    // ── Custom Fields ──

    private function saveCustomFieldValues(Request $request, SoftwareLicense $softwareLicense): void
    {
        $customFields = CustomField::where('applies_to', 'software_license')->where('is_active', true)->get();

        foreach ($customFields as $field) {
            $value = $request->input('custom_field.'.$field->id);

            if ($field->field_type === 'checkbox') {
                $value = $request->boolean('custom_field.'.$field->id) ? '1' : '0';
            }

            CustomFieldValue::updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'model_type' => 'App\\Models\\SoftwareLicense',
                    'model_id' => $softwareLicense->id,
                ],
                ['value' => $value]
            );
        }
    }

    public function export(Request $request, string $format)
    {
        $query = SoftwareLicense::with(['category', 'supplier']);
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')->orWhere('publisher', 'like', '%'.$request->search.'%');
            });
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $items = $query->orderBy('name')->get();
        $headers = ['Name', 'Publisher', 'Version', 'License Type', 'Category', 'Total Seats', 'Used Seats', 'Available', 'Status', 'Expiry Date', 'Cost', 'Supplier'];
        $rows = $items->map(fn ($l) => [
            $l->name, $l->publisher, $l->version, ucfirst(str_replace('_', ' ', $l->license_type ?? '')),
            $l->category?->name, $l->total_seats, $l->used_seats, $l->available_seats,
            ucfirst($l->status), $l->expiry_date?->format('Y-m-d'), $l->cost, $l->supplier?->name,
        ]);

        return match ($format) {
            'csv' => $this->downloadCsv($headers, $rows, 'licenses_export_'.now()->format('Ymd')),
            'excel' => $this->downloadExcel($headers, $rows, 'licenses_export_'.now()->format('Ymd')),
            'pdf' => $this->downloadPdf('exports.licenses_pdf', ['items' => $items, 'generatedAt' => now()], 'licenses_export_'.now()->format('Ymd')),
            default => abort(404),
        };
    }
}
