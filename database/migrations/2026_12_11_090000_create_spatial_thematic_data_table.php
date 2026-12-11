<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_thematic_data', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 200);
            $table->string('category', 100);
            $table->string('source', 255)->nullable();
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('geometry_type', 50)->nullable();
            $table->string('status', 30)->default('draft');
            $table->text('description')->nullable();
            $table->foreignUuid('dataset_id')->nullable()->constrained('spatial_datasets')->nullOnDelete();
            $table->foreignUuid('layer_id')->nullable()->constrained('spatial_layers')->nullOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['status', 'year']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_thematic_data');
    }
};
