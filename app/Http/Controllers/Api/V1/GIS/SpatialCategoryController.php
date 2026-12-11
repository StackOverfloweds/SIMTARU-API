<?php

namespace App\Http\Controllers\Api\V1\GIS;

use App\Http\Controllers\Controller;
use App\Http\Resources\GIS\SpatialCategoryResource;
use App\Models\SpatialCategory;
use App\Services\GIS\SpatialCategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpatialCategoryController extends Controller
{
    public function __construct(private readonly SpatialCategoryService $categoryService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
            'plan_type' => ['nullable', Rule::in(['rtrw', 'rdtr'])],
            'parent_id' => ['sometimes', 'nullable', 'uuid', 'exists:spatial_categories,id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $filters['is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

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

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validatedData($request);
        $category = $this->categoryService->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori spasial berhasil dibuat.',
            'data' => (new SpatialCategoryResource($this->categoryService->getCategory($category)))->resolve(),
        ], 201);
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

    public function update(Request $request, SpatialCategory $category): JsonResponse
    {
        $validated = $this->validatedData($request, $category);
        $category = $this->categoryService->update($category, $validated);

        return response()->json([
            'success' => true,
            'message' => 'Kategori spasial berhasil diperbarui.',
            'data' => (new SpatialCategoryResource($this->categoryService->getCategory($category)))->resolve(),
        ]);
    }

    public function destroy(SpatialCategory $category): JsonResponse
    {
        $category->loadCount(['children', 'layers', 'plans']);
        if ($category->children_count || $category->layers_count || $category->plans_count) {
            return response()->json([
                'success' => false,
                'message' => 'Kategori tidak dapat dihapus karena masih digunakan oleh subkategori, layer, atau data rencana. Nonaktifkan kategori jika tidak lagi digunakan.',
            ], 409);
        }

        $category->delete();
        return response()->json(['success' => true, 'message' => 'Kategori spasial berhasil dihapus.']);
    }

    private function validatedData(Request $request, ?SpatialCategory $category = null): array
    {
        $validated = $request->validate([
            'name' => [$category ? 'sometimes' : 'required', 'string', 'max:150'],
            'slug' => ['sometimes', 'nullable', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'parent_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('spatial_categories', 'id')],
            'plan_types' => ['sometimes', 'array'],
            'plan_types.*' => ['string', Rule::in(['rtrw', 'rdtr'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (!$category && !array_key_exists('plan_types', $validated)) {
            $validated['plan_types'] = [];
        }
        if (isset($validated['parent_id']) && $category && $validated['parent_id'] === $category->id) {
            abort(422, 'Kategori tidak dapat menjadi induk bagi dirinya sendiri.');
        }
        if ($category && array_key_exists('plan_types', $validated)) {
            $usedPlanTypes = $category->plans()->distinct()->pluck('plan_type')->all();
            foreach ($usedPlanTypes as $usedType) {
                if (!in_array($usedType, $validated['plan_types'], true)) {
                    abort(422, 'Cakupan kategori tidak dapat dihapus karena masih digunakan oleh data ' . strtoupper($usedType) . '.');
                }
            }
        }

        if (isset($validated['parent_id'])) {
            $parent = SpatialCategory::query()->findOrFail($validated['parent_id']);
            if (!$parent->is_active) {
                abort(422, 'Kategori induk harus dalam kondisi aktif.');
            }
            if ($category) {
                $ancestor = $parent;
                while ($ancestor) {
                    if ($ancestor->id === $category->id) {
                        abort(422, 'Struktur kategori tidak boleh membentuk siklus.');
                    }
                    $ancestor = $ancestor->parent;
                }
            }
        }

        return $validated;
    }
}
