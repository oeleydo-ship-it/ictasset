<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Expand status enum
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN status ENUM('draft','in_stock','available','assigned','reserved','maintenance','in_repair','retired','disposed','lost','stolen') DEFAULT 'available'");

        // Expand condition enum
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN `condition` ENUM('new','excellent','good','fair','poor','damaged') DEFAULT 'good'");

        // Expand depreciation_rate precision
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN depreciation_rate DECIMAL(8,2) NULL DEFAULT NULL");

        Schema::table('assets', function (Blueprint $table) {
            // Description
            $table->text('description')->nullable()->after('name');

            // Identifiers
            $table->string('service_tag')->nullable()->after('serial_number');
            $table->string('barcode')->nullable()->after('service_tag');
            $table->string('qr_code')->nullable()->after('barcode');

            // Classification
            $table->string('asset_type')->nullable()->after('image');
            $table->enum('ownership_type', ['owned', 'leased', 'rented'])->default('owned')->after('asset_type');
            $table->enum('criticality_level', ['low', 'medium', 'high'])->default('medium')->after('ownership_type');

            // Assignment tracking on the asset itself
            $table->foreignId('employee_id')->nullable()->after('condition')->constrained('employees')->nullOnDelete();
            $table->dateTime('assigned_at')->nullable()->after('employee_id');
            $table->date('expected_return_date')->nullable()->after('assigned_at');
            $table->dateTime('last_returned_at')->nullable()->after('expected_return_date');

            // Purchase & Warranty extras
            $table->date('delivery_date')->nullable()->after('purchase_cost');
            $table->string('invoice_number')->nullable()->after('delivery_date');
            $table->string('po_number')->nullable()->after('invoice_number');
            $table->string('warranty_type')->nullable()->after('warranty_end');

            // Depreciation & Finance
            $table->string('depreciation_method')->nullable()->after('depreciation_rate');
            $table->date('depreciation_start_date')->nullable()->after('depreciation_method');
            $table->unsignedSmallInteger('useful_life_years')->nullable()->after('depreciation_start_date');
            $table->decimal('salvage_value', 12, 2)->nullable()->after('useful_life_years');
            $table->decimal('current_book_value', 12, 2)->nullable()->after('salvage_value');
            $table->string('cost_center')->nullable()->after('current_book_value');

            // Technical Specs
            $table->string('operating_system')->nullable()->after('cost_center');
            $table->string('os_version')->nullable()->after('operating_system');
            $table->string('processor')->nullable()->after('os_version');
            $table->string('ram')->nullable()->after('processor');
            $table->string('storage_capacity')->nullable()->after('ram');
            $table->string('graphics')->nullable()->after('storage_capacity');
            $table->string('hostname')->nullable()->after('graphics');
            $table->string('ip_address')->nullable()->after('hostname');
            $table->string('mac_address')->nullable()->after('ip_address');
            $table->string('bios_version')->nullable()->after('mac_address');

            // Security & Compliance
            $table->boolean('encrypted')->default(false)->after('bios_version');
            $table->boolean('antivirus_installed')->default(false)->after('encrypted');
            $table->boolean('domain_joined')->default(false)->after('antivirus_installed');
            $table->boolean('mdm_enrolled')->default(false)->after('domain_joined');
            $table->string('compliance_status')->nullable()->after('mdm_enrolled');

            // Maintenance scheduling
            $table->string('maintenance_schedule')->nullable()->after('compliance_status');
            $table->date('last_maintenance_date')->nullable()->after('maintenance_schedule');
            $table->date('next_maintenance_date')->nullable()->after('last_maintenance_date');
            $table->foreignId('maintenance_vendor_id')->nullable()->after('next_maintenance_date')->constrained('suppliers')->nullOnDelete();

            // Audit tracking
            $table->date('last_audit_date')->nullable()->after('maintenance_vendor_id');
            $table->string('audit_status')->nullable()->after('last_audit_date');
            $table->foreignId('verified_by')->nullable()->after('audit_status')->constrained('users')->nullOnDelete();
            $table->text('audit_notes')->nullable()->after('verified_by');

            // Lifecycle
            $table->dateTime('retired_at')->nullable()->after('notes');
            $table->dateTime('disposed_at')->nullable()->after('retired_at');
            $table->text('disposal_reason')->nullable()->after('disposed_at');

            // Tracking
            $table->foreignId('created_by')->nullable()->after('disposal_reason')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();

            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropForeign(['maintenance_vendor_id']);
            $table->dropForeign(['verified_by']);
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);

            $table->dropColumn([
                'description', 'service_tag', 'barcode', 'qr_code',
                'asset_type', 'ownership_type', 'criticality_level',
                'employee_id', 'assigned_at', 'expected_return_date', 'last_returned_at',
                'delivery_date', 'invoice_number', 'po_number', 'warranty_type',
                'depreciation_method', 'depreciation_start_date', 'useful_life_years',
                'salvage_value', 'current_book_value', 'cost_center',
                'operating_system', 'os_version', 'processor', 'ram',
                'storage_capacity', 'graphics', 'hostname', 'ip_address',
                'mac_address', 'bios_version',
                'encrypted', 'antivirus_installed', 'domain_joined', 'mdm_enrolled',
                'compliance_status',
                'maintenance_schedule', 'last_maintenance_date', 'next_maintenance_date',
                'maintenance_vendor_id',
                'last_audit_date', 'audit_status', 'verified_by', 'audit_notes',
                'retired_at', 'disposed_at', 'disposal_reason',
                'created_by', 'updated_by', 'deleted_at',
            ]);
        });

        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN status ENUM('available','assigned','maintenance','lost','disposed','retired') DEFAULT 'available'");
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN `condition` ENUM('new','good','fair','damaged') DEFAULT 'new'");
        \App\Support\CompatibleSchema::mysqlStatement("ALTER TABLE assets MODIFY COLUMN depreciation_rate DECIMAL(5,2) NULL DEFAULT NULL");
    }
};
