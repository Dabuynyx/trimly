<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_backups', function (Blueprint $table) {
            $table->id();
            $table->string('filename');
            $table->string('disk')->default('local');
            $table->string('file_path');
            $table->string('type')->default('database_dump'); // database_dump, safety_snapshot
            $table->string('driver')->default('pgsql');
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('status')->default('completed'); // completed, failed, in_progress, restored
            $table->string('checksum_sha256', 64)->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_restored_at')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'status']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_backups');
    }
};
