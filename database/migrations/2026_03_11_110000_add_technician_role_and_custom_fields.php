<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Add technician role to users
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'it_staff', 'technician', 'employee') DEFAULT 'employee'");

        // Custom fields definition table
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('field_type')->default('text'); // text, textarea, number, date, select, checkbox
            $table->string('applies_to')->default('asset'); // asset, employee, etc.
            $table->text('options')->nullable(); // JSON for select options
            $table->boolean('is_required')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Custom field values
        Schema::create('custom_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custom_field_id')->constrained()->cascadeOnDelete();
            $table->string('model_type'); // App\Models\Asset, etc.
            $table->unsignedBigInteger('model_id');
            $table->text('value')->nullable();
            $table->timestamps();

            $table->index(['model_type', 'model_id']);
            $table->unique(['custom_field_id', 'model_type', 'model_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_field_values');
        Schema::dropIfExists('custom_fields');
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'it_staff', 'employee') DEFAULT 'employee'");
    }
};
