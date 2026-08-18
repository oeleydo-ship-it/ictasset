<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Expand status enum
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE maintenance_records MODIFY COLUMN status ENUM('scheduled','pending','ongoing','completed','cancelled','on_hold') DEFAULT 'scheduled'");

        Schema::table('maintenance_records', function (Blueprint $table) {
            // Title
            $table->string('title', 255)->nullable()->after('asset_id');

            // Rename 'type' concept — we keep the column but expand its values via model constants
            // maintenance_type is tracked in the existing 'type' column

            // New fields
            $table->text('issue_reported')->nullable()->after('description');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium')->after('issue_reported');
            $table->string('technician', 255)->nullable()->after('service_provider');

            // Warranty
            $table->boolean('warranty_claim')->default(false)->after('cost');
            $table->string('claim_number', 100)->nullable()->after('warranty_claim');

            // Dates
            $table->date('due_date')->nullable()->after('start_date');
            $table->date('completion_date')->nullable()->after('due_date');
            $table->decimal('downtime_hours', 8, 2)->nullable()->after('completion_date');

            // Status tracking
            $table->string('previous_asset_status', 50)->nullable()->after('status');
            $table->text('result')->nullable()->after('previous_asset_status');
            $table->text('parts_replaced')->nullable()->after('result');

            // Attachment
            $table->string('attachment', 500)->nullable()->after('notes');
        });

        // Rename end_date to keep backward compat — we'll use completion_date going forward
        // Keep end_date as-is for backward compatibility
    }

    public function down(): void
    {
        Schema::table('maintenance_records', function (Blueprint $table) {
            $table->dropColumn([
                'title', 'issue_reported', 'priority', 'technician',
                'warranty_claim', 'claim_number',
                'due_date', 'completion_date', 'downtime_hours',
                'previous_asset_status', 'result', 'parts_replaced',
                'attachment',
            ]);
        });

        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE maintenance_records MODIFY COLUMN status ENUM('pending','ongoing','completed') DEFAULT 'pending'");
    }
};
