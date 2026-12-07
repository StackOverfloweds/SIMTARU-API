<?php

namespace App\Http\Controllers\Api\V1\News;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Resources\News\NewsResource;
use App\Models\News;
use App\Models\NewsCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PublicNewsController extends Controller
{
    private function publishedNewsBaseQuery(): Builder
    {
        return News::query()
            ->where('status', 'published')
            ->where('is_enabled', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = $this->publishedNewsBaseQuery()
            ->with(['category', 'author'])
            ->orderByDesc('published_at');

        if ($request->filled('category')) {
            $categorySlug = $request->query('category');
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                  ->orWhere('content', 'ilike', "%{$search}%");
            });
        }

        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        return NewsResource::collection(
            $query->paginate($perPage)->withQueryString()
        );
    }

    public function show(string $slug): JsonResponse
    {
        $news = $this->publishedNewsBaseQuery()
            ->with(['category', 'author'])
            ->where('slug', $slug)
            ->first();

        if (!$news) {
            return ApiResponse::notFound('Berita tidak ditemukan.');
        }

        return ApiResponse::success('Detail berita.', new NewsResource($news));
    }

    public function categories(): JsonResponse
    {
        $categoryIds = $this->publishedNewsBaseQuery()
            ->whereNotNull('category_id')
            ->distinct()
            ->pluck('category_id');

        $categories = NewsCategory::query()
            ->whereIn('id', $categoryIds)
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'description']);

        return ApiResponse::success('Kategori berita publik.', $categories);
    }
}