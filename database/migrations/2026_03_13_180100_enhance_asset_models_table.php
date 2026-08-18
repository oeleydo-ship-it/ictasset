<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('asset_models', function (Blueprint $table) {
            $table->string('series')->nullable()->after('model_number');
            $table->string('sku')->nullable()->after('series');
            $table->string('part_number')->nullable()->after('sku');
            $table->year('release_year')->nullable()->after('description');
            $table->date('end_of_life_date')->nullable()->after('release_year');
            $table->unsignedInteger('default_warranty_months')->nullable()->after('end_of_life_date');
            $table->unsignedInteger('useful_life_years')->nullable()->after('default_warranty_months');
            $table->decimal('default_depreciation_rate', 8, 2)->nullable()->after('useful_life_years');
            $table->text('specification_summary')->nullable()->after('default_depreciation_rate');
            $table->string('image')->nullable()->after('specification_summary');
            $table->string('datasheet')->nullable()->after('image');
            $table->text('notes')->nullable()->after('datasheet');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes()->after('updated_at');
        });

        // Add status enum column
        Schema::table('asset_models', function (Blueprint $table) {
            $table->enum('status', ['active', 'inactive', 'archived'])->default('active')->after('notes');
        });

        // Migrate existing data
        DB::table('asset_models')->where('is_active', true)->update(['status' => 'active']);
        DB::table('asset_models')->where('is_active', false)->update(['status' => 'inactive']);

        // Add indexes
        Schema::table('asset_models', function (Blueprint $table) {
            $table->index('status');
            $table->index('end_of_life_date');
            $table->index(['brand_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::table('asset_models', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['end_of_life_date']);
            $table->dropIndex(['asset_models_brand_id_category_id_index']);
            $table->dropColumn([
                'series', 'sku', 'part_number', 'release_year', 'end_of_life_date',
                'default_warranty_months', 'useful_life_years', 'default_depreciation_rate',
                'specification_summary', 'image', 'datasheet', 'notes', 'status',
                'created_by', 'updated_by', 'deleted_at',
            ]);
        });
    }
};
