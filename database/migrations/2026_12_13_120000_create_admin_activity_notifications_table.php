<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('admin_activity_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name', 160)->nullable();
            $table->string('module', 80);
            $table->string('action', 20);
            $table->string('title', 180);
            $table->string('message', 500);
            $table->string('subject_type', 180)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
            $table->index(['created_at', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_activity_notifications');
    }
};
