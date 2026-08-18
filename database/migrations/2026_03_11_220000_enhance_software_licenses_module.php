<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // --- Enhance software_licenses table ---
        Schema::table('software_licenses', function (Blueprint $table) {
            $table->string('publisher')->nullable()->after('category_id');
            $table->string('edition')->nullable()->after('version');
            $table->enum('license_type', ['perpetual','subscription','trial','annual','monthly','volume','oem','enterprise'])->default('perpetual')->after('edition');
            $table->enum('assignment_type', ['per_user','per_device','concurrent','site_license'])->default('per_user')->after('license_type');
            $table->enum('billing_cycle', ['monthly','quarterly','yearly','one_time'])->nullable()->after('assignment_type');

            // Rename seats -> total_seats
            $table->renameColumn('seats', 'total_seats');
        });

        Schema::table('software_licenses', function (Blueprint $table) {
            $table->integer('used_seats')->default(0)->after('total_seats');
            $table->integer('reserved_seats')->default(0)->after('used_seats');
            $table->integer('revoked_seats')->default(0)->after('reserved_seats');

            $table->enum('status', ['active','expired','expiring_soon','inactive','suspended','exhausted','overused'])->default('active')->after('revoked_seats');
            $table->enum('compliance_status', ['compliant','underutilized','fully_utilized','overutilized','expired'])->default('compliant')->after('status');

            $table->date('activation_date')->nullable()->after('purchase_date');
            $table->date('renewal_due_date')->nullable()->after('expiry_date');
            $table->date('contract_start_date')->nullable()->after('renewal_due_date');
            $table->date('contract_end_date')->nullable()->after('contract_start_date');
            $table->integer('grace_period_days')->default(0)->after('contract_end_date');
            $table->boolean('auto_renew')->default(false)->after('grace_period_days');
            $table->decimal('renewal_cost', 12, 2)->nullable()->after('auto_renew');

            $table->string('currency', 10)->nullable()->after('cost');
            $table->string('reseller')->nullable()->after('supplier_id');
            $table->string('purchase_order_number')->nullable()->after('reseller');
            $table->string('invoice_number')->nullable()->after('purchase_order_number');
            $table->string('contract_number')->nullable()->after('invoice_number');
            $table->string('platform')->nullable()->after('contract_number');
            $table->string('deployment_method')->nullable()->after('platform');

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        // --- Software License Keys ---
        Schema::create('software_license_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('software_license_id')->constrained('software_licenses')->cascadeOnDelete();
            $table->string('key_label')->nullable();
            $table->text('license_key');
            $table->integer('seat_count')->default(1);
            $table->integer('used_count')->default(0);
            $table->date('expiry_date')->nullable();
            $table->enum('status', ['active','inactive','expired','revoked'])->default('active');
            $table->boolean('is_primary')->default(false);
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        // Migrate legacy license_key into new table
        $licenses = \DB::table('software_licenses')->whereNotNull('license_key')->where('license_key', '!=', '')->get();
        foreach ($licenses as $lic) {
            \DB::table('software_license_keys')->insert([
                'software_license_id' => $lic->id,
                'key_label'           => 'Primary Key',
                'license_key'         => $lic->license_key,
                'seat_count'          => $lic->total_seats,
                'is_primary'          => true,
                'status'              => 'active',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        // --- Software License Assignments (new) ---
        Schema::create('software_license_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('software_license_id')->constrained('software_licenses')->cascadeOnDelete();
            $table->foreignId('software_license_key_id')->nullable()->constrained('software_license_keys')->nullOnDelete();
            $table->enum('assignment_target_type', ['user','employee','asset','department','location']);
            $table->unsignedBigInteger('assignment_target_id');
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('assigned_at');
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->datetime('revoked_at')->nullable();
            $table->enum('status', ['assigned','revoked','expired','inactive'])->default('assigned');
            $table->integer('seat_count')->default(1);
            $table->string('device_name')->nullable();
            $table->string('hostname')->nullable();
            $table->string('installation_path')->nullable();
            $table->string('version_installed')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['assignment_target_type', 'assignment_target_id'], 'sla_target_index');
        });

        // Migrate old license_assignments into new table
        $oldAssignments = \DB::table('license_assignments')->get();
        foreach ($oldAssignments as $old) {
            \DB::table('software_license_assignments')->insert([
                'software_license_id'     => $old->software_license_id,
                'assignment_target_type'  => 'employee',
                'assignment_target_id'    => $old->employee_id,
                'assigned_at'             => $old->assigned_date,
                'revoked_at'              => $old->revoked_date,
                'status'                  => $old->revoked_date ? 'revoked' : 'assigned',
                'seat_count'              => 1,
                'created_at'              => $old->created_at,
                'updated_at'              => $old->updated_at,
            ]);
        }

        // --- Software License Renewals ---
        Schema::create('software_license_renewals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('software_license_id')->constrained('software_licenses')->cascadeOnDelete();
            $table->date('renewal_date');
            $table->date('previous_expiry_date')->nullable();
            $table->date('new_expiry_date')->nullable();
            $table->decimal('renewal_cost', 12, 2)->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
            $table->string('invoice_number')->nullable();
            $table->string('purchase_order_number')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // --- Software License Audits ---
        Schema::create('software_license_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('software_license_id')->constrained('software_licenses')->cascadeOnDelete();
            $table->date('audit_date');
            $table->foreignId('audited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->integer('detected_usage')->default(0);
            $table->integer('licensed_seats')->default(0);
            $table->string('compliance_status')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('software_license_audits');
        Schema::dropIfExists('software_license_renewals');
        Schema::dropIfExists('software_license_assignments');
        Schema::dropIfExists('software_license_keys');

        Schema::table('software_licenses', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['updated_by']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'publisher','edition','license_type','assignment_type','billing_cycle',
                'used_seats','reserved_seats','revoked_seats','status','compliance_status',
                'activation_date','renewal_due_date','contract_start_date','contract_end_date',
                'grace_period_days','auto_renew','renewal_cost','currency','reseller',
                'purchase_order_number','invoice_number','contract_number','platform',
                'deployment_method','created_by','updated_by',
            ]);
        });

        Schema::table('software_licenses', function (Blueprint $table) {
            $table->renameColumn('total_seats', 'seats');
        });
    }
};
