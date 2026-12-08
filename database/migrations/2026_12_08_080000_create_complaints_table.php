<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('display_name', 30);
            $table->text('message');
            $table->string('status', 20)->default('published');
            $table->boolean('is_hidden')->default(false);
            $table->foreignUuid('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('moderation_note')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
            $table->index(['status', 'is_hidden', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('complaints'); }
};
