
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable();
        
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('type', 50);
            $table->boolean('is_active')->default(true);
        
            $table->timestampsTz();
        
            $table->unique(['type', 'code']);
            $table->index('parent_id');
            $table->index('name');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};
