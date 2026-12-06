<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\CustomField;
use App\Models\PlatformSetting;
use App\Models\Setting;
use App\Models\User;
use App\Services\MailConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function index()
    {
        $customFields = CustomField::orderBy('sort_order')->orderBy('name')->get();
        $roles = User::getRoles();
        $assetStatusLabels = Asset::statusLabels();
        $assetLabelFieldOptions = $this->getAssetLabelFieldOptions();
        $storedAssetLabelFields = Setting::get('asset_label_fields');
        $assetLabelFields = is_string($storedAssetLabelFields) ? json_decode($storedAssetLabelFields, true) : [];
        $assetLabelFields = is_array($assetLabelFields) && count($assetLabelFields)
            ? $assetLabelFields
            : ['asset_code', 'name', 'serial_number', 'category'];
        $assetLabelSettings = [
            'title' => Setting::get('asset_label_title', Setting::get('company_name', 'ICT Asset Management')),
            'show_qr' => (bool) Setting::get('asset_label_show_qr', '1'),
            'width' => Setting::get('asset_label_width', '350'),
            'height' => Setting::get('asset_label_min_height', '0'),
        ];

        // Load role privileges from settings
        $rolePrivileges = [];
        foreach ($roles as $role) {
            $stored = Setting::get('role_privileges_'.$role);
            $rolePrivileges[$role] = $stored ? json_decode($stored, true) : $this->getDefaultPrivileges($role);
        }

        return view('settings.index', compact(
            'customFields',
            'roles',
            'rolePrivileges',
            'assetStatusLabels',
            'assetLabelFieldOptions',
            'assetLabelFields',
            'assetLabelSettings'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'app_name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'app_logo' => 'nullable|image|max:2048',
            'asset_status_labels' => 'nullable|array',
            'asset_label_fields' => 'nullable|array',
            'asset_label_fields.*' => 'string',
            'asset_label_title' => 'nullable|string|max:255',
            'asset_label_show_qr' => 'nullable|boolean',
            'asset_label_width' => 'nullable|integer|min:200|max:800',
            'asset_label_min_height' => 'nullable|integer|min:0|max:800',
        ]);

        $statusLabels = [];

        foreach (Asset::STATUSES as $status) {
            $statusLabels[$status] = trim((string) data_get($validated, 'asset_status_labels.'.$status, ''));
        }

        Setting::set('app_name', $validated['app_name']);

        if (isset($validated['company_name'])) {
            Setting::set('company_name', $validated['company_name']);
        }

        Setting::set('asset_status_labels', json_encode($statusLabels));

        $allowedLabelFields = array_keys($this->getAssetLabelFieldOptions());
        $selectedLabelFields = collect($request->input('asset_label_fields', []))
            ->filter(fn ($field) => in_array($field, $allowedLabelFields, true))
            ->values()
            ->all();

        if (! count($selectedLabelFields)) {
            $selectedLabelFields = ['asset_code', 'name', 'serial_number', 'category'];
        }

        Setting::set('asset_label_fields', json_encode($selectedLabelFields));
        Setting::set('asset_label_title', trim((string) $request->input('asset_label_title', '')) ?: (string) $request->input('company_name', 'ICT Asset Management'));
        Setting::set('asset_label_show_qr', $request->boolean('asset_label_show_qr') ? '1' : '0');
        Setting::set('asset_label_width', (string) ($validated['asset_label_width'] ?? 350));
        Setting::set('asset_label_min_height', (string) ($validated['asset_label_min_height'] ?? 0));

        if ($request->hasFile('app_logo')) {
            $oldLogo = Setting::get('app_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            $path = $request->file('app_logo')->store('settings', 'public');
            Setting::set('app_logo', $path);
        }

        return redirect()->route('settings.index')->with('success', 'Settings updated successfully.');
    }

    public function updatePlatform(Request $request)
    {
        abort_unless(auth()->user()?->isPlatformAdmin() && ! $request->session()->has('impersonator_id'), 403);

        $validated = $request->validate([
            'deployment_mode' => ['required', 'in:single,saas'],
        ]);

        PlatformSetting::set('deployment_mode', $validated['deployment_mode']);
        PlatformSetting::set('registration_enabled', $request->boolean('registration_enabled') ? '1' : '0');
        PlatformSetting::set('landing_enabled', $request->boolean('landing_enabled') ? '1' : '0');

        if ($validated['deployment_mode'] === 'single') {
            PlatformSetting::set('registration_enabled', '0');
            PlatformSetting::set('landing_enabled', '0');
        }

        return redirect()->route('settings.index')->with('success', 'Platform mode saved.');
    }

    public function updateRoles(Request $request)
    {
        $roles = User::getRoles();
        $modules = $this->getModuleList();

        foreach ($roles as $role) {
            $privileges = [];
            foreach ($modules as $moduleKey => $moduleLabel) {
                $privileges[$moduleKey] = $request->boolean("privileges.{$role}.{$moduleKey}");
            }
            Setting::set('role_privileges_'.$role, json_encode($privileges));
        }

        return redirect()->route('settings.index', ['tab' => 'roles'])->with('success', 'Role privileges updated successfully.');
    }

    public function storeCustomField(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'field_type' => 'required|in:text,textarea,number,date,select,checkbox',
            'applies_to' => 'required|in:asset,employee,software_license,accessory,consumable,component',
            'options' => 'nullable|string',
            'is_required' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_required'] = $request->boolean('is_required');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        // Store options as JSON for select fields
        if ($validated['field_type'] === 'select' && ! empty($validated['options'])) {
            $opts = array_map('trim', explode("\n", $validated['options']));
            $validated['options'] = json_encode(array_values(array_filter($opts)));
        } else {
            $validated['options'] = null;
        }

        CustomField::create($validated);

        return redirect()->route('settings.index', ['tab' => 'custom-fields'])->with('success', 'Custom field created successfully.');
    }

    public function updateCustomField(Request $request, CustomField $customField)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'field_type' => 'required|in:text,textarea,number,date,select,checkbox',
            'applies_to' => 'required|in:asset,employee,software_license,accessory,consumable,component',
            'options' => 'nullable|string',
            'is_required' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_required'] = $request->boolean('is_required');
        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        if ($validated['field_type'] === 'select' && ! empty($validated['options'])) {
            $opts = array_map('trim', explode("\n", $validated['options']));
            $validated['options'] = json_encode(array_values(array_filter($opts)));
        } else {
            $validated['options'] = null;
        }

        $customField->update($validated);

        return redirect()->route('settings.index', ['tab' => 'custom-fields'])->with('success', 'Custom field updated successfully.');
    }

    public function destroyCustomField(CustomField $customField)
    {
        $customField->values()->delete();
        $customField->delete();

        return redirect()->route('settings.index', ['tab' => 'custom-fields'])->with('success', 'Custom field deleted successfully.');
    }

    private function getModuleList(): array
    {
        return [
            'assets' => 'Assets',
            'categories' => 'Categories',
            'brands' => 'Brands',
            'models' => 'Models',
            'departments' => 'Departments',
            'locations' => 'Locations',
            'suppliers' => 'Suppliers',
            'employees' => 'Employees',
            'assignments' => 'Assignments',
            'maintenance' => 'Maintenance',
            'software_licenses' => 'Software Licenses',
            'accessories' => 'Accessories',
            'consumables' => 'Consumables',
            'reports' => 'Reports',
        ];
    }

    private function getDefaultPrivileges(string $role): array
    {
        $modules = $this->getModuleList();
        $privileges = [];
        foreach ($modules as $key => $label) {
            $privileges[$key] = match ($role) {
                'admin' => true,
                'it_staff' => true,
                'technician' => in_array($key, ['assets', 'assignments', 'maintenance', 'accessories', 'consumables']),
                'employee' => false,
                default => false,
            };
        }

        return $privileges;
    }

    public function updateMail(Request $request)
    {
        $validated = $request->validate([
            'mail_driver' => 'required|in:smtp,microsoft365,resend,log',
            'mail_host' => 'nullable|string|max:255',
            'mail_port' => 'nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:500',
            'mail_encryption' => 'nullable|in:tls,ssl,none',
            'mail_from_address' => 'nullable|email|max:255',
            'mail_from_name' => 'nullable|string|max:255',
            'mail_resend_api_key' => 'nullable|string|max:500',
        ]);

        Setting::set('mail_driver', $validated['mail_driver']);
        Setting::set('mail_from_address', $validated['mail_from_address'] ?? '');
        Setting::set('mail_from_name', $validated['mail_from_name'] ?? '');

        if (in_array($validated['mail_driver'], ['smtp', 'microsoft365'])) {
            Setting::set('mail_host', $validated['mail_host'] ?? '');
            Setting::set('mail_port', (string) ($validated['mail_port'] ?? 587));
            Setting::set('mail_username', $validated['mail_username'] ?? '');
            Setting::set('mail_encryption', $validated['mail_encryption'] ?? 'tls');

            if (! empty($validated['mail_password'])) {
                Setting::set('mail_password', encrypt($validated['mail_password']));
            }
        }

        if ($validated['mail_driver'] === 'resend' && ! empty($validated['mail_resend_api_key'])) {
            Setting::set('mail_resend_api_key', encrypt($validated['mail_resend_api_key']));
        }

        return redirect()->route('settings.index', ['tab' => 'email'])->with('success', 'Email settings saved successfully.');
    }

    public function testMail(Request $request)
    {
        $request->validate([
            'test_email' => 'required|email',
        ]);

        $appliedWorkspaceMail = MailConfigService::applyForWorkspace();
        if (PlatformSetting::isSaas() && ! $appliedWorkspaceMail) {
            return back()->with('error', 'Configure and save your workspace email settings before sending a test email.');
        }

        try {
            $appName = Setting::get('app_name', config('app.name'));

            Mail::raw(
                "This is a test email from {$appName}.\n\nIf you received this message, your email configuration is working correctly.",
                function ($message) use ($request, $appName) {
                    $message->to($request->test_email)
                        ->subject("{$appName} — Test Email");
                }
            );

            return back()->with('success', 'Test email sent successfully to '.$request->test_email);
        } catch (\Throwable $e) {
            Log::warning('Workspace test mail failed', ['error' => $e->getMessage()]);

            return back()->with('error', 'Failed to send test email. Please verify your SMTP or mail provider settings.');
        }
    }

    private function getAssetLabelFieldOptions(): array
    {
        return [
            'asset_code' => 'Asset Code',
            'name' => 'Asset Name',
            'serial_number' => 'Serial Number',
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
            'company_name' => 'Company Name',
        ];
    }
}
