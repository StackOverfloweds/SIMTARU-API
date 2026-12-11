<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialCategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'plan_types' => $this->plan_types ?? [],
            'is_active' => $this->is_active,
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'name' => $this->parent->name,
                'slug' => $this->parent->slug,
            ] : null),
            'children' => $this->whenLoaded('children', fn () => $this->children->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'is_active' => $category->is_active,
            ])->values()),
            'children_count' => $this->when(isset($this->children_count), (int) $this->children_count),
            'layers_count' => $this->when(isset($this->layers_count), (int) $this->layers_count),
            'plans_count' => $this->when(isset($this->plans_count), (int) $this->plans_count),
            'active_layers_count' => $this->when(isset($this->active_layers_count), (int) $this->active_layers_count),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
