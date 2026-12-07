
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_datasets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('name', 200);
            $table->string('code', 100)->unique();
            $table->string('source')->nullable();
            $table->string('format', 50)->nullable();

            $table->integer('source_srid')->default(4326);

            $table->string('status', 30)->default('pending');

            $table->jsonb('metadata')->nullable();

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestampsTz();

            $table->index('status');
            $table->index('source_srid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_datasets');
    }
};
