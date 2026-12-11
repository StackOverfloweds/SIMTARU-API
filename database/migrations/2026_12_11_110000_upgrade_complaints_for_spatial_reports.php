<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->string('type', 30)->default('comment')->after('display_name')->index();
            $table->string('reference_number', 40)->nullable()->unique();
            $table->string('category', 100)->nullable();
            $table->string('location_label', 255)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('handling_status', 30)->nullable()->index();
            $table->string('tracking_code_hash', 255)->nullable();
        });

        Schema::create('complaint_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->string('storage_disk', 50)->default('local');
            $table->string('storage_path', 500);
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->timestampsTz();
            $table->index('complaint_id');
        });

        Schema::create('complaint_status_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $table->string('previous_status', 30)->nullable();
            $table->string('current_status', 30);
            $table->text('notes')->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
            $table->index(['complaint_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_status_histories');
        Schema::dropIfExists('complaint_attachments');
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropUnique(['reference_number']);
            $table->dropIndex(['type']);
            $table->dropIndex(['handling_status']);
            $table->dropColumn([
                'type', 'reference_number', 'category', 'location_label',
                'latitude', 'longitude', 'handling_status', 'tracking_code_hash',
            ]);
        });
    }
};
