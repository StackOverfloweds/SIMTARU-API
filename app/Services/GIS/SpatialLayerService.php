<?php

namespace App\Services\GIS;

use App\Models\SpatialDataset;
use App\Models\SpatialLayer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SpatialLayerService
{
    /**
     * Daftar layer milik dataset.
     */
    public function getDatasetLayers(
        SpatialDataset $dataset,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $dataset->layers()
            ->with('category')
            ->withCount('features')
            ->withCount('fields')
            ->orderBy('sort_order')
            ->orderBy('name');

        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($builder) use ($search) {
                $builder
                    ->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('slug', 'ILIKE', "%{$search}%")
                    ->orWhere(
                        'source_layer_name',
                        'ILIKE',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['published_plan_only'])) {
            $query->whereExists(function ($subquery) {
                $subquery->selectRaw('1')
                    ->from('spatial_plans')
                    ->whereColumn('spatial_plans.layer_id', 'spatial_layers.id')
                    ->where('spatial_plans.status', 'published');
            });
        }

        foreach ([
            'layer_type',
            'geometry_type',
            'import_status',
        ] as $column) {
            if (!empty($filters[$column])) {
                $query->where($column, $filters[$column]);
            }
        }

        foreach (['is_visible', 'is_active'] as $column) {
            if (array_key_exists($column, $filters)) {
                $query->where(
                    $column,
                    $filters[$column]
                );
            }
        }

        return $query->paginate(
            $filters['per_page'] ?? 20
        )->withQueryString();
    }

    /**
     * Detail layer.
     */
    public function getLayer(SpatialLayer $layer): SpatialLayer
    {
        return $layer->load([
            'dataset:id,name,code,status',
            'category',
        ])->loadCount([
            'features',
            'fields',
        ]);
    }

    /**
     * Daftar field beserta domain.
     */
    public function getLayerFields(
        SpatialLayer $layer,
        int $perPage = 50
    ): LengthAwarePaginator {
        return $layer->fields()
            ->with([
                'domain.values' => fn ($query) => $query
                    ->orderBy('sort_order'),
            ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Statistik aktual dari spatial_features.
     */
    public function getStatistics(SpatialLayer $layer): array
    {
        $featureQuery = DB::table('spatial_features')
            ->where('layer_id', $layer->id);

        $actualCount = (clone $featureQuery)->count();

        $geometryTypes = (clone $featureQuery)
            ->whereNotNull('geom')
            ->selectRaw('
                ST_GeometryType(geom) AS geometry_type,
                COUNT(*) AS total
            ')
            ->groupByRaw('ST_GeometryType(geom)')
            ->orderByRaw('ST_GeometryType(geom)')
            ->get()
            ->map(fn ($row) => [
                'geometry_type' => $row->geometry_type,
                'count' => (int) $row->total,
            ])
            ->values();

        $extent = (clone $featureQuery)
            ->whereNotNull('geom')
            ->selectRaw('ST_Extent(geom) AS extent')
            ->value('extent');

        return [
            'layer_id' => $layer->id,
            'layer_name' => $layer->name,

            'geometry_type' => $layer->geometry_type,
            'srid' => $layer->srid,
            'source_srid' => $layer->source_srid,

            'metadata_feature_count' => (int) $layer->feature_count,
            'actual_feature_count' => (int) $actualCount,

            'count_difference' => (
                (int) $actualCount - (int) $layer->feature_count
            ),

            'geometry_types' => $geometryTypes,
            'extent' => $extent,

            'import_status' => $layer->import_status,
        ];
    }
}