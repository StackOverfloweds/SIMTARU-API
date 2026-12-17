<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('gallery_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('category_id')->constrained('gallery_categories')->restrictOnDelete();
            $table->string('type', 10); // photo | video
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->date('documented_at')->nullable();
            $table->string('media_path', 1024);
            $table->string('thumbnail_path', 1024)->nullable();
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['type', 'status', 'category_id']);
            $table->index(['status', 'sort_order']);
        });
    }
    public function down(): void { Schema::dropIfExists('gallery_media'); }
};
