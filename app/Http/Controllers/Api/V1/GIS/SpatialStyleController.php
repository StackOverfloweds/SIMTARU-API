<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialStyleResource;
use App\Models\SpatialLayer;
use App\Models\SpatialStyle;
use App\Services\GIS\SpatialStyleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpatialStyleController extends Controller
{
    public function __construct(private readonly SpatialStyleService $styleService) {}

    public function index(Request $request, SpatialLayer $layer): JsonResponse
    {
        $filters = $request->validate([
            'style_type' => ['nullable', 'string', 'max:50'],
            'is_default' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $styles = $this->styleService->getLayerStyles($layer, $filters);
        $styles->through(fn (SpatialStyle $style) => (new SpatialStyleResource($style))->resolve());

        return response()->json([
            'success' => true,
            'message' => 'Data style layer berhasil ditemukan.',
            'data' => $styles->items(),
            'meta' => [
                'layer' => ['id' => $layer->id, 'name' => $layer->name],
                'pagination' => [
                    'current_page' => $styles->currentPage(),
                    'per_page' => $styles->perPage(),
                    'total' => $styles->total(),
                    'last_page' => $styles->lastPage(),
                    'from' => $styles->firstItem(),
                    'to' => $styles->lastItem(),
                ],
            ],
        ]);
    }

    public function show(SpatialLayer $layer, SpatialStyle $style): JsonResponse
    {
        $style = $this->styleService->getLayerStyle($layer, $style);

        return response()->json([
            'success' => true,
            'message' => 'Detail style berhasil ditemukan.',
            'data' => (new SpatialStyleResource($style))->resolve(),
            'meta' => null,
        ]);
    }
}
