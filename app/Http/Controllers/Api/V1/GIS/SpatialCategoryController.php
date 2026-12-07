<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialCategoryResource;
use App\Models\SpatialCategory;
use App\Services\GIS\SpatialCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpatialCategoryController extends Controller
{
    public function __construct(private readonly SpatialCategoryService $categoryService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'parent_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $categories = $this->categoryService->getCategories($filters);
        $categories->through(fn (SpatialCategory $category) => (new SpatialCategoryResource($category))->resolve());

        return response()->json([
            'success' => true,
            'message' => 'Data kategori berhasil ditemukan.',
            'data' => $categories->items(),
            'meta' => ['pagination' => [
                'current_page' => $categories->currentPage(),
                'per_page' => $categories->perPage(),
                'total' => $categories->total(),
                'last_page' => $categories->lastPage(),
                'from' => $categories->firstItem(),
                'to' => $categories->lastItem(),
            ]],
        ]);
    }

    public function show(SpatialCategory $category): JsonResponse
    {
        $category = $this->categoryService->getCategory($category);

        return response()->json([
            'success' => true,
            'message' => 'Detail kategori berhasil ditemukan.',
            'data' => (new SpatialCategoryResource($category))->resolve(),
            'meta' => null,
        ]);
    }
}
