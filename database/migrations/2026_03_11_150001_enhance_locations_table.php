<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('name');
            $table->enum('location_type', [
                'headquarters','branch','warehouse','office',
                'server_room','store','remote_site',
            ])->default('office')->after('code');
            $table->unsignedBigInteger('parent_id')->nullable()->after('location_type');
            $table->foreign('parent_id')->references('id')->on('locations')->nullOnDelete();

            $table->string('city')->nullable()->after('address');
            $table->string('state')->nullable()->after('city');
            $table->string('country')->nullable()->after('state');
            $table->string('postal_code')->nullable()->after('country');

            $table->string('room')->nullable()->after('floor');
            $table->string('section')->nullable()->after('room');
            $table->string('rack')->nullable()->after('section');
            $table->string('shelf')->nullable()->after('rack');
            $table->string('bin')->nullable()->after('shelf');

            $table->string('contact_person')->nullable()->after('bin');
            $table->string('phone')->nullable()->after('contact_person');
            $table->string('email')->nullable()->after('phone');

            $table->unsignedInteger('capacity')->nullable()->after('email');
            $table->enum('status', ['active','inactive','maintenance'])->default('active')->after('capacity');
            $table->text('notes')->nullable()->after('status');

            // Replace is_active with status-based approach (keep is_active for backward compat)
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn([
                'code','location_type','parent_id',
                'city','state','country','postal_code',
                'room','section','rack','shelf','bin',
                'contact_person','phone','email',
                'capacity','status','notes','deleted_at',
            ]);
        });
    }
};
