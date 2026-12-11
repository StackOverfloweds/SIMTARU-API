<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialThematicDataResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category,
            'source' => $this->source,
            'year' => $this->year,
            'geometry_type' => $this->geometry_type,
            'status' => $this->status,
            'description' => $this->description,
            'dataset_id' => $this->dataset_id,
            'dataset' => $this->whenLoaded('dataset', fn () => $this->dataset ? [
                'id' => $this->dataset->id, 'name' => $this->dataset->name,
                'code' => $this->dataset->code, 'status' => $this->dataset->status,
            ] : null),
            'layer_id' => $this->layer_id,
            'layer' => $this->whenLoaded('layer', fn () => $this->layer ? [
                'id' => $this->layer->id, 'name' => $this->layer->name,
                'geometry_type' => $this->layer->geometry_type,
                'feature_count' => $this->layer->feature_count,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
