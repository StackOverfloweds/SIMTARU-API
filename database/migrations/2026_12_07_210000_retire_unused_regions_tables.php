<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Fail closed: never delete populated legacy data without an explicit migration plan.
        foreach (['regional_profiles', 'regions'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Cleanup ditolak: tabel {$table} masih berisi data. Backup dan migrasikan data dahulu.");
            }
        }
        // Remove dependent table first, then parent.
        Schema::dropIfExists('regional_profiles');
        Schema::dropIfExists('regions');
    }
    public function down(): void {
        throw new RuntimeException('Rollback otomatis tidak tersedia untuk tabel legacy Region. Restore dari backup bila diperlukan.');
    }
};
