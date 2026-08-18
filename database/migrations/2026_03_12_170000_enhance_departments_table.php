<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            // Basic
            $table->string('code', 50)->nullable()->after('name');

            // Relationships
            $table->foreignId('location_id')->nullable()->after('description')->constrained('locations')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->after('location_id')->constrained('employees')->nullOnDelete();

            // Address
            $table->string('address')->nullable()->after('manager_id');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('country', 100)->nullable()->after('state');
            $table->string('postal_code', 20)->nullable()->after('country');

            // Contact
            $table->string('phone', 50)->nullable()->after('postal_code');
            $table->string('email')->nullable()->after('phone');
            $table->string('extension', 20)->nullable()->after('email');

            // Organization
            $table->string('cost_center', 100)->nullable()->after('extension');
            $table->string('budget_code', 100)->nullable()->after('cost_center');

            // Status — replace old is_active boolean
            $table->enum('status', ['active', 'inactive', 'archived'])->default('active')->after('budget_code');

            // Extra
            $table->text('notes')->nullable()->after('status');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();

            $table->softDeletes();

            $table->index('code');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['manager_id']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            $table->dropIndex(['code']);
            $table->dropIndex(['status']);
            $table->dropSoftDeletes();

            $table->dropColumn([
                'code', 'location_id', 'manager_id',
                'address', 'city', 'state', 'country', 'postal_code',
                'phone', 'email', 'extension',
                'cost_center', 'budget_code', 'status',
                'notes', 'created_by', 'updated_by',
            ]);
        });
    }
};
