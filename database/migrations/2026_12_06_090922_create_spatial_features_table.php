
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_features', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('layer_id')
                ->constrained('spatial_layers')
                ->cascadeOnDelete();

            $table->string('feature_code', 150)->nullable();
            $table->string('name', 255)->nullable();

            $table->jsonb('properties')->nullable();

            $table->timestampsTz();

            $table->index('layer_id');
            $table->index('feature_code');
        });

        DB::statement("
            ALTER TABLE spatial_features
            ADD COLUMN geom geometry(Geometry, 4326)
        ");

        DB::statement("
            CREATE INDEX spatial_features_geom_gist
            ON spatial_features
            USING GIST (geom)
        ");
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_features');
    }
};
