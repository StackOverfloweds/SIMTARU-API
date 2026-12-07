<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_domains', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('dataset_id')
                ->constrained('spatial_datasets')
                ->cascadeOnDelete();

            $table->string('name', 150);
            $table->text('description')->nullable();

            $table->string('domain_type', 30);
            $table->string('field_type', 50)->nullable();

            $table->string('split_policy', 50)->nullable();
            $table->string('merge_policy', 50)->nullable();

            $table->jsonb('metadata')->nullable();

            $table->timestampsTz();

            $table->unique(
                ['dataset_id', 'name'],
                'spatial_domains_dataset_name_unique'
            );

            $table->index('domain_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_domains');
    }
};
