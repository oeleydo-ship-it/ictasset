<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\SoftwareLicense;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\InventoryAlertService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class EnhancementsAndFeaturesTest extends TestCase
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

    public function test_global_search_returns_only_permissioned_and_workspace_scoped_results(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();

        $ownAsset = Asset::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Alpha ThinkPad']);
        Asset::factory()->create(['workspace_id' => $other->id, 'name' => 'Alpha Foreign Laptop']);

        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'assets.view')->firstOrFail(), ['type' => 'grant']);

        $response = $this->actingAs($workspace->owner)
            ->getJson(route('global.search', ['q' => 'Alpha']))
            ->assertOk();

        $titles = collect($response->json('results'))->pluck('title')->all();
        $this->assertContains($ownAsset->name, $titles);
        $this->assertNotContains('Alpha Foreign Laptop', $titles);
    }

    public function test_workspace_plan_quota_enforces_asset_and_user_limits(): void
    {
        $plan = Plan::factory()->create(['max_assets' => 1, 'max_users' => 1, 'is_active' => true]);
        $workspace = Workspace::factory()->withOwner()->create(['status' => 'active']);
        Subscription::factory()->create([
            'workspace_id' => $workspace->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'assets.create')->firstOrFail(), ['type' => 'grant']);

        Asset::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)->post(route('assets.store'), [
            'asset_code' => 'AST-OVERLIMIT',
            'name' => 'Blocked Asset',
            'status' => 'available',
            'condition' => 'new',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('assets', ['asset_code' => 'AST-OVERLIMIT']);

        $this->actingAs($workspace->owner)->post(route('admin.users.store'), [
            'name' => 'Extra User',
            'email' => 'extra@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'employee',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseMissing('users', ['email' => 'extra@example.test']);
    }

    public function test_expired_trial_redirects_admin_to_billing_and_blocks_members(): void
    {
        $workspace = Workspace::factory()->withOwner()->create([
            'status' => 'trial',
            'trial_ends_at' => now()->subDay(),
        ]);
        $member = User::factory()->create(['role' => 'employee', 'current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($member, ['role' => 'member']);

        $this->actingAs($workspace->owner)
            ->get(route('dashboard'))
            ->assertRedirect(route('billing.index'))
            ->assertSessionHas('warning');

        $this->actingAs($member)
            ->get(route('my-assets'))
            ->assertForbidden();
    }

    public function test_software_licenses_report_view_and_export_work(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['reports.view', 'reports.export'])->pluck('id'),
            ['type' => 'grant']
        );
        $license = SoftwareLicense::factory()->create(['workspace_id' => $workspace->id, 'name' => 'JetBrains All Products']);

        $this->actingAs($workspace->owner)
            ->get(route('reports.licenses'))
            ->assertOk()
            ->assertSee($license->name);

        $csv = $this->actingAs($workspace->owner)
            ->get(route('reports.export', ['type' => 'licenses', 'format' => 'csv']))
            ->assertOk()
            ->assertDownload();

        $this->assertStringContainsString('JetBrains All Products', $csv->streamedContent());
    }

    public function test_inventory_alerts_service_and_command_send_deduplicated_alerts(): void
    {
        $workspace = Workspace::factory()->withOwner()->create(['status' => 'active']);
        $other = Workspace::factory()->withOwner()->create(['status' => 'active']);

        Asset::factory()->create([
            'workspace_id' => $workspace->id,
            'warranty_end' => today()->addDays(10),
            'status' => 'available',
        ]);
        Accessory::factory()->create([
            'workspace_id' => $workspace->id,
            'available_quantity' => 1,
            'min_stock_level' => 5,
            'status' => 'active',
        ]);

        $stats = app(InventoryAlertService::class)->sendAlerts();
        $this->assertSame(1, $stats['warranty_alerts']);
        $this->assertSame(1, $stats['low_stock_alerts']);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseMissing('notifications', ['user_id' => $other->owner_id]);

        // Second run is deduplicated
        $stats2 = app(InventoryAlertService::class)->sendAlerts();
        $this->assertSame(0, $stats2['warranty_alerts']);
        $this->assertSame(0, $stats2['low_stock_alerts']);
        $this->assertDatabaseCount('notifications', 2);

        $this->artisan('inventory:send-alerts')->assertExitCode(0);
        $this->assertSame(2, Notification::count());
    }

    public function test_bulk_asset_actions_and_bulk_print_labels_respect_workspace_and_assignments(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assets.view', 'assets.edit'])->pluck('id'),
            ['type' => 'grant']
        );

        $asset1 = Asset::factory()->create(['workspace_id' => $workspace->id, 'status' => 'available']);
        $asset2 = Asset::factory()->create(['workspace_id' => $workspace->id, 'status' => 'available']);
        $foreignAsset = Asset::factory()->create(['workspace_id' => $other->id, 'status' => 'available']);
        $location = Location::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)
            ->postJson(route('assets.bulk-action'), [
                'asset_ids' => [$foreignAsset->id],
                'action' => 'update_status',
                'status' => 'maintenance',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('asset_ids.0');

        $this->actingAs($workspace->owner)
            ->post(route('assets.bulk-action'), [
                'asset_ids' => [$asset1->id, $asset2->id],
                'action' => 'transfer_location',
                'location_id' => $location->id,
            ])
            ->assertRedirect(route('assets.index'))
            ->assertSessionHas('success');

        $this->assertSame($location->id, $asset1->fresh()->location_id);
        $this->assertSame($location->id, $asset2->fresh()->location_id);

        $this->actingAs($workspace->owner)
            ->get(route('assets.bulk-print-labels', ['asset_ids' => [$asset1->id, $asset2->id]]))
            ->assertOk()
            ->assertSee($asset1->asset_code)
            ->assertSee($asset2->asset_code);
    }

    public function test_assignment_handover_receipt_generates_pdf_within_workspace(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assignments.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $asset = Asset::factory()->create(['workspace_id' => $workspace->id, 'status' => 'assigned']);
        $employee = Employee::factory()->create(['workspace_id' => $workspace->id]);
        $assignment = Assignment::create([
            'workspace_id' => $workspace->id,
            'asset_id' => $asset->id,
            'assignment_type' => 'employee',
            'employee_id' => $employee->id,
            'assigned_by' => $workspace->owner_id,
            'assigned_date' => now()->toDateString(),
            'status' => 'assigned',
        ]);

        $response = $this->actingAs($workspace->owner)
            ->get(route('assignments.receipt', $assignment));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));

        $foreignAsset = Asset::factory()->create(['workspace_id' => $other->id, 'status' => 'assigned']);
        $foreignEmployee = Employee::factory()->create(['workspace_id' => $other->id]);
        $foreignAssignment = Assignment::create([
            'workspace_id' => $other->id,
            'asset_id' => $foreignAsset->id,
            'assignment_type' => 'employee',
            'employee_id' => $foreignEmployee->id,
            'assigned_by' => $other->owner_id,
            'assigned_date' => now()->toDateString(),
            'status' => 'assigned',
        ]);

        $this->actingAs($workspace->owner)
            ->get(route('assignments.receipt', $foreignAssignment))
            ->assertNotFound();
    }

    public function test_asset_duplicate_clones_details_generates_new_code_and_enforces_quota(): void
    {
        $plan = Plan::factory()->create(['max_assets' => 2, 'max_users' => 10]);
        $workspace = Workspace::factory()->withOwner()->create();
        Subscription::factory()->create([
            'workspace_id' => $workspace->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);

        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assets.create', 'assets.edit', 'assets.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $category = Category::factory()->create(['workspace_id' => $workspace->id, 'type' => 'asset']);
        $asset = Asset::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'MacBook Pro 16',
            'asset_code' => 'AST-000100',
            'serial_number' => 'SN-UNIQUE-99',
            'category_id' => $category->id,
            'status' => 'assigned',
            'purchase_cost' => 2500.00,
        ]);

        $response = $this->actingAs($workspace->owner)
            ->post(route('assets.duplicate', $asset));

        $clone = Asset::forWorkspace($workspace->id)->where('id', '!=', $asset->id)->firstOrFail();
        $response->assertRedirect(route('assets.edit', $clone))->assertSessionHas('success');

        $this->assertSame('MacBook Pro 16 (Copy)', $clone->name);
        $this->assertSame('AST-000101', $clone->asset_code);
        $this->assertNull($clone->serial_number);
        $this->assertSame('available', $clone->status);
        $this->assertSame($category->id, $clone->category_id);

        // Quota now reached (2 / 2 assets)
        $this->actingAs($workspace->owner)
            ->post(route('assets.duplicate', $asset))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(2, Asset::forWorkspace($workspace->id)->count());
    }

    public function test_asset_scan_view_and_lookup_respect_workspace(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['assets.view'])->pluck('id'),
            ['type' => 'grant']
        );

        $ownAsset = Asset::factory()->create([
            'workspace_id' => $workspace->id,
            'asset_code' => 'AST-777001',
            'serial_number' => 'SER-OWN-77',
            'name' => 'ThinkPad X1',
        ]);
        $foreignAsset = Asset::factory()->create([
            'workspace_id' => $other->id,
            'asset_code' => 'AST-999001',
            'serial_number' => 'SER-FOREIGN-99',
        ]);

        $this->actingAs($workspace->owner)->get(route('assets.scan'))->assertOk();

        $this->actingAs($workspace->owner)
            ->getJson(route('assets.scan.lookup', ['code' => 'SER-OWN-77']))
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('asset.asset_code', 'AST-777001')
            ->assertJsonPath('asset.urls.show', route('assets.show', $ownAsset));

        $this->actingAs($workspace->owner)
            ->getJson(route('assets.scan.lookup', ['code' => $foreignAsset->serial_number]))
            ->assertNotFound()
            ->assertJsonPath('found', false);
    }

    public function test_depreciation_report_calculates_book_value_and_exports_csv(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['reports.view', 'reports.export'])->pluck('id'),
            ['type' => 'grant']
        );

        $asset = Asset::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => 'Straight Line Server',
            'purchase_cost' => 4000.00,
            'salvage_value' => 0,
            'depreciation_method' => 'straight_line',
            'useful_life_years' => 4,
            'depreciation_start_date' => now()->subYears(2)->toDateString(),
        ]);

        $expectedBookValue = number_format($asset->book_value, 2);
        $this->assertLessThan(2050.0, $asset->book_value);
        $this->assertGreaterThan(1950.0, $asset->book_value);

        $this->actingAs($workspace->owner)
            ->get(route('reports.depreciation'))
            ->assertOk()
            ->assertSee('Straight Line Server')
            ->assertSee('4,000.00')
            ->assertSee($expectedBookValue);

        $csvResponse = $this->actingAs($workspace->owner)
            ->get(route('reports.export', ['type' => 'depreciation', 'format' => 'csv']));

        $csvResponse->assertOk();
        $this->assertStringContainsString('Straight Line Server', $csvResponse->streamedContent());
        $this->assertStringContainsString($expectedBookValue, $csvResponse->streamedContent());
    }

    public function test_audit_logs_filtering_and_csv_export_respect_workspace_and_sanitization(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();

        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $workspace->owner_id,
            'action' => 'exported_test',
            'model_type' => Asset::class,
            'model_id' => 1,
            'description' => '=HYPERLINK("http://evil","Click")',
        ]);

        AuditLog::create([
            'workspace_id' => $other->id,
            'user_id' => $other->owner_id,
            'action' => 'exported_test',
            'model_type' => Asset::class,
            'model_id' => 2,
            'description' => 'Foreign workspace entry',
        ]);

        $this->actingAs($workspace->owner)
            ->get(route('audit-logs.index', ['action' => 'exported_test']))
            ->assertOk()
            ->assertSee('exported_test')
            ->assertDontSee('Foreign workspace entry');

        $csvResponse = $this->actingAs($workspace->owner)
            ->get(route('audit-logs.export', ['action' => 'exported_test']));

        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Foreign workspace entry', $csv);
    }
}
