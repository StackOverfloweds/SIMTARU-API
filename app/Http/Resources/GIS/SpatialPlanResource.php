<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'plan_type' => $this->plan_type,
            'name' => $this->name,
            'code' => $this->code,
            'category' => $this->whenLoaded('categoryRelation', fn () => $this->categoryRelation?->name ?? $this->category, $this->category),
            'category_id' => $this->category_id,
            'category_detail' => $this->whenLoaded('categoryRelation', fn () => $this->categoryRelation ? [
                'id' => $this->categoryRelation->id,
                'name' => $this->categoryRelation->name,
                'slug' => $this->categoryRelation->slug,
                'plan_types' => $this->categoryRelation->plan_types ?? [],
            ] : null),
            'area' => $this->area,
            'status' => $this->status,
            'period' => $this->period,
            'description' => $this->description,
            'source' => $this->source,
            'dataset_id' => $this->dataset_id,
            'dataset' => $this->whenLoaded('dataset', fn () => $this->dataset ? [
                'id' => $this->dataset->id,
                'name' => $this->dataset->name,
                'code' => $this->dataset->code,
                'status' => $this->dataset->status,
            ] : null),
            'layer_id' => $this->layer_id,
            'document_id' => $this->document_id,
            'document' => $this->whenLoaded('document', fn () => $this->document ? [
                'id' => $this->document->id,
                'title' => $this->document->title,
                'status' => $this->document->status,
                'visibility' => $this->document->visibility,
            ] : null),
            'layer' => $this->whenLoaded('layer', fn () => $this->layer ? [
                'id' => $this->layer->id,
                'name' => $this->layer->name,
                'geometry_type' => $this->layer->geometry_type,
                'feature_count' => $this->layer->feature_count,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
