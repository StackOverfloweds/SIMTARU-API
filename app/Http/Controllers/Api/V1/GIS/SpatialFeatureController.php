<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialFeatureResource;
use App\Models\SpatialLayer;
use Illuminate\Support\Facades\DB;
use App\Services\GIS\SpatialFeatureService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SpatialFeatureController extends Controller
{
    public function __construct(
        private readonly SpatialFeatureService $featureService
    ) {}

    /**
     * GET /gis/layers/{layer}/features
     */
    public function index(Request $request, SpatialLayer $layer)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'property_key' => ['nullable', 'string', 'max:255'],
            'property_value' => ['nullable'],
            'bbox' => ['nullable', 'string'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $this->validatePropertyFilter($validated);

        $filters = $this->buildFilters($validated);

        $features = $this->featureService->getFeatures(
            $layer,
            $filters
        );

        $features->through(
            fn ($feature) =>
                (new SpatialFeatureResource($feature))->resolve()
        );

        return response()->json([
            'success' => true,
            'message' => 'Data features berhasil ditemukan.',
            'data' => $features->items(),
            'meta' => [
                'layer' => [
                    'id' => $layer->id,
                    'name' => $layer->name,
                ],
                'pagination' => [
                    'current_page' => $features->currentPage(),
                    'per_page' => $features->perPage(),
                    'total' => $features->total(),
                    'last_page' => $features->lastPage(),
                ],
            ],
        ]);
    }

    /**
     * GET /gis/layers/{layer}/features/{feature}
     */
    public function show(
        SpatialLayer $layer,
        string $feature
    ) {
        $item = $this->featureService->getFeature(
            $layer,
            $feature
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail feature berhasil ditemukan.',
            'data' => (new SpatialFeatureResource($item))->resolve(),
        ]);
    }

    /**
     * GET /gis/layers/{layer}/features/geojson
     */
    public function geojson(Request $request, SpatialLayer $layer)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'property_key' => ['nullable', 'string', 'max:255'],
            'property_value' => ['nullable'],
            'bbox' => ['nullable', 'string'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5000'],
        ]);

        // This action is shared by the public route (routes/api.php, no auth)
        // and the admin route (permission:gis.features.view). The
        // active/visible/published restriction only makes sense for the
        // former — an authenticated admin reviewing a Draft/Review plan
        // must be able to preview its geometry before publishing it.
        if (! $request->user('api')) {
            // Public GeoJSON must only expose active/visible, successfully
            // imported layers, published either through a public plan or a
            // published thematic-data record. Checked on the LAYER's own
            // import_status, not the dataset-wide status — one other layer
            // failing feature import must not hide this one if it succeeded.
            abort_unless(
                $layer->is_active && $layer->is_visible && $layer->import_status === 'imported',
                404,
                'Layer publik tidak ditemukan.'
            );

            $isPublishedPlanLayer = DB::table('spatial_plans')
                ->where('layer_id', $layer->id)
                ->where('status', 'published')
                ->exists();

            $isPublishedThematicLayer = DB::table('spatial_thematic_data')
                ->where('layer_id', $layer->id)
                ->where('status', 'published')
                ->exists();

            abort_unless($isPublishedPlanLayer || $isPublishedThematicLayer, 404, 'Layer publik tidak ditemukan.');
        }

        $this->validatePropertyFilter($validated);

        $filters = $this->buildFilters($validated);

        $limit = $validated['limit'] ?? 1000;

        $features = $this->featureService->getGeoJsonFeatures(
            $layer,
            $filters,
            $limit
        );

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features->map(fn ($feature) => [
                'type' => 'Feature',
                'id' => $feature->id,
                'geometry' => $feature->geometry_geojson
                    ? json_decode(
                        $feature->geometry_geojson,
                        true,
                        512,
                        JSON_THROW_ON_ERROR
                    )
                    : null,
                'properties' => [
                    'feature_code' => $feature->feature_code,
                    'source_fid' => $feature->source_fid,
                    'name' => $feature->name,
                    ...($feature->properties ?? []),
                ],
            ])->values(),
            'meta' => [
                'layer_id' => $layer->id,
                'layer_name' => $layer->name,
                'returned' => $features->count(),
                'limit' => $limit,
            ],
        ]);
    }

    /**
     * GET /gis/layers/{layer}/features/count
     */
    public function count(Request $request, SpatialLayer $layer)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'property_key' => ['nullable', 'string', 'max:255'],
            'property_value' => ['nullable'],
            'bbox' => ['nullable', 'string'],
        ]);

        $this->validatePropertyFilter($validated);

        $filters = $this->buildFilters($validated);

        $total = $this->featureService->getFeatureCount(
            $layer,
            $filters
        );

        return response()->json([
            'success' => true,
            'message' => 'Jumlah feature berhasil dihitung.',
            'data' => [
                'layer_id' => $layer->id,
                'layer_name' => $layer->name,
                'total_features' => $total,
            ],
        ]);
    }

    /**
     * Susun filter untuk service.
     */
    private function buildFilters(array $validated): array
    {
        $filters = $validated;

        if (! empty($validated['bbox'])) {
            $parts = explode(',', $validated['bbox']);

            if (count($parts) !== 4) {
                throw ValidationException::withMessages([
                    'bbox' => [
                        'BBOX harus berformat minLongitude,minLatitude,maxLongitude,maxLatitude.',
                    ],
                ]);
            }

            if (! collect($parts)->every(
                fn ($value) => is_numeric(trim($value))
            )) {
                throw ValidationException::withMessages([
                    'bbox' => ['Semua nilai BBOX harus berupa angka.'],
                ]);
            }

            $bbox = array_map('floatval', $parts);

            [$minX, $minY, $maxX, $maxY] = $bbox;

            if (
                $minX < -180 || $maxX > 180 ||
                $minY < -90 || $maxY > 90 ||
                $minX >= $maxX ||
                $minY >= $maxY
            ) {
                throw ValidationException::withMessages([
                    'bbox' => ['Rentang koordinat BBOX tidak valid.'],
                ]);
            }

            $filters['bbox'] = $bbox;
        }

        unset($filters['page']);

        return $filters;
    }

    /**
     * Validasi filter atribut.
     */
    private function validatePropertyFilter(array $validated): void
    {
        if (
            array_key_exists('property_key', $validated) &&
            ! array_key_exists('property_value', $validated)
        ) {
            throw ValidationException::withMessages([
                'property_value' => [
                    'property_value wajib diisi jika property_key digunakan.',
                ],
            ]);
        }

        if (
            array_key_exists('property_value', $validated) &&
            ! array_key_exists('property_key', $validated)
        ) {
            throw ValidationException::withMessages([
                'property_key' => [
                    'property_key wajib diisi jika property_value digunakan.',
                ],
            ]);
        }
    }
}
