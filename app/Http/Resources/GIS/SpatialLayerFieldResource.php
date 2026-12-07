<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialLayerFieldResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'layer_id' => $this->layer_id,

            'name' => $this->name,
            'alias' => $this->alias,
            'data_type' => $this->data_type,

            'width' => $this->width,
            'precision' => $this->precision,

            'is_nullable' => $this->is_nullable,
            'is_unique' => $this->is_unique,

            'default_value' => $this->default_value,
            'sort_order' => $this->sort_order,

            'domain' => $this->whenLoaded(
                'domain',
                fn () => $this->domain ? [
                    'id' => $this->domain->id,
                    'name' => $this->domain->name,
                    'description' => $this->domain->description,
                    'domain_type' => $this->domain->domain_type,
                    'field_type' => $this->domain->field_type,
                    'values' => $this->domain->values
                        ->map(fn ($value) => [
                            'code' => $value->code,
                            'label' => $value->label,
                        ])
                        ->values(),
                ] : null
            ),

            'metadata' => $this->metadata,
        ];
    }
}