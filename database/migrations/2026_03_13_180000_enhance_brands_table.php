<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->string('code')->nullable()->after('name');
            $table->string('logo')->nullable()->after('code');
            $table->string('support_website')->nullable()->after('website');
            $table->string('support_email')->nullable()->after('support_website');
            $table->string('support_phone')->nullable()->after('support_email');
            $table->string('country')->nullable()->after('support_phone');
            $table->unsignedInteger('default_warranty_months')->nullable()->after('country');
            $table->text('notes')->nullable()->after('description');
            $table->foreignId('created_by')->nullable()->after('notes')->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->softDeletes()->after('updated_at');
        });

        // Convert is_active boolean to status enum
        // First add the status column
        Schema::table('brands', function (Blueprint $table) {
            $table->enum('status', ['active', 'inactive', 'archived'])->default('active')->after('notes');
        });

        // Migrate existing data
        DB::table('brands')->where('is_active', true)->update(['status' => 'active']);
        DB::table('brands')->where('is_active', false)->update(['status' => 'inactive']);

        // Add indexes
        Schema::table('brands', function (Blueprint $table) {
            $table->index('status');
            $table->index('country');
        });
    }

    public function down(): void
    {
        Schema::table('brands', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['country']);
            $table->dropColumn([
                'code', 'logo', 'support_website', 'support_email', 'support_phone',
                'country', 'default_warranty_months', 'notes', 'status',
                'created_by', 'updated_by', 'deleted_at',
            ]);
        });
    }
};
