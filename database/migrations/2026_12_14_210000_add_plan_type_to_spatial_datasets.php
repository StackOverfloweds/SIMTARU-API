<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('spatial_datasets', function (Blueprint $table) {
            $table->string('plan_type', 10)->nullable()->index();
        });

        DB::statement(<<<'SQL'
            UPDATE spatial_datasets
            SET plan_type = CASE
                WHEN upper(coalesce(file_path, '') || ' ' || coalesce(code, '')) ~ '(^|[_-])5RD([_-]|$)' THEN 'rdtr'
                WHEN upper(coalesce(file_path, '') || ' ' || coalesce(code, '')) ~ '(^|[_-])(50KB|25KT|250PR)([_-]|$)' THEN 'rtrw'
                ELSE NULL
            END
            WHERE plan_type IS NULL
        SQL);

        // Backfill current FileGDB layers into draft plans so existing datasets
        // can be managed in the same RTRW/RDTR workflow as future uploads.
        $datasets = DB::table('spatial_datasets')
            ->whereIn('plan_type', ['rtrw', 'rdtr'])
            ->get(['id', 'original_filename', 'created_by', 'plan_type']);

        // Apply the standard renderer to already imported layers as well.
        $styleService = app(\App\Services\GIS\SpatialStandardStyleService::class);
        $existingLayers = DB::table('spatial_layers')
            ->join('spatial_datasets', 'spatial_datasets.id', '=', 'spatial_layers.dataset_id')
            ->leftJoin('spatial_categories', 'spatial_categories.id', '=', 'spatial_layers.category_id')
            ->whereIn('spatial_datasets.plan_type', ['rtrw', 'rdtr'])
            ->get([
                'spatial_layers.id', 'spatial_layers.source_layer_name',
                'spatial_layers.geometry_type', 'spatial_datasets.plan_type',
                'spatial_categories.slug as category_slug',
            ]);

        foreach ($existingLayers as $layer) {
            $fields = DB::table('spatial_layer_fields')
                ->where('layer_id', $layer->id)
                ->get(['name'])
                ->map(fn ($field) => ['name' => $field->name])
                ->all();
            $style = $styleService->forLayer(
                $layer->plan_type,
                $layer->category_slug ?: 'tematik',
                $layer->geometry_type ?: '',
                $fields,
                $layer->source_layer_name ?: ''
            );
            DB::table('spatial_layers')->where('id', $layer->id)->update([
                'style' => json_encode($style),
                'updated_at' => now(),
            ]);
        }

        foreach ($datasets as $dataset) {
            $layers = DB::table('spatial_layers')
                ->join('spatial_categories', 'spatial_categories.id', '=', 'spatial_layers.category_id')
                ->where('spatial_layers.dataset_id', $dataset->id)
                ->whereIn('spatial_categories.slug', ['pola-ruang', 'struktur-ruang', 'kawasan-strategis'])
                ->get([
                    'spatial_layers.id', 'spatial_layers.name',
                    'spatial_categories.id as category_id',
                    'spatial_categories.name as category_name',
                    'spatial_categories.slug',
                    'spatial_categories.plan_types',
                ]);

            foreach ($layers as $layer) {
                $allowed = is_array($layer->plan_types)
                    ? $layer->plan_types
                    : json_decode($layer->plan_types ?? '[]', true);
                if (! in_array($dataset->plan_type, $allowed ?: [], true)) continue;

                $slug = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '-', $layer->name), 0, 48));
                $code = substr('AUTO-'.$dataset->id.'-'.$slug, 0, 100);
                DB::table('spatial_plans')->insertOrIgnore([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'plan_type' => $dataset->plan_type,
                    'name' => $layer->name,
                    'code' => $code,
                    'category' => $layer->category_name,
                    'category_id' => $layer->category_id,
                    'status' => 'draft',
                    'description' => 'Dibuat otomatis dari dataset FileGDB yang telah tersedia.',
                    'source' => $dataset->original_filename ?: 'FileGDB',
                    'dataset_id' => $dataset->id,
                    'layer_id' => $layer->id,
                    'created_by' => $dataset->created_by,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('spatial_datasets', function (Blueprint $table) {
            $table->dropIndex(['plan_type']);
            $table->dropColumn('plan_type');
        });
    }
};
