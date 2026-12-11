<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicSpatialPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $layer = $this->whenLoaded('layer');
        $dataset = $this->whenLoaded('dataset');
        $document = $this->whenLoaded('document');

        return [
            'id' => $this->id,
            'plan_type' => $this->plan_type,
            'name' => $this->name,
            'code' => $this->code,
            'category' => $this->categoryRelation?->name ?? $this->category,
            'category_id' => $this->category_id,
            'area' => $this->area,
            'period' => $this->period,
            'description' => $this->description,
            'source' => $this->source,
            'dataset' => $dataset ? [
                'id' => $dataset->id,
                'name' => $dataset->name,
                'code' => $dataset->code,
            ] : null,
            'layer' => $layer ? [
                'id' => $layer->id,
                'name' => $layer->name,
                'geometry_type' => $layer->geometry_type,
                'feature_count' => $layer->feature_count,
            ] : null,
            'document' => $document ? [
                'id' => $document->id,
                'title' => $document->title,
            ] : null,
        ];
    }
}
