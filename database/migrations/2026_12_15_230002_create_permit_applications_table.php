<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permit_applications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference_code', 40)->unique();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('application_type', 20)->default('shp');
            $table->string('business_name', 200);
            $table->string('applicant_name', 200);
            $table->string('phone', 40);
            $table->text('business_address');
            $table->jsonb('answers')->nullable();
            $table->decimal('coordinate_x', 12, 8);
            $table->decimal('coordinate_y', 12, 8);
            $table->string('coordinate_system', 30)->default('EPSG:4326');
            $table->string('shp_archive_path', 1024);
            $table->string('original_filename', 255);
            $table->unsignedBigInteger('file_size');
            $table->string('status', 30)->default('submitted');
            $table->text('admin_note')->nullable();
            $table->foreignUuid('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestampsTz();
            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        DB::statement("ALTER TABLE permit_applications ADD COLUMN location_geom geometry(Point, 4326)");
        DB::statement("CREATE INDEX permit_applications_location_geom_gist ON permit_applications USING GIST (location_geom)");
    }

    public function down(): void
    {
        Schema::dropIfExists('permit_applications');
    }
};
