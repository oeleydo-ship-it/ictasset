<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accessory_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accessory_id')->constrained('accessories')->cascadeOnDelete();
            $table->foreignId('accessory_unit_id')->nullable()->constrained('accessory_units')->nullOnDelete();
            $table->enum('issue_type', ['returnable', 'non_returnable'])->default('non_returnable');
            $table->enum('tracking_type', ['quantity_only', 'serialized'])->default('quantity_only');
            $table->enum('issued_to_type', ['employee', 'department', 'location']);
            $table->unsignedBigInteger('issued_to_id');
            $table->integer('quantity')->default(1);
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('issued_at');
            $table->date('expected_return_date')->nullable();
            $table->dateTime('returned_at')->nullable();
            $table->foreignId('returned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['issued', 'returned', 'partially_returned', 'lost', 'damaged', 'consumed'])->default('issued');
            $table->string('condition_on_issue')->nullable();
            $table->string('condition_on_return')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accessory_issues');
    }
};
