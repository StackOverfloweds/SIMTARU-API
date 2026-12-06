<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spatial_domain_values', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('domain_id')
                ->constrained('spatial_domains')
                ->cascadeOnDelete();

            // JSONB mempertahankan tipe kode sumber:
            // integer, string, dan tipe lainnya.
            $table->jsonb('code');

            $table->text('label');

            $table->integer('sort_order')->default(0);

            $table->jsonb('metadata')->nullable();

            $table->timestampsTz();

            $table->unique(
                ['domain_id', 'code'],
                'spatial_domain_values_domain_code_unique'
            );

            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spatial_domain_values');
    }
};
