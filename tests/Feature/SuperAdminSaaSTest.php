<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\PaymentGateway;
use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuperAdminSaaSTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_landing_page_is_public(): void
    {
        PlatformSetting::set('landing_enabled', '1');
        PlatformSetting::set('deployment_mode', 'saas');

        $this->get(route('home'))->assertOk();
    }

    public function test_non_platform_admin_cannot_access_superadmin(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)
            ->get(route('superadmin.dashboard'))
            ->assertForbidden();
    }

    public function test_platform_admin_can_open_superadmin_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        $this->actingAs($user)
            ->get(route('superadmin.dashboard'))
            ->assertOk();
    }

    public function test_platform_admin_can_create_a_workspace(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);
        $plan = Plan::factory()->create();

        $this->actingAs($admin)
            ->post(route('superadmin.workspaces.store'), [
                'name' => 'Acme IT',
                'company_name' => 'Acme',
                'email' => 'it@acme.test',
                'status' => 'trial',
                'plan_id' => $plan->id,
                'owner_name' => 'Jane Owner',
                'owner_email' => 'jane@acme.test',
                'owner_password' => 'password123',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('workspaces', ['name' => 'Acme IT']);
        $this->assertDatabaseHas('users', ['email' => 'jane@acme.test', 'role' => 'admin']);
    }

    public function test_workspace_registration_creates_owner_and_workspace(): void
    {
        PlatformSetting::set('registration_enabled', '1');
        PlatformSetting::set('deployment_mode', 'saas');
        $plan = Plan::factory()->create(['is_free' => true, 'price_monthly' => 0]);

        $this->post(route('register'), [
            'workspace_name' => 'Northwind',
            'name' => 'Owner Person',
            'email' => 'owner@northwind.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'plan_id' => $plan->id,
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('workspaces', ['name' => 'Northwind']);
        $this->assertTrue(Workspace::where('name', 'Northwind')->exists());
    }

    public function test_platform_admin_can_save_general_settings(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('superadmin.settings.general.update'), [
                'platform_name' => 'ICT SaaS',
                'currency' => 'USD',
                'timezone' => 'UTC',
                'deployment_mode' => 'saas',
                'registration_enabled' => '1',
                'landing_enabled' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('ICT SaaS', PlatformSetting::get('platform_name'));
    }

    public function test_platform_admin_can_impersonate_a_workspace_owner(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);
        $owner = User::factory()->create(['role' => 'admin']);
        $workspace = Workspace::factory()->create(['owner_id' => $owner->id]);
        $owner->workspaces()->attach($workspace->id, ['role' => 'owner']);
        $owner->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($admin)
            ->post(route('superadmin.workspaces.impersonate', $workspace))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($owner);
        $this->assertSame($admin->id, session('impersonator_id'));
    }

    public function test_stripe_subscribe_redirects_to_checkout(): void
    {
        Http::fake([
            'api.stripe.com/*' => Http::response([
                'id' => 'cs_test_123',
                'url' => 'https://checkout.stripe.com/c/pay/cs_test_123',
            ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'admin']);
        $workspace = Workspace::factory()->create(['owner_id' => $owner->id, 'status' => 'trial']);
        $owner->workspaces()->attach($workspace->id, ['role' => 'owner']);
        $owner->update(['current_workspace_id' => $workspace->id]);
        PlatformSetting::set('deployment_mode', 'saas');
        $plan = Plan::factory()->create(['price_monthly' => 49, 'is_free' => false]);
        PaymentGateway::factory()->create([
            'slug' => 'stripe',
            'is_enabled' => true,
            'credentials' => ['secret_key' => 'sk_test_123'],
        ]);

        $this->actingAs($owner)
            ->post(route('billing.subscribe'), [
                'plan_id' => $plan->id,
                'billing_cycle' => 'monthly',
                'gateway' => 'stripe',
            ])
            ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_123');

        $this->assertDatabaseHas('invoices', [
            'workspace_id' => $workspace->id,
            'status' => 'pending',
            'gateway' => 'stripe',
        ]);
    }

    public function test_stripe_webhook_marks_invoice_paid(): void
    {
        $invoice = Invoice::factory()->create(['status' => 'pending', 'total' => 49]);
        PaymentGateway::factory()->create([
            'slug' => 'stripe',
            'is_enabled' => true,
            'credentials' => [
                'secret_key' => 'sk_test_123',
                'webhook_secret' => 'whsec_test',
            ],
        ]);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_paid',
                    'payment_status' => 'paid',
                    'metadata' => ['invoice_id' => (string) $invoice->id],
                ],
            ],
        ]);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, 'whsec_test');

        $this->call(
            'POST',
            route('stripe.webhook'),
            [],
            [],
            [],
            [
                'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
                'CONTENT_TYPE' => 'application/json',
            ],
            $payload
        )->assertOk();

        $this->assertSame('paid', $invoice->fresh()->status);
    }

    public function test_registration_is_blocked_when_disabled(): void
    {
        PlatformSetting::set('deployment_mode', 'saas');
        PlatformSetting::set('registration_enabled', '0');

        $this->get(route('register'))->assertRedirect(route('login'));
    }

    public function test_single_company_mode_sends_platform_admin_to_dashboard(): void
    {
        PlatformSetting::set('deployment_mode', 'single');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
            'password' => 'password',
        ]);

        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_single_company_home_redirects_to_login(): void
    {
        PlatformSetting::set('deployment_mode', 'single');

        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->create([
            'password' => 'password',
            'is_active' => false,
            'status' => 'inactive',
        ]);

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_saas_platform_admin_is_kept_off_tenant_dashboard(): void
    {
        PlatformSetting::set('deployment_mode', 'saas');

        $admin = User::factory()->create([
            'role' => 'admin',
            'is_platform_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('superadmin.dashboard'));
    }
}
