<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialLayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'dataset_id' => $this->dataset_id,
            'category_id' => $this->category_id,

            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,

            'layer_type' => $this->layer_type,
            'geometry_type' => $this->geometry_type,

            'srid' => $this->srid,
            'source_srid' => $this->source_srid,

            'feature_count' => $this->feature_count,
            'actual_feature_count' => $this->when(
                isset($this->features_count),
                (int) $this->features_count
            ),

            'import_status' => $this->import_status,
            'error_message' => $this->error_message,

            'is_visible' => $this->is_visible,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,

            'style' => $this->style,
            'metadata' => $this->metadata,

            'category' => $this->whenLoaded(
                'category',
                fn () => $this->category ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ] : null
            ),

            'fields_count' => $this->when(
                isset($this->fields_count),
                (int) $this->fields_count
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}