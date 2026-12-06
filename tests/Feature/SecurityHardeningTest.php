<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Assignment;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\SoftwareLicense;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Services\UpdateService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use ZipArchive;

class SecurityHardeningTest extends TestCase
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

    public function test_public_server_setup_script_is_removed(): void
    {
        $this->assertFileDoesNotExist(public_path('server-setup.php'));
    }

    public function test_assignment_label_escapes_html_against_xss(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        WorkspaceContext::set($workspace->id);

        $employee = Employee::factory()->create([
            'workspace_id' => $workspace->id,
            'name' => '<script>alert(1)</script>',
        ]);
        $asset = Asset::factory()->create(['workspace_id' => $workspace->id]);
        $assignment = Assignment::create([
            'workspace_id' => $workspace->id,
            'asset_id' => $asset->id,
            'assignment_type' => 'employee',
            'employee_id' => $employee->id,
            'assigned_by' => $workspace->owner_id,
            'assigned_date' => today(),
            'status' => 'assigned',
        ]);

        $label = $assignment->assigned_to_label;
        $this->assertStringNotContainsString('<script>', $label);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $label);
    }

    public function test_software_license_show_does_not_leak_other_workspaces_users_or_assets(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();
        $other->owner->update(['name' => 'FOREIGN_SECRET_USER']);
        $foreignAsset = Asset::factory()->create([
            'workspace_id' => $other->id,
            'name' => 'FOREIGN_SECRET_ASSET',
            'status' => 'available',
        ]);
        $ownLicense = SoftwareLicense::factory()->create(['workspace_id' => $workspace->id]);
        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'licenses.view')->firstOrFail(), ['type' => 'grant']);

        $this->actingAs($workspace->owner)
            ->get(route('software-licenses.show', $ownLicense))
            ->assertOk()
            ->assertDontSee('FOREIGN_SECRET_USER')
            ->assertDontSee($foreignAsset->name);
    }

    public function test_workspace_admin_cannot_assign_super_admin_role_or_mass_assign_platform_admin(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $superRole = Role::where('slug', 'super-admin')->firstOrFail();

        $this->actingAs($workspace->owner)->post(route('admin.users.store'), [
            'name' => 'Attempted Escalation',
            'email' => 'escalate@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'employee',
            'status' => 'active',
            'roles' => [$superRole->id],
        ])->assertSessionHasErrors('roles.0');

        $user = new User;
        $user->fill(['is_platform_admin' => true, 'name' => 'Test']);
        $this->assertFalse((bool) $user->is_platform_admin);
    }

    public function test_non_admin_cannot_access_billing_and_paid_plan_stays_pending_until_paid(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $member = User::factory()->create(['role' => 'employee', 'current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($member, ['role' => 'member']);

        $this->actingAs($member)->get(route('billing.index'))->assertForbidden();

        $paidPlan = Plan::factory()->create(['price_monthly' => 99, 'is_free' => false, 'is_active' => true]);
        $this->actingAs($workspace->owner)->post(route('billing.subscribe'), [
            'plan_id' => $paidPlan->id,
            'billing_cycle' => 'monthly',
            'gateway' => 'manual',
        ])->assertRedirect(route('billing.index'));

        $subscription = Subscription::where('workspace_id', $workspace->id)->latest('id')->firstOrFail();
        $this->assertSame('pending', $subscription->status);
        $this->assertNull($workspace->fresh()->currentSubscription());
    }

    public function test_stripe_success_rejects_invalid_session_id_and_foreign_workspace_invoice(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $other = Workspace::factory()->withOwner()->create();
        $foreignInvoice = Invoice::factory()->create(['workspace_id' => $other->id, 'status' => 'pending', 'total' => 50]);

        $this->actingAs($workspace->owner)
            ->get(route('billing.stripe.success', ['session_id' => '../balance']))
            ->assertRedirect(route('billing.index'))
            ->assertSessionHas('error');

        Http::fake([
            'api.stripe.com/v1/checkout/sessions/*' => Http::response([
                'id' => 'cs_test_foreign123',
                'payment_status' => 'paid',
                'amount_total' => 5000,
                'metadata' => ['invoice_id' => (string) $foreignInvoice->id],
            ], 200),
        ]);

        PaymentGateway::factory()->create([
            'slug' => 'stripe',
            'is_enabled' => true,
            'credentials' => ['secret_key' => 'sk_test_123'],
        ]);

        $this->actingAs($workspace->owner)
            ->get(route('billing.stripe.success', ['session_id' => 'cs_test_foreign123']))
            ->assertRedirect(route('billing.index'))
            ->assertSessionHas('error');

        $this->assertSame('pending', $foreignInvoice->fresh()->status);
    }

    public function test_storage_controller_sets_nosniff_and_attachment_for_non_images(): void
    {
        // Real file on public disk for realpath check
        $dir = storage_path('app/public/test-security');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = $dir.'/payload.html';
        file_put_contents($file, '<script>alert(1)</script>');

        try {
            $response = $this->get(route('media.serve', ['path' => 'test-security/payload.html']));
            $response->assertOk();
            $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
            $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        } finally {
            @unlink($file);
            @rmdir($dir);
        }
    }

    public function test_disallowed_upload_extensions_and_svg_are_rejected(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::whereIn('slug', ['requests.create', 'brands.create'])->pluck('id'),
            ['type' => 'grant']
        );

        $htmlFile = UploadedFile::fake()->create('xss.html', 10, 'text/html');
        $this->actingAs($workspace->owner)->post(route('item-requests.store'), [
            'request_type' => 'asset',
            'priority' => 'low',
            'attachment' => $htmlFile,
            'items' => [['item_type' => 'asset', 'quantity' => 1]],
        ])->assertSessionHasErrors('attachment');

        $svgFile = UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml');
        $this->actingAs($workspace->owner)->post(route('brands.store'), [
            'name' => 'SVG Brand',
            'status' => 'active',
            'logo' => $svgFile,
        ])->assertSessionHasErrors('logo');
    }

    public function test_update_service_rejects_unsigned_packages_and_ssrf_urls(): void
    {
        config(['version.require_signed_updates' => true]);
        $service = app(UpdateService::class);

        $tmpZip = sys_get_temp_dir().'/unsigned_test_'.uniqid().'.zip';
        $zip = new ZipArchive;
        $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('update.json', json_encode(['version' => '9.9.9']));
        $zip->close();

        try {
            $this->expectException(\RuntimeException::class);
            $service->verifyPackageForUpdate($tmpZip, '9.9.9');
        } finally {
            @unlink($tmpZip);
        }
    }

    public function test_update_service_blocks_private_ssrf_download_url(): void
    {
        $service = app(UpdateService::class);
        $result = $service->downloadUpdate('http://127.0.0.1/secret.zip');
        $this->assertFalse($result['success']);
    }

    public function test_asset_index_ignores_invalid_sort_column_and_lookup_endpoints_enforce_permissions(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $member = User::factory()->create(['role' => 'employee', 'current_workspace_id' => $workspace->id]);
        $workspace->users()->attach($member, ['role' => 'member']);
        $employee = Employee::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($member)->get(route('assignments.lookup.employee', $employee))->assertForbidden();
        $this->actingAs($member)->get(route('api.resolve-asset-defaults'))->assertForbidden();

        $workspace->owner->directPermissions()->attach(Permission::where('slug', 'assets.view')->firstOrFail(), ['type' => 'grant']);
        $this->actingAs($workspace->owner)
            ->get(route('assets.index', ['sort' => 'non_existent_sql_col', 'direction' => 'invalid']))
            ->assertOk();
    }

    public function test_registration_rejects_inactive_plan_and_respects_zero_trial_days(): void
    {
        PlatformSetting::set('registration_enabled', '1');
        $inactivePlan = Plan::factory()->create(['is_active' => false]);
        $zeroTrialPlan = Plan::factory()->create(['is_active' => true, 'is_free' => false, 'trial_days' => 0]);

        $this->post(route('register'), [
            'workspace_name' => 'Inactive Plan Co',
            'name' => 'User One',
            'email' => 'u1@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'plan_id' => $inactivePlan->id,
        ])->assertSessionHasErrors('plan_id');

        $this->post(route('register'), [
            'workspace_name' => 'Zero Trial Co',
            'name' => 'User Two',
            'email' => 'u2@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'plan_id' => $zeroTrialPlan->id,
        ])->assertRedirect(route('dashboard'));

        $ws = Workspace::where('name', 'Zero Trial Co')->firstOrFail();
        $this->assertNull($ws->trial_ends_at);
    }
}
