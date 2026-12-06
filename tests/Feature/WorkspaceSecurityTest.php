<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\Workspace;
use App\Support\WorkspaceContext;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceSecurityTest extends TestCase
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

    public function test_route_binding_rejects_another_workspaces_category(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->create();
        $category = Category::factory()->create(['workspace_id' => $otherWorkspace->id]);
        $this->grant($workspace->owner, 'categories.delete');

        $this->actingAs($workspace->owner)->delete(route('categories.destroy', $category))->assertNotFound();
        $this->assertNotSoftDeleted($category);
        $this->assertNull(WorkspaceContext::id());
    }

    public function test_members_can_delete_their_own_workspaces_category(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $category = Category::factory()->create(['workspace_id' => $workspace->id]);
        $this->grant($workspace->owner, 'categories.delete');

        $this->actingAs($workspace->owner)->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));
        $this->assertSoftDeleted($category);
        $this->assertNull(WorkspaceContext::id());
        $this->assertDatabaseHas('audit_logs', ['model_id' => $category->id, 'workspace_id' => $workspace->id]);
    }

    public function test_stale_current_workspace_falls_back_to_a_valid_membership(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $owner = $workspace->owner;
        $owner->update(['current_workspace_id' => Workspace::factory()->create()->id]);
        $category = Category::factory()->create(['workspace_id' => $workspace->id]);
        $this->grant($owner, 'categories.delete');

        $this->actingAs($owner)->delete(route('categories.destroy', $category))->assertRedirect();
        $this->assertSame($workspace->id, $owner->fresh()->current_workspace_id);
        $this->assertSoftDeleted($category);
    }

    public function test_current_workspace_without_membership_does_not_grant_access(): void
    {
        $workspace = Workspace::factory()->create();
        $user = User::factory()->create(['role' => 'admin', 'current_workspace_id' => $workspace->id]);

        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->assertNull(WorkspaceContext::id());
    }

    public function test_users_without_a_workspace_cannot_reach_billing(): void
    {
        $this->actingAs(User::factory()->create())->get(route('billing.index'))->assertForbidden();
    }

    public function test_inactive_authenticated_users_cannot_modify_workspace_data(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $owner = $workspace->owner;
        $owner->update(['is_active' => false, 'status' => 'suspended']);
        $category = Category::factory()->create(['workspace_id' => $workspace->id]);
        $this->grant($owner, 'categories.delete');

        $this->actingAs($owner)->delete(route('categories.destroy', $category))->assertForbidden();
        $this->assertNotSoftDeleted($category);
    }

    public function test_workspace_admin_cannot_reset_another_workspaces_user_password(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $target = Workspace::factory()->withOwner()->create()->owner;

        $this->actingAs($workspace->owner)->patch(route('admin.users.reset-password', $target), [
            'password' => 'new-password123', 'password_confirmation' => 'new-password123',
        ])->assertNotFound();
        $this->assertTrue(Hash::check('password', $target->fresh()->password));
    }

    public function test_workspace_admin_can_reset_a_workspace_members_password(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $member = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $member->workspaces()->attach($workspace->id, ['role' => 'member']);

        $this->actingAs($workspace->owner)->patch(route('admin.users.reset-password', $member), [
            'password' => 'new-password123', 'password_confirmation' => 'new-password123',
        ])->assertRedirect(route('admin.users.show', $member));
        $this->assertTrue(Hash::check('new-password123', $member->fresh()->password));
    }

    public function test_workspace_user_list_and_summary_only_include_members(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();
        User::factory()->create(['current_workspace_id' => $workspace->id]);

        $this->actingAs($workspace->owner)->get(route('admin.users.index'))->assertOk()
            ->assertViewHas('summary', ['total' => 1, 'active' => 1, 'inactive' => 0, 'suspended' => 0])
            ->assertDontSee($otherWorkspace->owner->email);
    }

    public function test_platform_admin_can_manage_users_across_workspaces(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_platform_admin' => true]);
        $workspace = Workspace::factory()->withOwner()->create();

        $this->actingAs($admin)->get(route('superadmin.users.edit', $workspace->owner))->assertOk();
    }

    public function test_team_user_options_only_include_workspace_members(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();

        $this->actingAs($workspace->owner)->get(route('admin.teams.create'))->assertOk()
            ->assertViewHas('users', fn ($users): bool => $users->modelKeys() === [$workspace->owner_id])
            ->assertDontSee($otherWorkspace->owner->email);
    }

    public function test_team_rejects_leaders_and_members_from_another_workspace(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();

        $this->actingAs($workspace->owner)->post(route('admin.teams.store'), [
            'name' => 'Support', 'code' => 'SUPPORT', 'status' => 'active',
            'leader_id' => $otherWorkspace->owner_id, 'members' => [$otherWorkspace->owner_id],
        ])->assertSessionHasErrors(['leader_id', 'members.0']);
        $this->assertDatabaseMissing('teams', ['code' => 'SUPPORT']);
    }

    public function test_team_accepts_workspace_members(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();

        $this->actingAs($workspace->owner)->post(route('admin.teams.store'), [
            'name' => 'Support', 'code' => 'SUPPORT', 'status' => 'active',
            'leader_id' => $workspace->owner_id, 'members' => [$workspace->owner_id],
        ])->assertRedirect();
        $this->assertDatabaseHas('teams', ['code' => 'SUPPORT', 'workspace_id' => $workspace->id]);
    }

    public function test_saas_workspace_admin_cannot_change_shared_roles(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $role = Role::where('slug', 'employee')->firstOrFail();

        $this->actingAs($workspace->owner)->put(route('admin.roles.update', $role), [
            'name' => 'Changed globally',
        ])->assertForbidden();
        $this->assertSame('Employee', $role->fresh()->name);
    }

    public function test_single_company_admin_can_still_manage_roles(): void
    {
        PlatformSetting::set('deployment_mode', 'single');
        $workspace = Workspace::factory()->withOwner()->create();

        $this->actingAs($workspace->owner)->post(route('admin.roles.store'), [
            'name' => 'Inventory Manager',
        ])->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseHas('roles', ['slug' => 'inventory-manager']);
    }

    public function test_shared_role_details_only_list_workspace_users(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();
        $role = Role::where('slug', 'admin')->firstOrFail();
        $workspace->owner->roles()->attach($role);
        $otherWorkspace->owner->roles()->attach($role);

        $this->actingAs($workspace->owner)->get(route('admin.roles.show', $role))->assertOk()
            ->assertSee($workspace->owner->email)->assertDontSee($otherWorkspace->owner->email);
    }

    public function test_global_settings_do_not_read_workspace_values(): void
    {
        $workspace = Workspace::factory()->create();
        WorkspaceContext::set($workspace->id);
        Setting::set('company_name', 'Tenant Company');
        WorkspaceContext::forget();

        $this->assertSame('Global Company', Setting::get('company_name', 'Global Company'));
        WorkspaceContext::set($workspace->id);
        $this->assertSame('Tenant Company', Setting::get('company_name'));
    }

    public function test_platform_admin_can_manage_shared_roles_in_saas_mode(): void
    {
        $admin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'Inventory Manager'])
            ->assertRedirect(route('admin.roles.index'));
        $this->get(route('admin.roles.index'))->assertOk();
        $this->assertDatabaseHas('roles', ['slug' => 'inventory-manager']);
    }

    public function test_audit_history_and_dashboard_only_show_workspace_activity(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $otherWorkspace = Workspace::factory()->withOwner()->create();
        $ownLog = AuditLog::factory()->create(['workspace_id' => $workspace->id, 'user_id' => $workspace->owner_id]);
        AuditLog::factory()->create(['workspace_id' => $otherWorkspace->id, 'user_id' => $otherWorkspace->owner_id]);
        AuditLog::factory()->create(['workspace_id' => null]);

        $this->actingAs($workspace->owner)->get(route('audit-logs.index'))->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->modelKeys() === [$ownLog->id]);
        $this->get(route('dashboard'))->assertOk()
            ->assertViewHas('recentActivity', fn ($logs): bool => $logs->modelKeys() === [$ownLog->id]);
    }

    #[DataProvider('deploymentModes')]
    public function test_platform_admin_can_view_historical_unscoped_audit_entries(string $mode): void
    {
        PlatformSetting::set('deployment_mode', $mode);
        $admin = User::factory()->create(['is_platform_admin' => true, 'role' => 'admin']);
        $log = AuditLog::factory()->create(['workspace_id' => null]);

        $this->actingAs($admin)->get(route('audit-logs.index'))->assertOk()
            ->assertViewHas('logs', fn ($logs): bool => $logs->modelKeys() === [$log->id]);
    }

    public static function deploymentModes(): array
    {
        return [['single'], ['saas']];
    }

    public function test_new_employee_login_accounts_receive_workspace_membership(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $this->grant($workspace->owner, 'employees.create');
        $this->actingAs($workspace->owner)->post(route('employees.store'), $this->employeeAccountData())
            ->assertRedirect();

        $user = User::where('email', 'employee@example.test')->firstOrFail();
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertDatabaseHas('workspace_user', ['workspace_id' => $workspace->id, 'user_id' => $user->id]);
        $this->actingAs($user)->get(route('my-assets'))->assertOk();
    }

    public function test_employee_editors_cannot_change_linked_account_credentials_or_roles(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $this->grant($workspace->owner, 'employees.create');
        $this->actingAs($workspace->owner)->post(route('employees.store'), $this->employeeAccountData())->assertRedirect();
        $employee = Employee::where('employee_code', 'EMP-SECURITY')->firstOrFail();
        $editor = User::factory()->create(['current_workspace_id' => $workspace->id]);
        $editor->workspaces()->attach($workspace->id, ['role' => 'member']);
        $this->grant($editor, 'employees.edit');

        $this->actingAs($editor)->put(route('employees.update', $employee), [
            'employee_code' => $employee->employee_code, 'name' => $employee->name,
            'employment_type' => 'full_time', 'status' => 'active',
            'user_role' => 'admin', 'user_password' => 'new-password123',
        ])->assertForbidden();
        $this->assertSame('employee', $employee->user->fresh()->role);
        $this->assertTrue(Hash::check('password123', $employee->user->fresh()->password));
    }

    public function test_employee_roles_are_validated_when_updating_linked_accounts(): void
    {
        $workspace = Workspace::factory()->withOwner()->create();
        $this->grant($workspace->owner, 'employees.create');
        $this->grant($workspace->owner, 'employees.edit');
        $this->actingAs($workspace->owner)->post(route('employees.store'), $this->employeeAccountData())->assertRedirect();
        $employee = Employee::where('employee_code', 'EMP-SECURITY')->firstOrFail();

        $this->put(route('employees.update', $employee), [
            'employee_code' => $employee->employee_code, 'name' => $employee->name,
            'employment_type' => 'full_time', 'status' => 'active', 'user_role' => 'super-admin',
        ])->assertSessionHasErrors('user_role');
        $this->assertFalse($employee->user->hasRole('super-admin'));
    }

    /**
     * @return array{employee_code: string, name: string, email: string, employment_type: string, status: string, create_user_account: bool, user_role: string, user_password: string}
     */
    private function employeeAccountData(): array
    {
        return [
            'employee_code' => 'EMP-SECURITY', 'name' => 'Employee Account', 'email' => 'employee@example.test',
            'employment_type' => 'full_time', 'status' => 'active', 'create_user_account' => true,
            'user_role' => 'employee', 'user_password' => 'password123',
        ];
    }

    private function grant(User $user, string $permission): void
    {
        $user->directPermissions()->attach(Permission::where('slug', $permission)->firstOrFail(), ['type' => 'grant']);
    }
}
