<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('update_logs', function (Blueprint $table) {
            $table->id();
            $table->string('version');
            $table->string('previous_version')->nullable();
            $table->string('type')->default('patch'); // major, minor, patch, hotfix
            $table->string('source')->default('upload'); // upload, remote, manual
            $table->string('file_name')->nullable();
            $table->text('description')->nullable();
            $table->text('changelog')->nullable();
            $table->boolean('migrations_run')->default(false);
            $table->integer('files_updated')->default(0);
            $table->string('status')->default('pending'); // pending, applying, completed, failed, rolled_back
            $table->text('error_message')->nullable();
            $table->string('backup_path')->nullable();
            $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->index('version');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_logs');
    }
};
