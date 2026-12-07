<?php

namespace App\Http\Resources\GIS;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpatialFeatureResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'layer_id' => $this->layer_id,
            'feature_code' => $this->feature_code,
            'source_fid' => $this->source_fid,
            'name' => $this->name,

            'properties' => $this->properties,

            'geometry' => $this->geometry_geojson
                ? json_decode(
                    $this->geometry_geojson,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                )
                : null,

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
