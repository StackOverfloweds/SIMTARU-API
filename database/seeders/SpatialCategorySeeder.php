<?php

namespace Database\Seeders;

use App\Models\SpatialCategory;
use App\Models\SpatialLayer;
use App\Models\SpatialPlan;
use App\Services\GIS\SpatialCategoryDefinitions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SpatialCategorySeeder extends Seeder
{
    /**
     * Seed the default spatial taxonomy used by RTRW and RDTR.
     *
     * Categories are created only when their slug does not exist. This keeps
     * administrator-managed names, descriptions, scopes, parent assignments,
     * and active flags intact when this seeder is executed again.
     *
     * The seeded names are application-level classification groups. They are
     * not a replacement for the official zoning codes, map legends, or legal
     * nomenclature contained in an approved RTRW/RDTR document.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $definitions = SpatialCategoryDefinitions::definitions();

            $categories = [];

            foreach ($definitions as $slug => $definition) {
                $parentId = null;
                if (isset($definition['parent'])) {
                    $parentSlug = $definition['parent'];
                    if (!isset($categories[$parentSlug])) {
                        throw new \LogicException("Parent category [{$parentSlug}] must be defined before [{$slug}].");
                    }
                    $parentId = $categories[$parentSlug]->id;
                }

                $categories[$slug] = SpatialCategory::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $definition['name'],
                        'description' => $definition['description'],
                        'plan_types' => $definition['plan_types'],
                        'parent_id' => $parentId,
                        'is_active' => true,
                    ]
                );
            }

            // Assign imported FileGDB layers to their broad classification.
            // Detailed child categories remain available for administrator use
            // and are not guessed from source names unless the mapping is certain.
            if (isset($categories['topologi'])) {
                SpatialLayer::query()
                    ->where('layer_type', 'topology')
                    ->whereNull('category_id')
                    ->update(['category_id' => $categories['topologi']->id]);
            }

            SpatialLayer::query()
                ->where('layer_type', 'thematic')
                ->whereNull('category_id')
                ->orderBy('id')
                ->chunkById(200, function ($layers) use ($categories): void {
                    foreach ($layers as $layer) {
                        $source = strtoupper((string) ($layer->source_layer_name ?: $layer->slug));
                        $category = preg_match('/(?:^|[_-])PR(?:[_-]|$)/', $source)
                            ? $categories['pola-ruang']
                            : (preg_match('/(?:^|[_-])SR(?:[_-]|$)/', $source)
                                ? $categories['struktur-ruang']
                                : $categories['tematik']);

                        $layer->update(['category_id' => $category->id]);
                    }
                });

            // Backfill legacy plans by matching their existing category label.
            // Existing category text and all other plan metadata are preserved.
            SpatialCategory::query()->orderBy('id')->chunkById(200, function ($items): void {
                foreach ($items as $category) {
                    SpatialPlan::query()
                        ->whereNull('category_id')
                        ->where('category', $category->name)
                        ->update(['category_id' => $category->id]);
                }
            });
        });
    }
}
