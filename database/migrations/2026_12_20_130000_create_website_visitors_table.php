<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('website_visitors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->char('visitor_hash', 64)->unique();
            $table->string('last_page', 120)->nullable();
            $table->unsignedBigInteger('visit_count')->default(1);
            $table->timestampTz('first_seen_at')->useCurrent();
            $table->timestampTz('last_seen_at')->useCurrent();
            $table->timestampsTz();
            $table->index('last_seen_at');
        });
    }

    public function down(): void { Schema::dropIfExists('website_visitors'); }
};
