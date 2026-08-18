<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ── Enhance software_licenses: add key-derived summary fields ──
        Schema::table('software_licenses', function (Blueprint $table) {
            $table->date('next_key_expiry_date')->nullable()->after('contract_end_date');
            $table->integer('active_keys_count')->default(0)->after('next_key_expiry_date');
            $table->integer('expiring_soon_keys_count')->default(0)->after('active_keys_count');
            $table->integer('expired_keys_count')->default(0)->after('expiring_soon_keys_count');
            $table->boolean('partially_expired')->default(false)->after('expired_keys_count');
        });

        // ── Enhance software_license_keys ──
        Schema::table('software_license_keys', function (Blueprint $table) {
            $table->date('activation_date')->nullable()->after('expiry_date');
            $table->date('renewal_due_date')->nullable()->after('activation_date');
            $table->boolean('is_overridden_expiry')->default(false)->after('renewal_due_date');
            $table->integer('grace_period_days')->nullable()->after('is_overridden_expiry');
            $table->boolean('auto_renew')->nullable()->after('grace_period_days');
            $table->datetime('last_checked_at')->nullable()->after('auto_renew');
        });

        // Update status enum on keys to include expiring_soon and suspended
        // We'll handle this via application logic since SQLite/MySQL enum alteration is tricky
        // The model will accept: active, expiring_soon, expired, suspended, inactive

        // ── Enhance software_license_renewals: support key-level renewals ──
        Schema::table('software_license_renewals', function (Blueprint $table) {
            $table->foreignId('software_license_key_id')->nullable()->after('software_license_id')
                  ->constrained('software_license_keys')->nullOnDelete();
            $table->string('renewal_type')->default('parent_license')->after('software_license_key_id');
            $table->date('previous_renewal_due_date')->nullable()->after('previous_expiry_date');
            $table->date('new_renewal_due_date')->nullable()->after('new_expiry_date');
            $table->string('key_update_strategy')->nullable()->after('renewal_type');
        });

        // ── Enhance software_license_assignments: add returned status support ──
        Schema::table('software_license_assignments', function (Blueprint $table) {
            $table->datetime('unassigned_at')->nullable()->after('revoked_at');
        });
    }

    public function down(): void
    {
        Schema::table('software_license_assignments', function (Blueprint $table) {
            $table->dropColumn('unassigned_at');
        });

        Schema::table('software_license_renewals', function (Blueprint $table) {
            $table->dropForeign(['software_license_key_id']);
            $table->dropColumn(['software_license_key_id', 'renewal_type', 'previous_renewal_due_date', 'new_renewal_due_date', 'key_update_strategy']);
        });

        Schema::table('software_license_keys', function (Blueprint $table) {
            $table->dropColumn(['activation_date', 'renewal_due_date', 'is_overridden_expiry', 'grace_period_days', 'auto_renew', 'last_checked_at']);
        });

        Schema::table('software_licenses', function (Blueprint $table) {
            $table->dropColumn(['next_key_expiry_date', 'active_keys_count', 'expiring_soon_keys_count', 'expired_keys_count', 'partially_expired']);
        });
    }
};
