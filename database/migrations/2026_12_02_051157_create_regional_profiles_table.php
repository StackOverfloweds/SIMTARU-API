
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regional_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('region_id')
                ->unique()
                ->constrained('regions')
                ->cascadeOnDelete();

            $table->text('description')->nullable();

            $table->decimal('area_size', 15, 2)->nullable();
            $table->unsignedBigInteger('population')->nullable();

            $table->jsonb('metadata')->nullable();

            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regional_profiles');
    }
};
