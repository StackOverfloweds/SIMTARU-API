<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialStyleResource;
use App\Models\SpatialLayer;
use App\Models\SpatialStyle;
use App\Services\GIS\SpatialStyleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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


    public function store(Request $request, SpatialLayer $layer): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'style_type' => ['required', Rule::in(['point', 'line', 'polygon', 'mixed'])],
            'style_config' => ['required', 'array'],
            'style_config.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'style_config.fillColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'style_config.weight' => ['nullable', 'numeric', 'min:0.5', 'max:20'],
            'style_config.fillOpacity' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'style_config.radius' => ['nullable', 'numeric', 'min:1', 'max:30'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $style = DB::transaction(function () use ($layer, $validated) {
            if (($validated['is_default'] ?? false) === true) {
                $layer->styles()->update(['is_default' => false]);
            }
            return $layer->styles()->create($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Style layer berhasil dibuat.',
            'data' => (new SpatialStyleResource($style))->resolve(),
        ], 201);
    }

    public function update(Request $request, SpatialLayer $layer, SpatialStyle $style): JsonResponse
    {
        abort_unless($style->layer_id === $layer->id, 404);
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'style_type' => ['sometimes', Rule::in(['point', 'line', 'polygon', 'mixed'])],
            'style_config' => ['sometimes', 'required', 'array'],
            'style_config.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'style_config.fillColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'style_config.weight' => ['nullable', 'numeric', 'min:0.5', 'max:20'],
            'style_config.fillOpacity' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'style_config.radius' => ['nullable', 'numeric', 'min:1', 'max:30'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($layer, $style, $validated) {
            if (($validated['is_default'] ?? false) === true) {
                $layer->styles()->where('id', '!=', $style->id)->update(['is_default' => false]);
            }
            $style->update($validated);
        });

        return response()->json([
            'success' => true,
            'message' => 'Style layer berhasil diperbarui.',
            'data' => (new SpatialStyleResource($style->fresh()))->resolve(),
        ]);
    }

    public function destroy(SpatialLayer $layer, SpatialStyle $style): JsonResponse
    {
        abort_unless($style->layer_id === $layer->id, 404);
        $style->delete();
        return response()->json(['success' => true, 'message' => 'Style layer berhasil dihapus.']);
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
