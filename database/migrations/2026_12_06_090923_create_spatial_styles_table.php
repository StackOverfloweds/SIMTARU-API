
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_styles', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('layer_id')
                ->constrained('spatial_layers')
                ->cascadeOnDelete();

            $table->string('name', 150);
            $table->string('style_type', 50);

            $table->jsonb('style_config');

            $table->boolean('is_default')->default(false);

            $table->timestampsTz();

            $table->index('layer_id');
            $table->index('style_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_styles');
    }
};
