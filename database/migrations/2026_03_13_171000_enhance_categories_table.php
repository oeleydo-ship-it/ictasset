<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->enum('type', ['asset', 'accessory', 'consumable', 'component', 'software'])->default('asset')->change();
            $table->foreignId('parent_id')->nullable()->after('type')->constrained('categories')->nullOnDelete();
            $table->string('icon')->nullable()->after('description');
            $table->string('color', 20)->nullable()->after('icon');
            $table->unsignedInteger('default_warranty_months')->nullable()->after('color');
            $table->unsignedInteger('default_useful_life_years')->nullable()->after('default_warranty_months');
            $table->decimal('default_depreciation_rate', 8, 2)->nullable()->after('default_useful_life_years');
            $table->unsignedInteger('default_maintenance_interval_days')->nullable()->after('default_depreciation_rate');
            $table->boolean('requires_serial')->default(false)->after('default_maintenance_interval_days');
            $table->boolean('requires_asset_code')->default(false)->after('requires_serial');
            $table->boolean('requires_purchase_date')->default(false)->after('requires_asset_code');
            $table->boolean('requires_warranty')->default(false)->after('requires_purchase_date');
            $table->boolean('allow_assignment')->default(true)->after('requires_warranty');
            $table->boolean('allow_depreciation')->default(true)->after('allow_assignment');
            $table->enum('status', ['active', 'inactive', 'archived'])->default('active')->after('allow_depreciation');
            $table->integer('sort_order')->default(0)->after('status');
            $table->text('notes')->nullable()->after('sort_order');
            $table->softDeletes()->after('updated_at');
            $table->index(['type', 'status']);
            $table->index(['parent_id', 'sort_order']);
            $table->unique(['type', 'code']);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropUnique(['type', 'code']);
            $table->dropIndex(['type', 'status']);
            $table->dropIndex(['parent_id', 'sort_order']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'code',
                'parent_id',
                'icon',
                'color',
                'default_warranty_months',
                'default_useful_life_years',
                'default_depreciation_rate',
                'default_maintenance_interval_days',
                'requires_serial',
                'requires_asset_code',
                'requires_purchase_date',
                'requires_warranty',
                'allow_assignment',
                'allow_depreciation',
                'status',
                'sort_order',
                'notes',
            ]);
        });
    }
};
