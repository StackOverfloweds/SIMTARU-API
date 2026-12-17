<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('permit_applications', function (Blueprint $table) {
            $table->string('contact_email', 255)->nullable();
            $table->string('identity_document_path', 1024)->nullable();
            $table->string('identity_document_name', 255)->nullable();
            $table->jsonb('supporting_document_paths')->nullable();
            $table->jsonb('supporting_document_names')->nullable();

            $table->decimal('coordinate_x', 12, 8)->nullable()->change();
            $table->decimal('coordinate_y', 12, 8)->nullable()->change();
            $table->string('coordinate_system', 30)->nullable()->change();
            $table->string('shp_archive_path', 1024)->nullable()->change();
            $table->string('original_filename', 255)->nullable()->change();
            $table->unsignedBigInteger('file_size')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('permit_applications', function (Blueprint $table) {
            $table->dropColumn([
                'contact_email',
                'identity_document_path',
                'identity_document_name',
                'supporting_document_paths',
                'supporting_document_names',
            ]);
        });
    }
};
