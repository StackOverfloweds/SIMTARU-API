<?php

namespace App\Services\GIS;

use App\Models\SpatialCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SpatialCategoryService
{
    public function getCategories(array $filters = []): LengthAwarePaginator
    {
        $query = SpatialCategory::query()
            ->with('parent:id,name,slug')
            ->withCount(['children', 'layers', 'plans'])
            ->withCount(['layers as active_layers_count' => fn (Builder $q) => $q->where('is_active', true)])
            ->orderBy('name');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn (Builder $q) => $q
                ->where('name', 'ILIKE', "%{$search}%")
                ->orWhere('slug', 'ILIKE', "%{$search}%"));
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('parent_id', $filters)) {
            $filters['parent_id'] === null
                ? $query->whereNull('parent_id')
                : $query->where('parent_id', $filters['parent_id']);
        }

        if (!empty($filters['plan_type'])) {
            $query->whereJsonContains('plan_types', $filters['plan_type']);
        }

        return $query->paginate($filters['per_page'] ?? 50)->withQueryString();
    }

    public function getCategory(SpatialCategory $category): SpatialCategory
    {
        return $category->load([
            'parent:id,name,slug',
            'children' => fn ($relation) => $relation->orderBy('name'),
        ])->loadCount(['children', 'layers', 'plans']);
    }

    public function create(array $data): SpatialCategory
    {
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name']);
        return SpatialCategory::create($data);
    }

    public function update(SpatialCategory $category, array $data): SpatialCategory
    {
        if (array_key_exists('slug', $data) || array_key_exists('name', $data)) {
            $data['slug'] = $this->uniqueSlug($data['slug'] ?? $data['name'] ?? $category->slug, $category);
        }

        $category->update($data);
        return $category->fresh();
    }

    private function uniqueSlug(string $value, ?SpatialCategory $ignore = null): string
    {
        $base = Str::slug($value) ?: 'kategori-spasial';
        $slug = $base;
        $suffix = 2;

        while (SpatialCategory::query()->where('slug', $slug)
            ->when($ignore, fn (Builder $q) => $q->where('id', '<>', $ignore->getKey()))
            ->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}
