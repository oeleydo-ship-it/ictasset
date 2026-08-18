<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('update_releases', function (Blueprint $table) {
            $table->id();
            $table->string('product')->default('ictasset');
            $table->string('version');
            $table->string('channel')->default('stable');
            $table->string('type')->default('patch');
            $table->string('description')->nullable();
            $table->longText('changelog')->nullable();
            $table->string('min_php_version')->default('8.2');
            $table->string('file_disk')->default('public');
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 64);
            $table->longText('signature');
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['product', 'channel', 'version']);
            $table->index(['product', 'channel', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('update_releases');
    }
};
