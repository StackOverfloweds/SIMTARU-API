
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_layers', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('dataset_id')
                ->constrained('spatial_datasets')
                ->cascadeOnDelete();

            $table->foreignUuid('category_id')
                ->nullable()
                ->constrained('spatial_categories')
                ->nullOnDelete();

            $table->string('name', 200);
            $table->string('slug', 200);
            $table->text('description')->nullable();

            $table->string('layer_type', 30);
            $table->string('geometry_type', 50)->nullable();

            $table->integer('srid')->default(4326);

            $table->jsonb('style')->nullable();

            $table->boolean('is_visible')->default(true);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestampsTz();

            $table->unique(['dataset_id', 'slug']);

            $table->index('category_id');
            $table->index('layer_type');
            $table->index('geometry_type');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_layers');
    }
};
