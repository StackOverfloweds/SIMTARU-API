<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spatial_categories', function (Blueprint $table) {
            $table->json('plan_types')->default('[]')->after('description');
        });

        Schema::table('spatial_plans', function (Blueprint $table) {
            $table->foreignUuid('category_id')->nullable()->after('category')
                ->constrained('spatial_categories')->nullOnDelete();
            $table->index('category_id');
        });

        $definitions = [
            'struktur-ruang' => ['Struktur Ruang', 'Komponen struktur ruang pada RTRW dan RDTR.', ['rtrw', 'rdtr']],
            'pola-ruang' => ['Pola Ruang', 'Komponen pola ruang pada RTRW dan RDTR.', ['rtrw', 'rdtr']],
            'kawasan-strategis' => ['Kawasan Strategis', 'Kawasan strategis pada RTRW.', ['rtrw']],
            'peraturan-zonasi' => ['Peraturan Zonasi', 'Ketentuan pemanfaatan ruang dan peraturan zonasi RDTR.', ['rdtr']],
            'wilayah-perencanaan' => ['Wilayah Perencanaan', 'Wilayah perencanaan pada RDTR.', ['rdtr']],
            'zona' => ['Zona', 'Klasifikasi zona pada RDTR.', ['rdtr']],
            'subzona' => ['Subzona', 'Klasifikasi subzona pada RDTR.', ['rdtr']],
            'blok' => ['Blok', 'Pembagian blok perencanaan pada RDTR.', ['rdtr']],
            'ketentuan' => ['Ketentuan', 'Ketentuan pemanfaatan ruang pada RDTR.', ['rdtr']],
            'tematik' => ['Tematik', 'Layer data tematik pendukung tata ruang.', ['rtrw', 'rdtr']],
            'topologi' => ['Topologi', 'Layer hasil pemeriksaan dan validasi topologi geometri.', []],
        ];

        foreach ($definitions as $slug => [$name, $description, $types]) {
            $category = DB::table('spatial_categories')->where('slug', $slug)->first();
            if ($category) {
                DB::table('spatial_categories')->where('id', $category->id)->update([
                    'plan_types' => json_encode($types),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('spatial_categories')->insert([
                    'id' => (string) Str::uuid(),
                    'parent_id' => null,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'plan_types' => json_encode($types),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Link legacy plan category labels to the new master category without
        // removing the legacy text column used by older API consumers.
        $categoryIds = DB::table('spatial_categories')->pluck('id', 'name');
        foreach (DB::table('spatial_plans')->whereNull('category_id')->get(['id', 'category']) as $plan) {
            $categoryId = $categoryIds[$plan->category] ?? null;
            if ($categoryId) {
                DB::table('spatial_plans')->where('id', $plan->id)->update(['category_id' => $categoryId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('spatial_plans', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->dropIndex(['category_id']);
            $table->dropColumn('category_id');
        });

        Schema::table('spatial_categories', function (Blueprint $table) {
            $table->dropColumn('plan_types');
        });
    }
};
