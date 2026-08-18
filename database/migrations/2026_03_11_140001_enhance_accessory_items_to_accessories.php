<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Drop the foreign key from stock_transactions
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropForeign(['accessory_item_id']);
        });

        // 2. Rename the table
        Schema::rename('accessory_items', 'accessories');

        // 3. Add new columns to accessories
        Schema::table('accessories', function (Blueprint $table) {
            $table->string('sku')->nullable()->after('name');
            $table->string('barcode')->nullable()->after('sku');
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete()->after('category_id');
            $table->foreignId('model_id')->nullable()->constrained('asset_models')->nullOnDelete()->after('brand_id');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->after('model_id');
            $table->text('description')->nullable()->after('notes');
            $table->enum('tracking_type', ['quantity_only', 'serialized'])->default('quantity_only')->after('description');
            $table->enum('issue_type', ['returnable', 'non_returnable'])->default('non_returnable')->after('tracking_type');
            $table->string('unit_of_measure')->nullable()->after('issue_type');
            $table->integer('reorder_point')->default(0)->after('min_stock_level');
            $table->integer('max_stock_level')->nullable()->after('reorder_point');
            $table->integer('issued_quantity')->default(0)->after('available_quantity');
            $table->integer('damaged_quantity')->default(0)->after('issued_quantity');
            $table->integer('lost_quantity')->default(0)->after('damaged_quantity');
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active');
            $table->softDeletes();
            $table->dropColumn('is_active');
        });

        // 4. Rename the FK column in stock_transactions
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->renameColumn('accessory_item_id', 'accessory_id');
        });

        // 5. Re-add the FK referencing the renamed table
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->foreign('accessory_id')->references('id')->on('accessories')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->dropForeign(['accessory_id']);
        });

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->renameColumn('accessory_id', 'accessory_item_id');
        });

        Schema::table('accessories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->dropColumn([
                'sku', 'barcode', 'brand_id', 'model_id', 'supplier_id',
                'description', 'tracking_type', 'issue_type', 'unit_of_measure',
                'reorder_point', 'max_stock_level',
                'issued_quantity', 'damaged_quantity', 'lost_quantity',
                'status', 'deleted_at',
            ]);
        });

        Schema::rename('accessories', 'accessory_items');

        Schema::table('stock_transactions', function (Blueprint $table) {
            $table->foreign('accessory_item_id')->references('id')->on('accessory_items')->onDelete('cascade');
        });
    }
};
