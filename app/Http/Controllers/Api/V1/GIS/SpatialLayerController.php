<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialLayerFieldResource;
use App\Http\Resources\GIS\SpatialLayerResource;
use App\Models\SpatialDataset;
use App\Models\SpatialLayer;
use App\Services\GIS\SpatialLayerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class SpatialLayerController extends Controller
{
    public function __construct(
        private readonly SpatialLayerService $layerService
    ) {}

    /**
     * GET /gis/datasets/{dataset}/layers
     */
    public function index(
        Request $request,
        SpatialDataset $dataset
    ): JsonResponse {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],

            'layer_type' => [
                'nullable',
                'in:thematic,topology',
            ],

            'geometry_type' => [
                'nullable',
                'string',
                'max:50',
            ],

            'import_status' => [
                'nullable',
                'string',
                'max:30',
            ],

            'is_visible' => [
                'nullable',
                'boolean',
            ],

            'is_active' => [
                'nullable',
                'boolean',
            ],

            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $layers = $this->layerService->getDatasetLayers(
            $dataset,
            $filters
        );

        $layers->through(
            fn (SpatialLayer $layer) =>
                (new SpatialLayerResource($layer))->resolve()
        );
        
        $data = $layers->items();

        return response()->json([
            'success' => true,
            'message' => 'Data layer berhasil ditemukan.',
            'data' => $data,
            'meta' => [
                'dataset' => [
                    'id' => $dataset->id,
                    'name' => $dataset->name,
                    'code' => $dataset->code,
                ],
                'pagination' => [
                    'current_page' => $layers->currentPage(),
                    'per_page' => $layers->perPage(),
                    'total' => $layers->total(),
                    'last_page' => $layers->lastPage(),
                    'from' => $layers->firstItem(),
                    'to' => $layers->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * GET /gis/layers/{layer}
     */
    public function show(SpatialLayer $layer): JsonResponse
    {
        $layer = $this->layerService->getLayer($layer);

        return response()->json([
            'success' => true,
            'message' => 'Detail layer berhasil ditemukan.',
            'data' => [
                'layer' => (new SpatialLayerResource($layer))->resolve(),

                'dataset' => [
                    'id' => $layer->dataset->id,
                    'name' => $layer->dataset->name,
                    'code' => $layer->dataset->code,
                    'status' => $layer->dataset->status,
                ],
            ],
            'meta' => null,
        ]);
    }

    /**
     * GET /gis/layers/{layer}/fields
     */
    public function fields(
        Request $request,
        SpatialLayer $layer
    ): JsonResponse {
        $validated = $request->validate([
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:200',
            ],

            'page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $fields = $this->layerService->getLayerFields(
            $layer,
            $validated['per_page'] ?? 50
        );

        $fields->through(
            fn ($field) =>
                (new SpatialLayerFieldResource($field))->resolve()
        );
        
        $data = $fields->items();

        return response()->json([
            'success' => true,
            'message' => 'Struktur field layer berhasil ditemukan.',
            'data' => $data,
            'meta' => [
                'layer' => [
                    'id' => $layer->id,
                    'name' => $layer->name,
                ],
                'pagination' => [
                    'current_page' => $fields->currentPage(),
                    'per_page' => $fields->perPage(),
                    'total' => $fields->total(),
                    'last_page' => $fields->lastPage(),
                    'from' => $fields->firstItem(),
                    'to' => $fields->lastItem(),
                ],
            ],
        ]);
    }

    /**
     * GET /gis/layers/{layer}/statistics
     */
    public function statistics(SpatialLayer $layer): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Statistik layer berhasil ditemukan.',
            'data' => $this->layerService->getStatistics($layer),
            'meta' => null,
        ]);
    }
}