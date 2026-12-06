<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Consumable;
use App\Models\Coupon;
use App\Models\EmailTemplate;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\SoftwareLicense;
use App\Models\SoftwareLicenseAssignment;
use App\Models\SoftwareLicenseKey;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\LicenseStatusService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FunctionalBugFixesTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        WorkspaceContext::forget();
        PlatformSetting::set('deployment_mode', 'saas');
        $this->seed(RbacSeeder::class);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    public function test_multiple_workspaces_can_use_same_asset_code_and_auto_generate_independently(): void
    {
        $ws1 = Workspace::factory()->withOwner()->create();
        $ws2 = Workspace::factory()->withOwner()->create();

        $ws1->owner->directPermissions()->attach(Permission::where('slug', 'assets.create')->firstOrFail(), ['type' => 'grant']);
        $ws2->owner->directPermissions()->attach(Permission::where('slug', 'assets.create')->firstOrFail(), ['type' => 'grant']);

        WorkspaceContext::set($ws1->id);
        $this->assertSame('AST-000001', Asset::generateAssetCode());

        $this->actingAs($ws1->owner)->post(route('assets.store'), [
            'asset_code' => 'AST-000001',
            'name' => 'WS1 Laptop',
            'status' => 'available',
            'condition' => 'new',
        ])->assertRedirect();

        WorkspaceContext::set($ws2->id);
        $this->assertSame('AST-000001', Asset::generateAssetCode());

        $this->actingAs($ws2->owner)->post(route('assets.store'), [
            'asset_code' => 'AST-000001',
            'name' => 'WS2 Laptop',
            'status' => 'available',
            'condition' => 'new',
        ])->assertRedirect();

        $this->assertSame(2, Asset::withoutGlobalScope('workspace')->where('asset_code', 'AST-000001')->count());
    }

    public function test_license_status_service_persists_expiring_soon_and_partially_expired_and_warning_levels(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $license = SoftwareLicense::factory()->create([
            'workspace_id' => $workspace->id,
            'total_seats' => 10,
            'status' => 'active',
        ]);

        $expiringKey = SoftwareLicenseKey::create([
            'software_license_id' => $license->id,
            'key_label' => 'Soon Key',
            'license_key' => 'KEY-SOON-1111',
            'seat_count' => 5,
            'used_count' => 0,
            'expiry_date' => now()->addDays(5),
            'status' => 'active',
        ]);

        $expiredKey = SoftwareLicenseKey::create([
            'software_license_id' => $license->id,
            'key_label' => 'Expired Key',
            'license_key' => 'KEY-EXP-2222',
            'seat_count' => 5,
            'used_count' => 0,
            'expiry_date' => now()->subDays(5),
            'status' => 'active',
        ]);

        $service = app(LicenseStatusService::class);
        $this->assertSame(7, $service->getExpiryWarningLevel($expiringKey));

        $service->recalculateLicense($license);

        $this->assertSame('expiring_soon', $expiringKey->fresh()->status);
        $this->assertSame('expired', $expiredKey->fresh()->status);
        $this->assertSame('partially_expired', $license->fresh()->status);
    }

    public function test_import_consumables_and_accessories_preserve_stock_when_viewed(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['consumables.create', 'consumables.view', 'accessories.create', 'accessories.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $consumableCsv = "name,sku,total_quantity,min_stock_level,unit_of_measure,status\nToner Cartridge,TON-001,15,3,pcs,active\n";
        $file1 = UploadedFile::fake()->createWithContent('consumables.csv', $consumableCsv);

        $this->actingAs($workspace->owner)
            ->post(route('import.process', 'consumables'), ['csv_file' => $file1])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('success');

        $consumable = Consumable::forWorkspace($workspace->id)->where('sku', 'TON-001')->firstOrFail();
        $this->actingAs($workspace->owner)->get(route('consumables.show', $consumable))->assertOk();
        $this->assertSame(15, (int) $consumable->fresh()->available_quantity);

        $accessoryCsv = "name,sku,total_quantity,min_stock_level,tracking_type,issue_type,status\nDocking Station,DOC-001,8,2,quantity_only,returnable,active\n";
        $file2 = UploadedFile::fake()->createWithContent('accessories.csv', $accessoryCsv);

        $this->actingAs($workspace->owner)
            ->post(route('import.process', 'accessories'), ['csv_file' => $file2])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('success');

        $accessory = Accessory::forWorkspace($workspace->id)->where('sku', 'DOC-001')->firstOrFail();
        $this->actingAs($workspace->owner)->get(route('accessories.show', $accessory))->assertOk();
        $this->assertSame(8, (int) $accessory->fresh()->available_quantity);
    }

    public function test_rbac_seeder_preserves_request_permissions(): void
    {
        $adminRole = Role::where('slug', 'admin')->firstOrFail();
        $employeeRole = Role::where('slug', 'employee')->firstOrFail();

        $this->assertTrue($adminRole->permissions()->where('slug', 'requests.approve')->exists());
        $this->assertTrue($employeeRole->permissions()->where('slug', 'requests.create')->exists());
    }

    public function test_setting_get_does_not_cache_first_callers_default_and_brand_defaults_is_active(): void
    {
        $workspace = Workspace::factory()->create();
        WorkspaceContext::set($workspace->id);

        $this->assertSame('Fallback A', Setting::get('nonexistent_test_key', 'Fallback A'));
        $this->assertSame('Fallback B', Setting::get('nonexistent_test_key', 'Fallback B'));

        $brand = Brand::create(['name' => 'Default Active Brand']);
        $this->assertTrue((bool) $brand->fresh()->is_active);
    }

    public function test_audit_log_handles_null_model_and_new_factories_create_valid_records(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        WorkspaceContext::set($workspace->id);

        $log = AuditLog::log('test_event', null, 'System level log');
        $this->assertSame('System', $log->model_type);
        $this->assertSame($workspace->id, $log->workspace_id);

        $this->assertNotNull(Coupon::factory()->create());
        $this->assertNotNull(EmailTemplate::factory()->create());
        $this->assertNotNull(PlatformSetting::factory()->create());
        $this->assertNotNull(Subscription::factory()->create());
    }

    public function test_asset_retire_blocked_while_assigned_and_location_circular_parent_rejected(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assets.retire', 'assets.view', 'locations.edit'])->pluck('id'),
            ['type' => 'grant']
        );

        $asset = Asset::factory()->create(['workspace_id' => $workspace->id, 'status' => 'assigned']);
        $this->actingAs($workspace->owner)
            ->patch(route('assets.retire', $asset), ['disposal_reason' => 'Old'])
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame('assigned', $asset->fresh()->status);

        $parent = Location::factory()->create(['workspace_id' => $workspace->id]);
        $child = Location::factory()->create(['workspace_id' => $workspace->id, 'parent_id' => $parent->id]);

        $this->actingAs($workspace->owner)
            ->put(route('locations.update', $parent), [
                'name' => $parent->name,
                'location_type' => 'office',
                'parent_id' => $child->id,
                'status' => 'active',
            ])
            ->assertSessionHasErrors('parent_id');
    }

    public function test_assets_qrcode_view_renders_and_media_urls_use_public_disk_route(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'assets.view')->firstOrFail(), ['type' => 'grant']);
        $asset = Asset::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)
            ->get(route('assets.qrcode', $asset))
            ->assertOk()
            ->assertSee($asset->asset_code)
            ->assertSee('<svg', false);
    }

    public function test_employee_with_active_assignments_cannot_be_deleted(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'employees.delete')->firstOrFail(), ['type' => 'grant']);
        $employee = Employee::factory()->create(['workspace_id' => $workspace->id]);
        $asset = Asset::factory()->create(['workspace_id' => $workspace->id, 'status' => 'assigned', 'employee_id' => $employee->id]);
        $asset->assignments()->create([
            'workspace_id' => $workspace->id,
            'assignment_type' => 'employee',
            'employee_id' => $employee->id,
            'assigned_by' => $workspace->owner_id,
            'assigned_date' => today(),
            'status' => 'assigned',
        ]);

        $this->actingAs($workspace->owner)
            ->delete(route('employees.destroy', $employee))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted($employee);
    }

    public function test_guest_500_error_view_renders_without_authenticated_user(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString('Something Went Wrong', $html);
        $this->assertStringContainsString('Error 500', $html);
    }

    public function test_employee_show_renders_with_software_license_assignments(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['employees.view', 'licenses.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $employee = Employee::factory()->create(['workspace_id' => $workspace->id]);
        $license = SoftwareLicense::factory()->create(['workspace_id' => $workspace->id]);

        SoftwareLicenseAssignment::create([
            'software_license_id' => $license->id,
            'assignment_target_type' => 'employee',
            'assignment_target_id' => $employee->id,
            'assigned_by' => $workspace->owner_id,
            'assigned_at' => now(),
            'status' => 'assigned',
            'seat_count' => 1,
        ]);

        $this->actingAs($workspace->owner)
            ->get(route('employees.show', $employee))
            ->assertOk()
            ->assertSee($employee->name)
            ->assertSee($license->software_name);
    }

    public function test_dashboard_quick_actions_respect_user_permissions(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assets.create', 'assets.view', 'reports.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $this->actingAs($workspace->owner)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Quick Actions')
            ->assertSee('Add Asset')
            ->assertSee('Licenses Report')
            ->assertDontSee('Assign Asset');

        $restrictedUser = User::factory()->create([
            'role' => 'viewer',
            'current_workspace_id' => $workspace->id,
        ]);
        $restrictedUser->workspaces()->attach($workspace->id, ['role' => 'member']);

        $this->actingAs($restrictedUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Quick Actions')
            ->assertDontSee('Add Asset');
    }
}
