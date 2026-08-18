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
        foreach ($permissions as $p) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $p['slug']],
                array_merge($p, ['created_at' => $now, 'updated_at' => $now])
            );
        }

        // Grant all request permissions to admin roles
        $adminRoles = DB::table('roles')->whereIn('slug', ['super-admin', 'admin'])->pluck('id');
        $permIds = DB::table('permissions')->where('module', 'requests')->pluck('id');

        foreach ($adminRoles as $roleId) {
            foreach ($permIds as $permId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        // Grant view_own, create, edit_own, cancel_own, comment to all other roles
        $basicPerms = DB::table('permissions')
            ->whereIn('slug', ['requests.view_own', 'requests.create', 'requests.edit_own', 'requests.cancel_own', 'requests.comment'])
            ->pluck('id');

        $otherRoles = DB::table('roles')->whereNotIn('slug', ['super-admin', 'admin'])->pluck('id');
        foreach ($otherRoles as $roleId) {
            foreach ($basicPerms as $permId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId],
                    ['created_at' => $now, 'updated_at' => $now]
                );
            }
        }

        // Grant view_all, approve, fulfill to IT staff and technician roles
        $staffPerms = DB::table('permissions')
            ->whereIn('slug', ['requests.view_all', 'requests.approve', 'requests.fulfill'])
            ->pluck('id');

        $staffRoles = DB::table('roles')->whereIn('slug', ['it-staff', 'technician', 'helpdesk'])->pluck('id');
        foreach ($staffRoles as $roleId) {
            foreach ($staffPerms as $permId) {
                DB::table('role_permission')->updateOrInsert(
                    ['role_id' => $roleId, 'permission_id' => $permId],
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

        $permIds = DB::table('permissions')->where('module', 'requests')->pluck('id');
        DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
        DB::table('permissions')->where('module', 'requests')->delete();
    }
};
