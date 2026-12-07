<?php

namespace Database\Seeders;

use App\Models\SpatialCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SpatialCategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $categories = [
                [
                    'name' => 'Tematik',
                    'slug' => 'tematik',
                    'description' => 'Data tematik Rencana Detail Tata Ruang Kawasan Perkotaan Muara Lawa 2024.',
                ],
                [
                    'name' => 'Topologi',
                    'slug' => 'topologi',
                    'description' => 'Data validasi topologi geometri RDTR Kawasan Perkotaan Muara Lawa 2024.',
                ],
            ];

            foreach ($categories as $category) {
                SpatialCategory::updateOrCreate(
                    ['slug' => $category['slug']],
                    [
                        'name' => $category['name'],
                        'description' => $category['description'],
                        'parent_id' => null,
                        'is_active' => true,
                    ]
                );
            }

            $thematic = SpatialCategory::where('slug', 'tematik')->firstOrFail();
            $topology = SpatialCategory::where('slug', 'topologi')->firstOrFail();

            DB::table('spatial_layers')
                ->where('layer_type', 'thematic')
                ->update(['category_id' => $thematic->id]);

            DB::table('spatial_layers')
                ->where('layer_type', 'topology')
                ->update(['category_id' => $topology->id]);
        });
    }
}
