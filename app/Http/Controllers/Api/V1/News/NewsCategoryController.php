<?php

namespace App\Http\Controllers\Api\V1\News;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\News\StoreNewsCategoryRequest;
use App\Http\Requests\Api\V1\News\UpdateNewsCategoryRequest;
use App\Http\Resources\News\NewsCategoryResource;
use App\Models\NewsCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

class NewsCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = NewsCategory::query()
            ->withCount('news')
            ->orderBy('name');

        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "\%{$search}%")
                  ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        $perPage = min(max((int)$request->query('per_page', 15), 1), 100);

        return NewsCategoryResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function store(StoreNewsCategoryRequest $request): JsonResponse
    {
        $data =$request->validated();
        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : Str::slug($data['name']);

        if (NewsCategory::where('slug', $data['slug'])->exists()) {
            return ApiResponse::error('Slug kategori sudah digunakan.', null, 422);
        }

        $category = NewsCategory::create($data);

        return ApiResponse::success(
            'Kategori berita berhasil dibuat.',
            new NewsCategoryResource($category),
            201
        );
    }

    public function show(NewsCategory $category): JsonResponse
    {
        return ApiResponse::success(
            'Detail kategori berita.',
            new NewsCategoryResource($category->loadCount('news'))
        );
    }

    public function update(UpdateNewsCategoryRequest $request, NewsCategory$category): JsonResponse
    {
        $data =$request->validated();

        if (array_key_exists('slug', $data) && blank($data['slug'])) {$data['slug'] = Str::slug($data['name'] ?? $category->name);
        }

        if (isset($data['slug'])) {
            $slugExists = NewsCategory::where('slug',$data['slug'])
                ->where('id', '!=', $category->id)
                ->exists();

            if ($slugExists) {
                return ApiResponse::error('Slug kategori sudah digunakan.', null, 422);
            }
        }

        $category->update($data);

        return ApiResponse::success(
            'Kategori berita berhasil diperbarui.',
            new NewsCategoryResource($category->refresh())
        );
    }

    public function destroy(NewsCategory $category): JsonResponse
    {
        if ($category->news()->exists()) {
            return ApiResponse::error('Kategori masih digunakan oleh berita.', null, 409);
        }

        $category->delete();

        return ApiResponse::success('Kategori berita berhasil dihapus.');
    }
}