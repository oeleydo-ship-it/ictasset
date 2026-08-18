<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles') || !Schema::hasTable('role_permission')) {
            return;
        }

        $permissions = [
            ['name' => 'View Own Requests',  'slug' => 'requests.view_own',  'module' => 'requests', 'description' => 'View own submitted requests'],
            ['name' => 'Create Requests',    'slug' => 'requests.create',    'module' => 'requests', 'description' => 'Create new item requests'],
            ['name' => 'Edit Own Requests',  'slug' => 'requests.edit_own',  'module' => 'requests', 'description' => 'Edit own draft/submitted requests'],
            ['name' => 'Cancel Own Requests','slug' => 'requests.cancel_own','module' => 'requests', 'description' => 'Cancel own requests'],
            ['name' => 'View All Requests',  'slug' => 'requests.view_all',  'module' => 'requests', 'description' => 'View all requests from all users'],
            ['name' => 'Approve Requests',   'slug' => 'requests.approve',   'module' => 'requests', 'description' => 'Approve or reject requests'],
            ['name' => 'Fulfill Requests',   'slug' => 'requests.fulfill',   'module' => 'requests', 'description' => 'Fulfill approved requests'],
            ['name' => 'Comment on Requests','slug' => 'requests.comment',   'module' => 'requests', 'description' => 'Add comments to requests'],
        ];

        $now = now();

        foreach ($permissions as $permission) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $permission['slug']],
                array_merge($permission, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        $allRequestPermissionIds = DB::table('permissions')->where('module', 'requests')->pluck('id');
        $adminRoleIds = DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id');

        foreach ($adminRoleIds as $roleId) {
            foreach ($allRequestPermissionIds as $permissionId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        $basicPermissionIds = DB::table('permissions')
            ->whereIn('slug', ['requests.view_own', 'requests.create', 'requests.edit_own', 'requests.cancel_own', 'requests.comment'])
            ->pluck('id');

        $otherRoleIds = DB::table('roles')->whereNotIn('slug', ['super-admin', 'admin'])->pluck('id');

        foreach ($otherRoleIds as $roleId) {
            foreach ($basicPermissionIds as $permissionId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        $staffPermissionIds = DB::table('permissions')
            ->whereIn('slug', ['requests.view_all', 'requests.approve', 'requests.fulfill'])
            ->pluck('id');

        $staffRoleIds = DB::table('roles')->whereIn('slug', ['it-staff', 'technician', 'helpdesk'])->pluck('id');

        foreach ($staffRoleIds as $roleId) {
            foreach ($staffPermissionIds as $permissionId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permissionId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('role_permission')) {
            return;
        }

        $permissionIds = DB::table('permissions')->where('module', 'requests')->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->where('module', 'requests')->delete();
    }
};
