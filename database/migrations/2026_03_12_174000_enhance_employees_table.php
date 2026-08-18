<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Name parts (keep existing `name` for backward compat)
            $table->string('first_name')->nullable()->after('employee_code');
            $table->string('middle_name')->nullable()->after('first_name');
            $table->string('last_name')->nullable()->after('middle_name');

            // Additional contact
            $table->string('work_email')->nullable()->after('email');
            $table->string('alternate_phone', 50)->nullable()->after('phone');

            // Profile
            $table->string('photo')->nullable()->after('alternate_phone');
            $table->string('job_title')->nullable()->after('designation');

            // Org relationships
            $table->foreignId('manager_id')->nullable()->after('location_id')
                ->constrained('employees')->nullOnDelete();
            $table->foreignId('team_id')->nullable()->after('manager_id')
                ->constrained('teams')->nullOnDelete();

            // Employment
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'intern'])
                ->default('full_time')->after('team_id');
            $table->enum('status', ['active', 'inactive', 'on_leave', 'resigned', 'terminated'])
                ->default('active')->after('employment_type');
            $table->date('end_date')->nullable()->after('joining_date');

            // Address
            $table->string('address')->nullable()->after('end_date');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('state', 100)->nullable()->after('city');
            $table->string('country', 100)->nullable()->after('state');
            $table->string('postal_code', 20)->nullable()->after('country');

            // Emergency contact
            $table->string('emergency_contact_name')->nullable()->after('postal_code');
            $table->string('emergency_contact_phone', 50)->nullable()->after('emergency_contact_name');

            // Notes
            $table->text('notes')->nullable()->after('emergency_contact_phone');

            // Soft deletes
            $table->softDeletes();

            // Indexes
            $table->index('status');
            $table->index('employment_type');
            $table->index('team_id');
        });

        // Backfill status from is_active
        DB::table('employees')->where('is_active', true)->update(['status' => 'active']);
        DB::table('employees')->where('is_active', false)->update(['status' => 'inactive']);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['manager_id']);
            $table->dropForeign(['team_id']);
            $table->dropIndex(['status']);
            $table->dropIndex(['employment_type']);
            $table->dropIndex(['team_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'first_name', 'middle_name', 'last_name',
                'work_email', 'alternate_phone', 'photo', 'job_title',
                'manager_id', 'team_id', 'employment_type', 'status',
                'end_date', 'address', 'city', 'state', 'country', 'postal_code',
                'emergency_contact_name', 'emergency_contact_phone', 'notes',
            ]);
        });
    }
};
