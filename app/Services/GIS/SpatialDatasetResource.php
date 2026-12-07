<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialDatasetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,

            'source' => $this->source,
            'format' => $this->format,
            'source_srid' => $this->source_srid,

            'status' => $this->status,
            'statistics' => [
                'total_layers' => $this->when(
                    isset($this->total_layers),
                    (int) $this->total_layers
                ),
                'thematic_layers' => $this->when(
                    isset($this->thematic_layers),
                    (int) $this->thematic_layers
                ),
                'topology_layers' => $this->when(
                    isset($this->topology_layers),
                    (int) $this->topology_layers
                ),
                'total_features' => $this->when(
                    isset($this->total_features),
                    (int) $this->total_features
                ),
                'total_domains' => $this->when(
                    isset($this->total_domains),
                    (int) $this->total_domains
                ),
            ],
            'metadata' => $this->metadata,

            'original_filename' => $this->original_filename,
            'file_size' => $this->file_size,
            'imported_at' => $this->imported_at,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
