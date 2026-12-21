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
     * GET /public/gis/datasets/{dataset}/layers
     * Katalog publik hanya menampilkan layer dari dataset imported yang aktif dan terlihat.
     * Filter visibilitas ditetapkan di server agar tidak bergantung pada query boolean browser.
     */
    public function publicIndex(Request $request, SpatialDataset $dataset): JsonResponse
    {
        // 'import_failed' berarti SATU ATAU LEBIH layer gagal diimpor
        // fiturnya — bukan berarti semua layer di dataset ini rusak.
        // Layer yang sukses tetap boleh tampil publik; filter import_status
        // di bawah yang memilah mana yang benar-benar aman ditampilkan.
        abort_unless(in_array($dataset->status, ['imported', 'import_failed'], true), 404, 'Dataset publik tidak ditemukan.');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'geometry_type' => ['nullable', 'string', 'max:50'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filters['is_visible'] = true;
        $filters['is_active'] = true;
        $filters['published_plan_only'] = true;
        $filters['import_status'] = 'imported';

        $layers = $this->layerService->getDatasetLayers($dataset, $filters);
        $layers->through(
            fn (SpatialLayer $layer) => (new SpatialLayerResource($layer))->resolve()
        );

        return response()->json([
            'success' => true,
            'message' => 'Layer publik berhasil ditemukan.',
            'data' => $layers->items(),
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
     * PUT /gis/layers/{layer}
     * Memperbarui metadata dan pengaturan visibilitas layer.
     */
    public function update(Request $request, SpatialLayer $layer): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'is_visible' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($validated === []) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada perubahan layer yang dikirim.',
                'errors' => ['payload' => ['Minimal satu atribut layer harus dikirim.']],
            ], 422);
        }

        $layer->fill($validated);
        $layer->save();
        $layer = $this->layerService->getLayer($layer->fresh());

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan layer berhasil diperbarui.',
            'data' => (new SpatialLayerResource($layer))->resolve(),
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