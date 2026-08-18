<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ── Components (master list of internal hardware parts) ──
        Schema::create('components', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->nullable()->unique();
            $table->string('barcode')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('part_number')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('asset_models')->nullOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('compatible_with')->nullable();
            $table->text('specification')->nullable();
            $table->text('description')->nullable();
            $table->enum('tracking_type', ['quantity_only', 'serialized'])->default('quantity_only');
            $table->enum('issue_type', ['returnable', 'non_returnable'])->default('returnable');
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->integer('total_quantity')->default(0);
            $table->integer('available_quantity')->default(0);
            $table->integer('installed_quantity')->default(0);
            $table->integer('damaged_quantity')->default(0);
            $table->integer('lost_quantity')->default(0);
            $table->integer('min_stock_level')->default(0);
            $table->integer('reorder_point')->default(0);
            $table->integer('max_stock_level')->default(0);
            $table->date('purchase_date')->nullable();
            $table->date('warranty_expiry')->nullable();
            $table->enum('status', ['active', 'inactive', 'discontinued'])->default('active');
            $table->text('notes')->nullable();
            $table->string('image')->nullable();
            $table->string('attachment')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        // ── Component Units (serialized individual parts) ──
        Schema::create('component_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('components')->cascadeOnDelete();
            $table->string('serial_number')->nullable();
            $table->string('asset_tag')->nullable();
            $table->enum('status', ['available', 'installed', 'damaged', 'lost', 'retired'])->default('available');
            $table->foreignId('installed_in_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->string('condition')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── Component Installations (install/remove/replace history per asset) ──
        Schema::create('component_installations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('components')->cascadeOnDelete();
            $table->foreignId('component_unit_id')->nullable()->constrained('component_units')->nullOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->enum('action', ['install', 'remove', 'replace'])->default('install');
            $table->integer('quantity')->default(1);
            $table->foreignId('replaced_by_component_id')->nullable()->constrained('components')->nullOnDelete();
            $table->foreignId('replaced_by_unit_id')->nullable()->constrained('component_units')->nullOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('performed_at');
            $table->string('condition_before')->nullable();
            $table->string('condition_after')->nullable();
            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // ── Component Stock Movements ──
        Schema::create('component_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('components')->cascadeOnDelete();
            $table->foreignId('component_unit_id')->nullable()->constrained('component_units')->nullOnDelete();
            $table->enum('type', [
                'stock_in', 'stock_out', 'install', 'remove',
                'adjustment', 'damaged', 'lost', 'transfer', 'return',
            ]);
            $table->integer('quantity')->default(0);
            $table->integer('stock_before')->default(0);
            $table->integer('stock_after')->default(0);
            $table->foreignId('asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reference')->nullable();
            $table->text('reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('component_stock_movements');
        Schema::dropIfExists('component_installations');
        Schema::dropIfExists('component_units');
        Schema::dropIfExists('components');
    }
};
