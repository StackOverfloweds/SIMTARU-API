<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = [
            'pola-ruang' => ['Pola Ruang', 'Layer rencana pola ruang dari dataset RTRW/RDTR.'],
            'struktur-ruang' => ['Struktur Ruang', 'Layer rencana struktur ruang dari dataset RTRW/RDTR.'],
            'tematik' => ['Tematik', 'Layer data tematik pendukung tata ruang.'],
            'topologi' => ['Topologi', 'Layer hasil pemeriksaan dan validasi topologi geometri.'],
        ];

        $ids = [];
        foreach ($definitions as $slug => [$name, $description]) {
            $existing = DB::table('spatial_categories')->where('slug', $slug)->first();
            if ($existing) {
                $ids[$slug] = $existing->id;
                DB::table('spatial_categories')->where('id', $existing->id)->update([
                    'name' => $name,
                    'description' => $description,
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
            } else {
                $id = (string) Str::uuid();
                DB::table('spatial_categories')->insert([
                    'id' => $id,
                    'parent_id' => null,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $description,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $ids[$slug] = $id;
            }
        }

        DB::table('spatial_layers')->where('layer_type', 'topology')->update([
            'category_id' => $ids['topologi'],
            'updated_at' => now(),
        ]);

        $layers = DB::table('spatial_layers')->where('layer_type', 'thematic')->get([
            'id', 'slug', 'source_layer_name', 'category_id',
        ]);

        foreach ($layers as $layer) {
            $source = strtoupper((string) ($layer->source_layer_name ?: $layer->slug));
            $categoryId = preg_match('/(?:^|[_-])PR(?:[_-]|$)/', $source)
                ? $ids['pola-ruang']
                : (preg_match('/(?:^|[_-])SR(?:[_-]|$)/', $source)
                    ? $ids['struktur-ruang']
                    : $ids['tematik']);

            DB::table('spatial_layers')->where('id', $layer->id)->update([
                'category_id' => $categoryId,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Keep category rows and assignments to avoid detaching layers that may
        // have been imported or manually maintained after this migration.
    }
};
