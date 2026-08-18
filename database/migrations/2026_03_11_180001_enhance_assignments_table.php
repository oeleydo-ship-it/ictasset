<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Expand status enum
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assignments MODIFY COLUMN status ENUM('assigned','deployed','returned','overdue','transferred','cancelled') DEFAULT 'assigned'");

        Schema::table('assignments', function (Blueprint $table) {
            // Assignment type
            $table->enum('assignment_type', ['employee', 'location', 'department'])->default('employee')->after('asset_id');

            // Make employee_id nullable (was required)
            $table->foreignId('location_id')->nullable()->after('employee_id')->constrained('locations')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->after('location_id')->constrained('departments')->nullOnDelete();

            // Condition tracking
            $table->string('condition_on_issue', 50)->nullable()->after('expected_return_date');
            $table->string('condition_on_return', 50)->nullable()->after('condition_on_issue');

            // Purpose & acknowledgment
            $table->string('purpose', 255)->nullable()->after('condition_on_return');
            $table->boolean('acknowledged')->default(false)->after('return_notes');
            $table->timestamp('acknowledged_at')->nullable()->after('acknowledged');
            $table->string('acknowledgment_signature', 255)->nullable()->after('acknowledged_at');

            // Transfer tracking
            $table->foreignId('transferred_from_id')->nullable()->after('acknowledgment_signature')->constrained('assignments')->nullOnDelete();
        });

        // Now make employee_id nullable
        \App\Support\CompatibleSchema::nullableUnsignedBigInteger('assignments', 'employee_id');
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropForeign(['department_id']);
            $table->dropForeign(['transferred_from_id']);
            $table->dropColumn([
                'assignment_type', 'location_id', 'department_id',
                'condition_on_issue', 'condition_on_return', 'purpose',
                'acknowledged', 'acknowledged_at', 'acknowledgment_signature',
                'transferred_from_id',
            ]);
        });

        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assignments MODIFY COLUMN employee_id BIGINT UNSIGNED NOT NULL");
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assignments MODIFY COLUMN status ENUM('assigned','returned','overdue') DEFAULT 'assigned'");
    }
};
