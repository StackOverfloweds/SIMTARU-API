<?php

namespace App\Services\GIS;

use App\Models\SpatialLayer;
use App\Models\SpatialStyle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class SpatialStyleService
{
    public function getLayerStyles(
        SpatialLayer $layer,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $layer->styles()->orderByDesc('is_default')->orderBy('name');

        if (!empty($filters['style_type'])) {
            $query->where('style_type', $filters['style_type']);
        }

        if (array_key_exists('is_default', $filters)) {
            $query->where('is_default', $filters['is_default']);
        }

        return $query->paginate($filters['per_page'] ?? 20)->withQueryString();
    }

    public function getLayerStyle(
        SpatialLayer $layer,
        SpatialStyle $style
    ): SpatialStyle {
        abort_unless($style->layer_id === $layer->id, 404);

        return $style->load('layer:id,name,slug,geometry_type');
    }
}
