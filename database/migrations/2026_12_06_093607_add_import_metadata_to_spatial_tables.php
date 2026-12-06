
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spatial_datasets', function (Blueprint $table) {
            $table->string('original_filename', 255)->nullable();
            $table->text('file_path')->nullable();
            $table->bigInteger('file_size')->nullable();
            $table->timestampTz('imported_at')->nullable();
            $table->text('error_message')->nullable();
        });

        Schema::table('spatial_layers', function (Blueprint $table) {
            $table->string('source_layer_name', 255)->nullable();
            $table->bigInteger('feature_count')->default(0);
            $table->integer('source_srid')->nullable();
            $table->string('import_status', 30)
                ->default('pending');
            $table->text('error_message')->nullable();

            $table->index('import_status');
        });

        Schema::table('spatial_features', function (Blueprint $table) {
            $table->string('source_fid', 150)->nullable();

            // FID diharapkan unik dalam satu layer,
            // tetapi belum dipaksakan UNIQUE sebelum validasi sumber.
            $table->index(
                ['layer_id', 'source_fid'],
                'spatial_features_layer_source_fid_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('spatial_features', function (Blueprint $table) {
            $table->dropIndex(
                'spatial_features_layer_source_fid_idx'
            );

            $table->dropColumn('source_fid');
        });

        Schema::table('spatial_layers', function (Blueprint $table) {
            $table->dropIndex(['import_status']);

            $table->dropColumn([
                'source_layer_name',
                'feature_count',
                'source_srid',
                'import_status',
                'error_message',
            ]);
        });

        Schema::table('spatial_datasets', function (Blueprint $table) {
            $table->dropColumn([
                'original_filename',
                'file_path',
                'file_size',
                'imported_at',
                'error_message',
            ]);
        });
    }
};
