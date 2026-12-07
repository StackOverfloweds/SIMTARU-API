<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE spatial_features
            ALTER COLUMN geom
            TYPE geometry(GeometryZ, 4326)
            USING ST_Force3DZ(geom)
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE spatial_features
            ALTER COLUMN geom
            TYPE geometry(Geometry, 4326)
            USING ST_Force2D(geom)
        ");
    }
};
