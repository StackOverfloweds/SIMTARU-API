<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialStyleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'layer_id' => $this->layer_id,
            'name' => $this->name,
            'style_type' => $this->style_type,
            'style_config' => $this->style_config,
            'is_default' => $this->is_default,
            'layer' => $this->whenLoaded('layer', fn () => $this->layer ? [
                'id' => $this->layer->id,
                'name' => $this->layer->name,
                'slug' => $this->layer->slug,
                'geometry_type' => $this->layer->geometry_type,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
