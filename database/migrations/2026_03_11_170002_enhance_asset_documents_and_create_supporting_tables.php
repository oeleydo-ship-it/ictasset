<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Enhance asset_documents
        Schema::table('asset_documents', function (Blueprint $table) {
            $table->text('description')->nullable()->after('type');
            $table->unsignedBigInteger('file_size')->nullable()->after('description');
            $table->foreignId('uploaded_by')->nullable()->after('file_size')->constrained('users')->nullOnDelete();
        });

        // Asset audits (physical inventory checks)
        Schema::create('asset_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->date('audit_date');
            $table->enum('audit_status', ['verified', 'missing', 'damaged', 'relocated', 'pending'])->default('pending');
            $table->foreignId('audited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('condition_found')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Asset transfers
        Schema::create('asset_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('from_location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('to_location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('from_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('to_department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('from_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('to_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('transfer_date');
            $table->string('reason')->nullable();
            $table->foreignId('transferred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'in_transit', 'completed', 'cancelled'])->default('completed');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });

        // Asset-Accessory pivot
        Schema::create('asset_accessories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('accessory_id')->constrained('accessories')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->date('linked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['asset_id', 'accessory_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_accessories');
        Schema::dropIfExists('asset_transfers');
        Schema::dropIfExists('asset_audits');

        Schema::table('asset_documents', function (Blueprint $table) {
            $table->dropForeign(['uploaded_by']);
            $table->dropColumn(['description', 'file_size', 'uploaded_by']);
        });
    }
};
