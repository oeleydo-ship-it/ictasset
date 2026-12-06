<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedSmallInteger('trial_days')->default(14)->change();
            $table->unsignedInteger('max_employees')->nullable();
            $table->unsignedInteger('max_locations')->nullable();
            $table->unsignedInteger('max_licenses')->nullable();
            $table->unsignedInteger('max_accessories')->nullable();
            $table->unsignedInteger('max_consumables')->nullable();
            $table->unsignedInteger('max_components')->nullable();
            $table->unsignedInteger('max_storage_mb')->nullable();
            $table->unsignedSmallInteger('grace_period_days')->default(7);
            $table->json('feature_flags')->nullable();
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->unsignedInteger('max_employees')->nullable();
            $table->unsignedInteger('max_locations')->nullable();
            $table->unsignedInteger('max_licenses')->nullable();
            $table->unsignedInteger('max_accessories')->nullable();
            $table->unsignedInteger('max_consumables')->nullable();
            $table->unsignedInteger('max_components')->nullable();
            $table->unsignedInteger('max_storage_mb')->nullable();
            $table->json('feature_overrides')->nullable();
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('max_uses_per_workspace')->nullable();
            $table->decimal('min_amount', 12, 2)->nullable();
            $table->json('applicable_plan_ids')->nullable();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->timestamp('redeemed_at');
            $table->timestamps();

            $table->unique(['coupon_id', 'invoice_id']);
            $table->index(['coupon_id', 'workspace_id']);
        });

        Schema::create('workspace_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            $table->string('email');
            $table->string('role', 50)->default('employee');
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_invitations');
        Schema::dropIfExists('coupon_redemptions');

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['max_uses_per_workspace', 'min_amount', 'applicable_plan_ids']);
        });

        Schema::table('workspaces', function (Blueprint $table) {
            $table->dropColumn([
                'max_employees',
                'max_locations',
                'max_licenses',
                'max_accessories',
                'max_consumables',
                'max_components',
                'max_storage_mb',
                'feature_overrides',
            ]);
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedTinyInteger('trial_days')->default(14)->change();
            $table->dropColumn([
                'max_employees',
                'max_locations',
                'max_licenses',
                'max_accessories',
                'max_consumables',
                'max_components',
                'max_storage_mb',
                'grace_period_days',
                'feature_flags',
            ]);
        });
    }
};
