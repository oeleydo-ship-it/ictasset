<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Roles ───────────────────────────────────────────────────
        $roles = [
            ['name' => 'Super Admin',  'slug' => 'super-admin',  'description' => 'Full system access with no restrictions', 'is_system' => true],
            ['name' => 'Admin',        'slug' => 'admin',        'description' => 'Administrative access to manage system settings and users', 'is_system' => true],
            ['name' => 'Technician',   'slug' => 'technician',   'description' => 'Technical staff managing assets and maintenance', 'is_system' => true],
            ['name' => 'Helpdesk',     'slug' => 'helpdesk',     'description' => 'Helpdesk staff handling assignments and issues', 'is_system' => true],
            ['name' => 'Employee',     'slug' => 'employee',     'description' => 'Regular employee with self-service access', 'is_system' => true],
            ['name' => 'Auditor',      'slug' => 'auditor',      'description' => 'Read-only access for auditing and compliance', 'is_system' => true],
            ['name' => 'Viewer',       'slug' => 'viewer',       'description' => 'Read-only access to view assets and reports', 'is_system' => true],
        ];

        foreach ($roles as $r) {
            Role::firstOrCreate(['slug' => $r['slug']], $r);
        }

        // ─── Permissions ─────────────────────────────────────────────
        $modules = [
            'assets' => [
                'assets.view' => 'View assets',
                'assets.create' => 'Create assets',
                'assets.edit' => 'Edit assets',
                'assets.delete' => 'Delete assets',
                'assets.assign' => 'Assign assets',
                'assets.return' => 'Return assets',
                'assets.transfer' => 'Transfer assets',
                'assets.audit' => 'Audit assets',
                'assets.retire' => 'Retire/dispose assets',
            ],
            'categories' => [
                'categories.view' => 'View categories',
                'categories.create' => 'Create categories',
                'categories.edit' => 'Edit categories',
                'categories.delete' => 'Delete categories',
            ],
            'brands' => [
                'brands.view' => 'View brands',
                'brands.create' => 'Create brands',
                'brands.edit' => 'Edit brands',
                'brands.delete' => 'Delete brands',
            ],
            'models' => [
                'models.view' => 'View asset models',
                'models.create' => 'Create asset models',
                'models.edit' => 'Edit asset models',
                'models.delete' => 'Delete asset models',
            ],
            'departments' => [
                'departments.view' => 'View departments',
                'departments.create' => 'Create departments',
                'departments.edit' => 'Edit departments',
                'departments.delete' => 'Delete departments',
            ],
            'locations' => [
                'locations.view' => 'View locations',
                'locations.create' => 'Create locations',
                'locations.edit' => 'Edit locations',
                'locations.delete' => 'Delete locations',
            ],
            'suppliers' => [
                'suppliers.view' => 'View suppliers',
                'suppliers.create' => 'Create suppliers',
                'suppliers.edit' => 'Edit suppliers',
                'suppliers.delete' => 'Delete suppliers',
            ],
            'employees' => [
                'employees.view' => 'View employees',
                'employees.create' => 'Create employees',
                'employees.edit' => 'Edit employees',
                'employees.delete' => 'Delete employees',
            ],
            'assignments' => [
                'assignments.view' => 'View assignments',
                'assignments.create' => 'Create assignments',
                'assignments.edit' => 'Edit assignments',
                'assignments.return' => 'Return assignments',
                'assignments.transfer' => 'Transfer assignments',
            ],
            'maintenance' => [
                'maintenance.view' => 'View maintenance records',
                'maintenance.create' => 'Create maintenance records',
                'maintenance.edit' => 'Edit maintenance records',
                'maintenance.complete' => 'Complete maintenance',
            ],
            'licenses' => [
                'licenses.view' => 'View software licenses',
                'licenses.create' => 'Create software licenses',
                'licenses.edit' => 'Edit software licenses',
                'licenses.delete' => 'Delete software licenses',
                'licenses.assign' => 'Assign license seats',
                'licenses.revoke' => 'Revoke license seats',
                'licenses.keys' => 'Manage license keys',
                'licenses.renew' => 'Renew software licenses',
                'licenses.audit' => 'Record license compliance audits',
            ],
            'accessories' => [
                'accessories.view' => 'View accessories',
                'accessories.create' => 'Create accessories',
                'accessories.edit' => 'Edit accessories',
                'accessories.delete' => 'Delete accessories',
                'accessories.issue' => 'Issue accessories',
                'accessories.return' => 'Return accessories',
            ],
            'consumables' => [
                'consumables.view' => 'View consumables',
                'consumables.create' => 'Create consumables',
                'consumables.edit' => 'Edit consumables',
                'consumables.delete' => 'Delete consumables',
                'consumables.stock' => 'Manage consumable stock',
            ],
            'components' => [
                'components.view' => 'View components',
                'components.create' => 'Create components',
                'components.edit' => 'Edit components',
                'components.delete' => 'Delete components',
                'components.install' => 'Install/remove/replace components in assets',
            ],
            'reports' => [
                'reports.view' => 'View reports',
                'reports.export' => 'Export reports',
            ],
            'users' => [
                'users.view' => 'View users',
                'users.create' => 'Create users',
                'users.edit' => 'Edit users',
                'users.delete' => 'Delete users',
                'users.reset-password' => 'Reset user passwords',
                'users.change-status' => 'Change user status',
            ],
            'roles' => [
                'roles.view' => 'View roles',
                'roles.create' => 'Create roles',
                'roles.edit' => 'Edit roles',
                'roles.delete' => 'Delete roles',
                'roles.assign' => 'Assign roles to users',
            ],
            'permissions' => [
                'permissions.view' => 'View permissions',
                'permissions.assign' => 'Assign permissions',
                'permissions.revoke' => 'Revoke permissions',
            ],
            'teams' => [
                'teams.view' => 'View teams',
                'teams.create' => 'Create teams',
                'teams.edit' => 'Edit teams',
                'teams.delete' => 'Delete/archive teams',
                'teams.manage-members' => 'Manage team members',
            ],
            'settings' => [
                'settings.view' => 'View settings',
                'settings.edit' => 'Edit settings',
            ],
            'audit-logs' => [
                'audit-logs.view' => 'View audit logs',
            ],
            'requests' => [
                'requests.view_own' => 'View own submitted requests',
                'requests.create' => 'Create new item requests',
                'requests.edit_own' => 'Edit own draft/submitted requests',
                'requests.cancel_own' => 'Cancel own requests',
                'requests.view_all' => 'View all requests from all users',
                'requests.approve' => 'Approve or reject requests',
                'requests.fulfill' => 'Fulfill approved requests',
                'requests.comment' => 'Add comments to requests',
            ],
        ];

        $permissionMap = [];
        foreach ($modules as $module => $perms) {
            foreach ($perms as $slug => $description) {
                $perm = Permission::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $description,
                        'slug' => $slug,
                        'module' => $module,
                        'description' => $description,
                    ]
                );
                $permissionMap[$slug] = $perm->id;
            }
        }

        // ─── Assign permissions to roles ─────────────────────────────
        $adminRole = Role::where('slug', 'admin')->first();
        if ($adminRole) {
            $adminRole->permissions()->sync(array_values($permissionMap));
        }

        $techRole = Role::where('slug', 'technician')->first();
        if ($techRole) {
            $techPerms = collect($permissionMap)->filter(function ($id, $slug) {
                return str_starts_with($slug, 'assets.') ||
                       str_starts_with($slug, 'categories.') ||
                       str_starts_with($slug, 'brands.') ||
                       str_starts_with($slug, 'models.') ||
                       str_starts_with($slug, 'maintenance.') ||
                       str_starts_with($slug, 'accessories.') ||
                       str_starts_with($slug, 'consumables.') ||
                       str_starts_with($slug, 'components.') ||
                       str_starts_with($slug, 'assignments.') ||
                       str_starts_with($slug, 'licenses.') ||
                       str_starts_with($slug, 'requests.') ||
                       in_array($slug, [
                           'departments.view', 'locations.view', 'suppliers.view',
                           'employees.view', 'reports.view',
                       ]);
            })->values()->toArray();
            $techRole->permissions()->sync($techPerms);
        }

        $helpdeskRole = Role::where('slug', 'helpdesk')->first();
        if ($helpdeskRole) {
            $helpdeskPerms = collect($permissionMap)->filter(function ($id, $slug) {
                return str_starts_with($slug, 'assignments.') ||
                       str_starts_with($slug, 'requests.') ||
                       in_array($slug, [
                           'assets.view', 'assets.assign', 'assets.return', 'assets.transfer',
                           'employees.view', 'departments.view', 'locations.view',
                           'accessories.view', 'accessories.issue', 'accessories.return',
                           'consumables.view', 'consumables.stock',
                           'reports.view',
                       ]);
            })->values()->toArray();
            $helpdeskRole->permissions()->sync($helpdeskPerms);
        }

        $auditorRole = Role::where('slug', 'auditor')->first();
        if ($auditorRole) {
            $auditorPerms = collect($permissionMap)->filter(function ($id, $slug) {
                return str_ends_with($slug, '.view')
                    || $slug === 'audit-logs.view'
                    || $slug === 'reports.export'
                    || in_array($slug, ['requests.view_own', 'requests.create', 'requests.edit_own', 'requests.cancel_own', 'requests.comment'], true);
            })->values()->toArray();
            $auditorRole->permissions()->sync($auditorPerms);
        }

        $viewerRole = Role::where('slug', 'viewer')->first();
        if ($viewerRole) {
            $viewerPerms = collect($permissionMap)->filter(function ($id, $slug) {
                return str_ends_with($slug, '.view')
                    || in_array($slug, ['requests.view_own', 'requests.create', 'requests.edit_own', 'requests.cancel_own', 'requests.comment'], true);
            })->values()->toArray();
            $viewerRole->permissions()->sync($viewerPerms);
        }

        $employeeRole = Role::where('slug', 'employee')->first();
        if ($employeeRole) {
            $employeePerms = collect($permissionMap)->filter(function ($id, $slug) {
                return in_array($slug, [
                    'assets.view', 'assignments.view', 'reports.view',
                    'requests.view_own', 'requests.create', 'requests.edit_own', 'requests.cancel_own', 'requests.comment',
                ], true);
            })->values()->toArray();
            $employeeRole->permissions()->sync($employeePerms);
        }

        // ─── Default Teams ───────────────────────────────────────────
        $defaultTeams = [
            ['name' => 'Admin Team',            'code' => 'ADMIN',     'description' => 'System administrators and managers'],
            ['name' => 'Technician Team',        'code' => 'TECH',      'description' => 'Technical support and maintenance staff'],
            ['name' => 'Helpdesk Team',          'code' => 'HELPDESK',  'description' => 'Helpdesk and support staff'],
            ['name' => 'Asset Management Team',  'code' => 'ASSET-MGT', 'description' => 'Asset lifecycle and inventory management'],
        ];

        $workspaceId = Workspace::query()->value('id');

        foreach ($defaultTeams as $t) {
            Team::firstOrCreate(['code' => $t['code']], $t + ['status' => 'active', 'workspace_id' => $workspaceId]);
        }

        // ─── Assign Super Admin role to existing admin user ──────────
        $adminUser = User::where('role', 'admin')->first();
        $superAdminRole = Role::where('slug', 'super-admin')->first();
        if ($adminUser && $superAdminRole) {
            $adminUser->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }
    }
}
