<?php

namespace Tests\Feature;

use App\Http\Controllers\InstallerController;
use App\Models\Notification;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\SoftwareLicense;
use App\Models\User;
use App\Models\Workspace;
use App\Services\LicenseNotificationService;
use App\Services\NotificationService;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ResourceAuthorizationTest extends TestCase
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

    #[DataProvider('exportRoutes')]
    public function test_exports_require_the_module_view_permission(string $route, string $permission): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $this->actingAs($workspace->owner)->get(route($route, ['format' => 'csv']))->assertForbidden();
    }

    #[DataProvider('exportRoutes')]
    public function test_exports_allow_users_with_the_module_view_permission(string $route, string $permission): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $workspace->owner->directPermissions()->attach(
            Permission::where('slug', $permission)->firstOrFail(), ['type' => 'grant']
        );
        $this->actingAs($workspace->owner)->get(route($route, ['format' => 'csv']))->assertOk()->assertDownload();
    }

    public static function exportRoutes(): array
    {
        return [
            'assets' => ['assets.export', 'assets.view'],
            'accessories' => ['accessories.export', 'accessories.view'],
            'consumables' => ['consumables.export', 'consumables.view'],
            'components' => ['components.export', 'components.view'],
            'licenses' => ['software-licenses.export', 'licenses.view'],
            'maintenance' => ['maintenance.export', 'maintenance.view'],
        ];
    }

    public function test_users_cannot_mark_another_users_notification_as_read(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $notification = Notification::factory()->create();
        $this->actingAs($workspace->owner)->patch(route('notifications.mark-read', $notification))->assertForbidden();
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_users_can_mark_their_own_notifications_as_read(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $notification = Notification::factory()->create(['user_id' => $workspace->owner_id]);
        $this->actingAs($workspace->owner)->patch(route('notifications.mark-read', $notification))->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_notifications_only_updates_the_current_users_notifications(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $ownNotification = Notification::factory()->create(['user_id' => $workspace->owner_id]);
        $otherNotification = Notification::factory()->create();
        $this->actingAs($workspace->owner)->post(route('notifications.mark-all-read'))->assertRedirect();
        $this->assertNotNull($ownNotification->fresh()->read_at);
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    #[DataProvider('installerRoutes')]
    public function test_installer_endpoints_are_closed_after_installation(string $method, string $route, string $action): void
    {
        $this->mock(InstallerController::class)->shouldNotReceive($action);
        $this->call($method, route($route))->assertRedirect(route('home'));
    }

    public static function installerRoutes(): array
    {
        return [
            'welcome' => ['GET', 'install.index', 'index'],
            'requirements' => ['GET', 'install.requirements', 'requirements'],
            'database' => ['GET', 'install.database', 'database'],
            'save database' => ['POST', 'install.database.save', 'saveDatabase'],
            'migration' => ['GET', 'install.migration', 'migration'],
            'run migration' => ['POST', 'install.migration.run', 'runMigration'],
            'admin' => ['GET', 'install.admin', 'admin'],
            'create admin' => ['POST', 'install.admin.create', 'createAdmin'],
            'complete' => ['GET', 'install.complete', 'complete'],
        ];
    }

    public function test_saas_tenant_admin_cannot_upload_a_system_update(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $this->actingAs($workspace->owner)->post(route('admin.updates.upload'))->assertForbidden();
    }

    public function test_platform_admin_can_access_system_updates_in_saas_mode(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.updates.upload'))
            ->assertSessionHasErrors(['update_file', 'version']);
    }

    public function test_impersonation_can_stop_after_the_workspace_user_is_disabled(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);
        $workspace = Workspace::factory()->withOwner()->create();
        $owner = $workspace->owner;
        $owner->workspaces()->detach();
        $owner->update(['is_active' => false, 'status' => 'suspended']);

        $this->actingAs($owner)->withSession(['impersonator_id' => $admin->id])
            ->post(route('impersonation.stop'))->assertRedirect(route('superadmin.workspaces.index'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNull(WorkspaceContext::id());
    }

    public function test_notification_broadcasts_only_reach_current_workspace_staff(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();
        WorkspaceContext::set($workspace->id);

        NotificationService::notifyAdmins('request', 'Admin alert', 'Private request details');
        NotificationService::notifyStaff('request', 'Staff alert', 'Private request details');

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['user_id' => $workspace->owner_id, 'title' => 'Admin alert']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $otherWorkspace->owner_id]);
    }

    public function test_notification_broadcasts_require_a_workspace(): void
    {
        Workspace::factory()->withOwner()->create();
        NotificationService::notifyAdmins('request', 'Admin alert', 'Private request details');
        NotificationService::notifyStaff('request', 'Staff alert', 'Private request details');

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_scheduled_license_alerts_use_each_licenses_workspace(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();
        $license = SoftwareLicense::factory()->create([
            'workspace_id' => $workspace->id, 'expiry_date' => today()->addDays(7),
            'renewal_due_date' => today()->addDays(7),
        ]);

        app(LicenseNotificationService::class)->sendExpiryAlerts();

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', ['user_id' => $workspace->owner_id, 'type' => 'license_contract_expiry']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $otherWorkspace->owner_id]);
        $this->assertSame($license->id, Notification::firstOrFail()->data['software_license_id']);

        app(LicenseNotificationService::class)->sendExpiryAlerts();
        $this->assertDatabaseCount('notifications', 2);
    }
}
