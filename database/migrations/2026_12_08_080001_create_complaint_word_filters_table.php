<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('complaint_word_filters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('word', 80)->unique();
            $table->string('normalized_word', 100)->index();
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
    }
    public function down(): void { Schema::dropIfExists('complaint_word_filters'); }
};
