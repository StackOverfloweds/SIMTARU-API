<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('integration_name', 100);
            $table->string('direction', 20);
            $table->text('endpoint')->nullable();

            $table->string('status', 30);
            $table->string('request_id', 100)->nullable();

            $table->unsignedSmallInteger('response_code')->nullable();
            $table->text('error_message')->nullable();

            $table->timestampTz('created_at')->useCurrent();

            $table->index(['integration_name', 'status']);
            $table->index(['request_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
    }
};