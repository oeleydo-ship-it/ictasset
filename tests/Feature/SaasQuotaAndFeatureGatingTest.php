<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\AssetDocument;
use App\Models\Category;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Coupon;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Location;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Services\InvoiceFulfillmentService;
use App\Services\SaasLifecycleService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class SaasQuotaAndFeatureGatingTest extends TestCase
{
    use LazilyRefreshDatabase;

    private Workspace $workspace;

    private Plan $starterPlan;

    private Plan $proPlan;

    protected function setUp(): void
    {
        parent::setUp();
        WorkspaceContext::forget();
        PlatformSetting::set('deployment_mode', 'saas');
        $this->seed(RbacSeeder::class);

        $this->starterPlan = Plan::factory()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'is_free' => true,
            'price_monthly' => 0,
            'price_yearly' => 0,
            'max_users' => 1,
            'max_assets' => 1,
            'max_employees' => 1,
            'max_locations' => 1,
            'max_licenses' => 1,
            'max_accessories' => 1,
            'max_consumables' => 1,
            'max_components' => 1,
            'max_storage_mb' => 1,
            'grace_period_days' => 5,
            'feature_flags' => [
                'reports' => false,
                'exports' => false,
                'bulk_import' => false,
                'audit_logs' => false,
                'custom_fields' => false,
                'custom_smtp' => false,
                'software_licenses' => false,
                'accessories' => true,
                'consumables' => true,
                'components' => true,
                'maintenance' => true,
                'item_requests' => true,
                'qr_scan' => true,
                'handover_pdf' => false,
                'member_invitations' => false,
            ],
        ]);

        $this->proPlan = Plan::factory()->create([
            'name' => 'Professional',
            'slug' => 'professional',
            'is_free' => false,
            'price_monthly' => 49,
            'price_yearly' => 490,
            'max_users' => 25,
            'max_assets' => 500,
            'max_employees' => 200,
            'max_locations' => 50,
            'max_licenses' => 100,
            'max_accessories' => 100,
            'max_consumables' => 100,
            'max_components' => 100,
            'max_storage_mb' => 500,
            'grace_period_days' => 7,
            'feature_flags' => [
                'reports' => true,
                'exports' => true,
                'bulk_import' => true,
                'audit_logs' => false,
                'custom_fields' => true,
                'custom_smtp' => true,
                'software_licenses' => true,
                'accessories' => true,
                'consumables' => true,
                'components' => true,
                'maintenance' => true,
                'item_requests' => true,
                'qr_scan' => true,
                'handover_pdf' => true,
                'member_invitations' => true,
            ],
        ]);

        $this->workspace = Workspace::factory()->withOwner()->create([
            'status' => 'active',
        ]);
        $this->workspace->owner->directPermissions()->attach(
            Permission::query()->pluck('id'),
            ['type' => 'grant']
        );

        Subscription::create([
            'workspace_id' => $this->workspace->id,
            'plan_id' => $this->starterPlan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($this->workspace->owner);
    }

    protected function tearDown(): void
    {
        WorkspaceContext::forget();
        parent::tearDown();
    }

    public function test_plan_feature_gates_block_starter_and_allow_overrides_and_single_company(): void
    {
        $this->get(route('reports.index'))
            ->assertRedirect(route('billing.index'))
            ->assertSessionHas('warning');

        $this->getJson(route('software-licenses.index'))
            ->assertForbidden()
            ->assertJsonPath('feature', 'software_licenses');

        $this->put(route('settings.update-mail'), [
            'mail_mailer' => 'smtp',
        ])->assertForbidden();

        // Workspace feature override unlocks reports without changing plan
        $this->workspace->update([
            'feature_overrides' => ['reports' => true],
        ]);

        $this->get(route('reports.index'))->assertOk();
        $this->getJson(route('software-licenses.index'))->assertForbidden();

        // Single-company mode bypasses all SaaS plan feature gates
        PlatformSetting::set('deployment_mode', 'single');
        $this->get(route('software-licenses.index'))->assertOk();
    }

    public function test_multi_resource_quotas_and_employee_user_account_bypass_are_enforced(): void
    {
        $category = Category::factory()->create(['workspace_id' => $this->workspace->id, 'type' => 'employee']);
        $assetCategory = Category::factory()->create(['workspace_id' => $this->workspace->id, 'type' => 'asset']);
        $accCategory = Category::factory()->create(['workspace_id' => $this->workspace->id, 'type' => 'accessory']);
        $consCategory = Category::factory()->create(['workspace_id' => $this->workspace->id, 'type' => 'consumable']);
        $location = Location::factory()->create(['workspace_id' => $this->workspace->id]);

        // Locations quota (max_locations = 1; already 1 exists)
        $this->post(route('locations.store'), [
            'name' => 'Branch Warehouse',
            'location_type' => 'warehouse',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('error');

        // Employees quota + user account creation bypass guard
        Employee::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('employees.store'), [
            'name' => 'Second Staff',
            'employee_code' => 'EMP-9001',
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('error');

        // Even with higher max_employees, EmployeeController must enforce max_users (1 user already = owner)
        $this->workspace->update(['max_employees' => 10]);
        $this->post(route('employees.store'), [
            'name' => 'Bypass Attempt',
            'employee_code' => 'EMP-9002',
            'status' => 'active',
            'create_user_account' => '1',
            'email' => 'bypass@example.com',
            'user_password' => 'Password123!',
            'user_role' => 'employee',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertNull(User::where('email', 'bypass@example.com')->first());

        // Accessories quota (max_accessories = 1)
        Accessory::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('accessories.store'), [
            'name' => 'Extra Mouse',
            'category_id' => $accCategory->id,
            'tracking_type' => 'quantity_only',
            'issue_type' => 'returnable',
            'min_stock_level' => 1,
            'opening_stock' => 2,
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('error');

        // Consumables quota (max_consumables = 1)
        Consumable::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('consumables.store'), [
            'name' => 'Toner Black',
            'category_id' => $consCategory->id,
            'location_id' => $location->id,
            'unit_of_measure' => 'pcs',
            'min_stock_level' => 1,
            'status' => 'active',
        ])->assertRedirect()->assertSessionHas('error');

        // Components quota (max_components = 1)
        Component::factory()->create(['workspace_id' => $this->workspace->id]);
        $this->post(route('components.store'), [
            'name' => 'Extra RAM',
            'tracking_type' => 'quantity_only',
            'issue_type' => 'returnable',
        ])->assertRedirect()->assertSessionHas('error');

        // Storage MB quota (max_storage_mb = 1 MB)
        Storage::fake('public');
        $asset = Asset::factory()->create(['workspace_id' => $this->workspace->id, 'category_id' => $assetCategory->id]);
        AssetDocument::create([
            'asset_id' => $asset->id,
            'file_name' => 'existing.pdf',
            'file_path' => 'assets/documents/existing.pdf',
            'type' => 'document',
            'file_size' => 1048500,
            'uploaded_by' => $this->workspace->owner_id,
        ]);

        $this->post(route('assets.upload-document', $asset), [
            'document' => UploadedFile::fake()->create('over-limit.pdf', 100),
            'doc_type' => 'document',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(1, AssetDocument::where('asset_id', $asset->id)->count());
    }

    public function test_downgrade_blocked_when_usage_exceeds_target_plan_limits(): void
    {
        $this->workspace->subscriptions()->update(['plan_id' => $this->proPlan->id]);
        Asset::factory()->count(2)->create(['workspace_id' => $this->workspace->id]);

        $this->post(route('billing.subscribe'), [
            'plan_id' => $this->starterPlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'manual',
        ])->assertRedirect()->assertSessionHas('error');

        $this->assertSame($this->proPlan->id, $this->workspace->currentSubscription()->plan_id);
    }

    public function test_coupon_hardening_and_invoice_status_guards(): void
    {
        $platformAdmin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);
        $this->actingAs($platformAdmin)->post(route('superadmin.coupons.store'), [
            'name' => 'Over 100',
            'code' => 'BAD150',
            'type' => 'percent',
            'value' => 150,
        ])->assertSessionHasErrors('value');

        $coupon = Coupon::factory()->create([
            'code' => 'PROONLY',
            'type' => 'percent',
            'value' => 20,
            'max_uses' => 5,
            'max_uses_per_workspace' => 1,
            'min_amount' => 20,
            'applicable_plan_ids' => [$this->proPlan->id],
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(10),
            'is_active' => true,
        ]);

        // Preview fails if wrong plan (Starter)
        $this->actingAs($this->workspace->owner)->postJson(route('billing.coupon-preview'), [
            'coupon_code' => 'PROONLY',
            'plan_id' => $this->starterPlan->id,
            'billing_cycle' => 'monthly',
        ])->assertOk()->assertJsonPath('valid', false);

        // Preview succeeds for Professional plan
        $this->postJson(route('billing.coupon-preview'), [
            'coupon_code' => 'PROONLY',
            'plan_id' => $this->proPlan->id,
            'billing_cycle' => 'monthly',
        ])->assertOk()->assertJsonPath('valid', true)->assertJsonPath('total', '39.20');

        // Subscribe and mark paid via SuperAdmin -> records single redemption
        $this->post(route('billing.subscribe'), [
            'plan_id' => $this->proPlan->id,
            'billing_cycle' => 'monthly',
            'coupon_code' => 'PROONLY',
            'gateway' => 'manual',
        ])->assertRedirect(route('billing.index'));

        $invoice = Invoice::where('workspace_id', $this->workspace->id)->latest('id')->firstOrFail();
        $this->assertSame('39.20', (string) $invoice->total);

        app(InvoiceFulfillmentService::class)->markPaid($invoice, 'manual');
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertDatabaseCount('coupon_redemptions', 1);

        // Second use by same workspace blocked by max_uses_per_workspace = 1
        $this->post(route('billing.subscribe'), [
            'plan_id' => $this->proPlan->id,
            'billing_cycle' => 'yearly',
            'coupon_code' => 'PROONLY',
            'gateway' => 'manual',
        ])->assertRedirect()->assertSessionHas('error');

        // Cancelled invoice cannot be marked paid
        $cancelledInvoice = Invoice::factory()->create([
            'workspace_id' => $this->workspace->id,
            'plan_id' => $this->proPlan->id,
            'status' => 'cancelled',
            'total' => 49,
        ]);

        $this->expectException(RuntimeException::class);
        app(InvoiceFulfillmentService::class)->markPaid($cancelledInvoice, 'manual');
    }

    public function test_paid_subscription_grace_period_and_lifecycle_sync_command(): void
    {
        $sub = $this->workspace->currentSubscription();
        $sub->update([
            'plan_id' => $this->proPlan->id,
            'ends_at' => now()->subDays(2),
        ]);

        // Inside 7-day grace period: access still allowed
        $this->get(route('dashboard'))->assertOk();

        Artisan::call('saas:sync-subscriptions');
        $this->assertSame('past_due', $sub->fresh()->status);

        // Past 7-day grace period: admin redirected to billing, member gets 403
        $sub->update(['ends_at' => now()->subDays(10)]);
        $this->get(route('dashboard'))
            ->assertRedirect(route('billing.index'))
            ->assertSessionHas('warning');

        $member = User::factory()->create(['role' => 'employee', 'current_workspace_id' => $this->workspace->id]);
        $member->workspaces()->attach($this->workspace->id, ['role' => 'member']);
        $this->actingAs($member)->get(route('dashboard'))->assertForbidden();

        app(SaasLifecycleService::class)->syncSubscriptions();
        $this->assertSame('expired', $sub->fresh()->status);
    }

    public function test_workspace_switcher_member_invitations_and_invoice_pdf(): void
    {
        $this->workspace->subscriptions()->update(['plan_id' => $this->proPlan->id]);
        $this->workspace->update(['max_users' => 3]);

        // Create second workspace user belongs to and switch to it
        $secondWs = Workspace::factory()->create(['status' => 'active', 'owner_id' => $this->workspace->owner_id]);
        $this->workspace->owner->workspaces()->attach($secondWs->id, ['role' => 'owner']);
        Subscription::create([
            'workspace_id' => $secondWs->id,
            'plan_id' => $this->proPlan->id,
            'status' => 'active',
            'billing_cycle' => 'monthly',
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
        ]);

        $this->post(route('workspaces.switch', $secondWs))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');
        $this->assertSame($secondWs->id, $this->workspace->owner->fresh()->current_workspace_id);

        // Foreign workspace switch is forbidden
        $foreignWs = Workspace::factory()->create(['status' => 'active']);
        $this->post(route('workspaces.switch', $foreignWs))->assertForbidden();

        // Switch back & send invitation
        $this->post(route('workspaces.switch', $this->workspace))->assertRedirect(route('dashboard'));
        $this->post(route('admin.invitations.store'), [
            'email' => 'newmember@example.com',
            'role' => 'employee',
        ])->assertRedirect(route('admin.invitations.index'));

        $invite = WorkspaceInvitation::where('email', 'newmember@example.com')->firstOrFail();
        $this->get(route('invitations.show', $invite->token))->assertOk()->assertSee($this->workspace->name);

        auth()->logout();
        $this->post(route('invitations.accept', $invite->token), [
            'name' => 'Invited Member',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertTrue($invite->fresh()->isAccepted());
        $this->assertTrue(User::where('email', 'newmember@example.com')->exists());

        // Tenant invoice PDF download
        $invoice = Invoice::factory()->create([
            'workspace_id' => $this->workspace->id,
            'plan_id' => $this->proPlan->id,
            'status' => 'paid',
            'total' => 49,
        ]);
        $foreignInvoice = Invoice::factory()->create([
            'workspace_id' => $foreignWs->id,
            'plan_id' => $this->proPlan->id,
            'status' => 'paid',
            'total' => 49,
        ]);

        $this->actingAs($this->workspace->owner);
        $this->get(route('billing.invoices.pdf', $invoice))->assertOk();
        $this->get(route('billing.invoices.pdf', $foreignInvoice))->assertNotFound();
    }

    public function test_superadmin_can_configure_plan_flags_and_workspace_overrides(): void
    {
        $platformAdmin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);

        $this->actingAs($platformAdmin)->put(route('superadmin.plans.update', $this->starterPlan), [
            'name' => 'Starter Updated',
            'price_monthly' => 0,
            'price_yearly' => 0,
            'currency' => 'USD',
            'max_users' => 3,
            'max_assets' => 50,
            'max_employees' => 20,
            'trial_days' => 14,
            'grace_period_days' => 7,
            'has_feature_flags_input' => '1',
            'feature_flags' => ['reports' => '1'],
            'is_free' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('superadmin.plans.index'));

        $this->starterPlan->refresh();
        $this->assertTrue($this->starterPlan->hasFeature('reports'));
        $this->assertFalse($this->starterPlan->hasFeature('audit_logs'));
        $this->assertSame(20, $this->starterPlan->max_employees);

        $this->put(route('superadmin.workspaces.update', $this->workspace), [
            'name' => $this->workspace->name,
            'email' => $this->workspace->email,
            'status' => 'active',
            'max_employees' => 75,
            'has_feature_overrides_input' => '1',
            'feature_overrides' => ['audit_logs' => '1', 'reports' => ''],
        ])->assertRedirect(route('superadmin.workspaces.show', $this->workspace));

        $this->workspace->refresh();
        $this->assertSame(75, $this->workspace->max_employees);
        $this->assertSame(['audit_logs' => true], $this->workspace->feature_overrides);
    }
}
