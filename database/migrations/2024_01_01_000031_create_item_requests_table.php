<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_number', 30)->unique();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->enum('request_type', ['asset', 'accessory', 'consumable', 'component']);
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->enum('priority', ['low', 'medium', 'high', 'urgent'])->default('medium');
            $table->enum('status', [
                'draft', 'submitted', 'under_review', 'approved', 'partially_approved',
                'rejected', 'fulfilled', 'partially_fulfilled', 'cancelled',
            ])->default('submitted');
            $table->text('purpose')->nullable();
            $table->text('justification')->nullable();
            $table->date('needed_by_date')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('fulfilled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('fulfilled_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
            $table->index('requested_by');
            $table->index('request_type');
        });

        Schema::create('request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('item_requests')->cascadeOnDelete();
            $table->enum('item_type', ['asset', 'accessory', 'consumable', 'component']);
            $table->unsignedBigInteger('item_id')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands')->nullOnDelete();
            $table->foreignId('model_id')->nullable()->constrained('asset_models')->nullOnDelete();
            $table->integer('quantity')->default(1);
            $table->integer('approved_quantity')->default(0);
            $table->integer('fulfilled_quantity')->default(0);
            $table->enum('status', [
                'pending', 'approved', 'rejected', 'fulfilled', 'partially_fulfilled', 'cancelled',
            ])->default('pending');
            $table->text('specification_notes')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index('request_id');
        });

        Schema::create('request_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('item_requests')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('comment');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();

            $table->index('request_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_comments');
        Schema::dropIfExists('request_items');
        Schema::dropIfExists('item_requests');
    }
};
