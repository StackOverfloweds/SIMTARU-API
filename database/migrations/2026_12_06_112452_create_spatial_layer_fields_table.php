<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_layer_fields', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('layer_id')
                ->constrained('spatial_layers')
                ->cascadeOnDelete();

            $table->foreignUuid('domain_id')
                ->nullable()
                ->constrained('spatial_domains')
                ->nullOnDelete();

            $table->string('name', 150);
            $table->string('alias', 255)->nullable();

            $table->string('data_type', 50);

            $table->integer('width')->nullable();
            $table->integer('precision')->nullable();

            $table->boolean('is_nullable')->default(true);
            $table->boolean('is_unique')->default(false);

            $table->text('default_value')->nullable();

            $table->integer('sort_order')->default(0);

            $table->jsonb('metadata')->nullable();

            $table->timestampsTz();

            $table->unique(
                ['layer_id', 'name'],
                'spatial_layer_fields_layer_name_unique'
            );

            $table->index('domain_id');
            $table->index('data_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_layer_fields');
    }
};
