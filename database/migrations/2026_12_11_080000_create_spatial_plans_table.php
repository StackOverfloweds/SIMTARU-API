<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('plan_type', 10); // rtrw | rdtr
            $table->string('name', 200);
            $table->string('code', 100);
            $table->string('category', 100);
            $table->string('area', 200)->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('period', 50)->nullable();
            $table->text('description')->nullable();
            $table->string('source', 255)->nullable();
            $table->foreignUuid('dataset_id')->nullable()->constrained('spatial_datasets')->nullOnDelete();
            $table->foreignUuid('layer_id')->nullable()->constrained('spatial_layers')->nullOnDelete();
            $table->foreignUuid('document_id')->nullable()->constrained('documents')->nullOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();

            $table->unique(['plan_type', 'code']);
            $table->index(['plan_type', 'category']);
            $table->index(['plan_type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_plans');
    }
};
