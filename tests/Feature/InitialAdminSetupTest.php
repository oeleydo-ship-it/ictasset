<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class InitialAdminSetupTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_visiting_login_when_no_users_exist_redirects_to_initial_admin_setup(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));

        $this->get(route('login'))->assertRedirect(route('setup.admin'));

        $this->get(route('setup.admin'))
            ->assertOk()
            ->assertSee('Set Up Your Administrator Account')
            ->assertSee('Create Admin Account');
    }

    public function test_initial_admin_setup_creates_admin_workspace_seeds_roles_and_logs_in_for_single_mode(): void
    {
        $this->post(route('setup.admin.store'), [
            'deployment_mode' => 'single',
            'workspace_name' => 'Acme IT Operations',
            'name' => 'Alice Admin',
            'email' => 'alice@acme-ops.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();

        $user = User::where('email', 'alice@acme-ops.test')->firstOrFail();
        $this->assertTrue((bool) $user->is_platform_admin);
        $this->assertSame('admin', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Role::where('slug', 'super-admin')->exists());
        $this->assertTrue($user->roles()->where('slug', 'super-admin')->exists());

        $workspace = Workspace::where('name', 'Acme IT Operations')->firstOrFail();
        $this->assertSame($user->id, $workspace->owner_id);
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertSame('single', PlatformSetting::deploymentMode());
        $this->assertFalse(PlatformSetting::registrationEnabled());
        $this->assertFalse(PlatformSetting::landingEnabled());
    }

    public function test_initial_admin_setup_supports_saas_mode_with_subscription_and_superadmin_redirect(): void
    {
        $this->post(route('setup.admin.store'), [
            'deployment_mode' => 'saas',
            'workspace_name' => 'Cloud Ops HQ',
            'registration_enabled' => '1',
            'landing_enabled' => '1',
            'name' => 'SaaS Founder',
            'email' => 'founder@cloudops.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('superadmin.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame('saas', PlatformSetting::deploymentMode());
        $this->assertTrue(PlatformSetting::registrationEnabled());
        $this->assertTrue(PlatformSetting::landingEnabled());

        $workspace = Workspace::where('name', 'Cloud Ops HQ')->firstOrFail();
        $subscription = $workspace->currentSubscription();
        $this->assertNotNull($subscription);
        $this->assertSame(Plan::where('slug', 'enterprise')->value('id'), $subscription->plan_id);
    }

    public function test_setup_routes_are_locked_and_login_renders_normally_once_a_user_exists(): void
    {
        User::factory()->create(['email' => 'existing@acme.test']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to your account');

        $this->get(route('setup.admin'))->assertRedirect(route('login'));

        $this->post(route('setup.admin.store'), [
            'name' => 'Rogue Admin',
            'email' => 'rogue@acme.test',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'rogue@acme.test']);
    }

    public function test_initial_admin_setup_validates_required_fields_and_password_confirmation(): void
    {
        $this->from(route('setup.admin'))
            ->post(route('setup.admin.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'mismatch',
            ])
            ->assertRedirect(route('setup.admin'))
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }
}
