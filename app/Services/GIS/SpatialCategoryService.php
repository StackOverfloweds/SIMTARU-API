<?php

namespace App\Services\GIS;

use App\Models\SpatialCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class SpatialCategoryService
{
    public function getCategories(array $filters = []): LengthAwarePaginator
    {
        $query = SpatialCategory::query()
            ->with('parent:id,name,slug')
            ->withCount(['children', 'layers'])
            ->withCount(['layers as active_layers_count' => fn (Builder $q) => $q->where('is_active', true)])
            ->orderBy('name');

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(fn (Builder $q) => $q
                ->where('name', 'ILIKE', "%{$search}%")
                ->orWhere('slug', 'ILIKE', "%{$search}%"));
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('parent_id', $filters)) {
            if ($filters['parent_id'] === null) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $filters['parent_id']);
            }
        }

        return $query->paginate($filters['per_page'] ?? 20)->withQueryString();
    }

    public function getCategory(SpatialCategory $category): SpatialCategory
    {
        return $category->load([
            'parent:id,name,slug',
            'children' => fn (Builder $q) => $q->orderBy('name'),
        ])->loadCount(['children', 'layers']);
    }
}
