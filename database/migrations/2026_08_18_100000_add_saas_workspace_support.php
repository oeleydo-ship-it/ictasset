<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('coupon_id')->nullable()->after('plan_id')->constrained()->nullOnDelete();
        });

        Schema::create('workspace_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('role', ['owner', 'admin', 'member'])->default('member');
            $table->timestamps();
            $table->unique(['workspace_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('role');
            $table->foreignId('current_workspace_id')->nullable()->after('is_platform_admin')->constrained('workspaces')->nullOnDelete();
        });

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->foreignId('workspace_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->unique(['workspace_id', 'key']);
        });

        $tenantTables = [
            'assets',
            'categories',
            'brands',
            'asset_models',
            'departments',
            'locations',
            'suppliers',
            'employees',
            'assignments',
            'maintenance_records',
            'software_licenses',
            'accessories',
            'consumables',
            'components',
            'item_requests',
            'custom_fields',
            'teams',
        ];

        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'workspace_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('workspace_id')->nullable()->after('id')->constrained()->nullOnDelete();
                    $table->index('workspace_id');
                });
            }
        }

        $workspaceId = DB::table('workspaces')->insertGetId([
            'name' => 'Default Workspace',
            'slug' => 'default',
            'company_name' => DB::table('settings')->where('key', 'company_name')->value('value') ?: 'ICT Asset',
            'status' => 'active',
            'timezone' => 'UTC',
            'currency' => 'USD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $adminId = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');

        if ($adminId) {
            DB::table('workspaces')->where('id', $workspaceId)->update(['owner_id' => $adminId]);
            DB::table('users')->where('id', $adminId)->update(['is_platform_admin' => true]);
        }

        DB::table('users')->update(['current_workspace_id' => $workspaceId]);

        $now = now();
        foreach (DB::table('users')->pluck('id') as $userId) {
            DB::table('workspace_user')->insert([
                'workspace_id' => $workspaceId,
                'user_id' => $userId,
                'role' => $userId === $adminId ? 'owner' : 'member',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'workspace_id')) {
                DB::table($tableName)->whereNull('workspace_id')->update(['workspace_id' => $workspaceId]);
            }
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')->whereNull('workspace_id')->update(['workspace_id' => $workspaceId]);
        }
    }

    public function down(): void
    {
        $tenantTables = [
            'assets', 'categories', 'brands', 'asset_models', 'departments', 'locations',
            'suppliers', 'employees', 'assignments', 'maintenance_records', 'software_licenses',
            'accessories', 'consumables', 'components', 'item_requests', 'custom_fields', 'teams',
        ];

        foreach ($tenantTables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'workspace_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('workspace_id');
                });
            }
        }

        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['workspace_id', 'key']);
            $table->dropConstrainedForeignId('workspace_id');
            $table->unique('key');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_workspace_id');
            $table->dropColumn('is_platform_admin');
        });

        Schema::dropIfExists('workspace_user');

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('coupon_id');
        });
    }
};
