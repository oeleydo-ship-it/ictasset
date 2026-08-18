<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            $table->string('sku')->nullable()->after('name');
            $table->string('barcode')->nullable()->after('sku');
            $table->string('compatible_device')->nullable()->after('barcode');
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete()->after('category_id');
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete()->after('brand_id');
            $table->string('storage_bin')->nullable()->after('location_id');
            $table->integer('opening_stock')->default(0)->after('total_quantity');
            $table->string('unit_of_measure')->default('piece')->after('opening_stock');
            $table->integer('reorder_point')->default(0)->after('min_stock_level');
            $table->integer('max_stock_level')->nullable()->after('reorder_point');
            $table->decimal('last_purchase_cost', 10, 2)->nullable()->after('unit_price');
            $table->date('purchase_date')->nullable()->after('last_purchase_cost');
            $table->string('invoice_number')->nullable()->after('purchase_date');
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active')->after('notes');
            $table->boolean('track_quantity')->default(true)->after('status');
            $table->boolean('low_stock_alert')->default(true)->after('track_quantity');
            $table->date('expiry_date')->nullable()->after('low_stock_alert');
            $table->string('image')->nullable()->after('expiry_date');
            $table->string('attachment')->nullable()->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('consumables', function (Blueprint $table) {
            $table->dropForeign(['brand_id']);
            $table->dropForeign(['supplier_id']);
        });
        Schema::table('consumables', function (Blueprint $table) {
            $table->dropColumn([
                'sku', 'barcode', 'compatible_device',
                'brand_id', 'supplier_id',
                'storage_bin',
                'opening_stock', 'unit_of_measure',
                'reorder_point', 'max_stock_level',
                'last_purchase_cost', 'purchase_date', 'invoice_number',
                'status', 'track_quantity', 'low_stock_alert',
                'expiry_date', 'image', 'attachment',
            ]);
        });
    }
};
