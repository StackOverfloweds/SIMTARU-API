
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // JWT identification
            $table->string('jti', 100)->unique();

            // Store hash, never raw refresh token
            $table->string('refresh_token_hash', 255);

            // Device information
            $table->string('device_name', 150)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            // Token expiration
            $table->timestampTz('access_expires_at');
            $table->timestampTz('refresh_expires_at');

            // Session status
            $table->timestampTz('last_used_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();

            $table->timestampsTz();

            $table->index(['user_id', 'revoked_at']);
            $table->index('refresh_expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sessions');
    }
};
