<?php

namespace App\Services\GIS;

use App\Models\SpatialFeature;
use App\Models\SpatialLayer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SpatialFeatureService
{
    /**
     * Query dasar fitur berdasarkan layer.
     */
    private function query(SpatialLayer $layer): Builder
    {
        return SpatialFeature::query()
            ->where('layer_id', $layer->id)
            ->withGeometry()
            ->select('spatial_features.*')
            ->addSelect(DB::raw(
                'ST_AsGeoJSON(spatial_features.geom, 6, 0) AS geometry_geojson'
            ));
    }

    /**
     * Terapkan filter pencarian dan spasial.
     */
    private function applyFilters(
        Builder $query,
        array $filters
    ): Builder {
        if (! empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function (Builder $builder) use ($search) {
                $builder->where('name', 'ILIKE', "%{$search}%")
                    ->orWhere('feature_code', 'ILIKE', "%{$search}%")
                    ->orWhere('source_fid', 'ILIKE', "%{$search}%")
                    ->orWhereRaw(
                        'properties::text ILIKE ?',
                        ["%{$search}%"]
                    );
            });
        }

        if (
            isset($filters['property_key']) &&
            array_key_exists('property_value', $filters)
        ) {
            $query->whereRaw(
                'properties ->> ? = ?',
                [
                    $filters['property_key'],
                    (string) $filters['property_value'],
                ]
            );
        }

        if (! empty($filters['bbox'])) {
            [$minX, $minY, $maxX, $maxY] = $filters['bbox'];

            $query->whereRaw(
                'ST_Intersects(
                    geom,
                    ST_MakeEnvelope(?, ?, ?, ?, 4326)
                )',
                [$minX, $minY, $maxX, $maxY]
            );
        }

        return $query;
    }

    /**
     * Daftar fitur dengan pagination.
     */
    public function getFeatures(
        SpatialLayer $layer,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $this->query($layer);

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('source_fid')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 20)
            ->withQueryString();
    }

    /**
     * Detail satu fitur dalam layer tertentu.
     */
    public function getFeature(
        SpatialLayer $layer,
        string $featureId
    ): SpatialFeature {
        return $this->query($layer)
            ->where('id', $featureId)
            ->firstOrFail();
    }

    /**
     * Mengambil fitur untuk GeoJSON.
     */
    public function getGeoJsonFeatures(
        SpatialLayer $layer,
        array $filters = [],
        int $limit = 1000
    ): Collection {
        $query = $this->query($layer);

        $this->applyFilters($query, $filters);

        return $query
            ->orderBy('source_fid')
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Menghitung jumlah fitur berdasarkan filter.
     */
    public function getFeatureCount(
        SpatialLayer $layer,
        array $filters = []
    ): int {
        $query = SpatialFeature::query()
            ->where('layer_id', $layer->id)
            ->withGeometry();

        $this->applyFilters($query, $filters);

        return $query->count();
    }
}
