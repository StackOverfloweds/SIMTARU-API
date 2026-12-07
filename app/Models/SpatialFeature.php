<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialFeature extends BaseModel
{
    protected $fillable = [
        'layer_id',
        'feature_code',
        'source_fid',
        'name',
        'properties',
        'geom',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(
            SpatialLayer::class,
            'layer_id'
        );
    }

    public function scopeWithGeometry(Builder $query): Builder
    {
        return $query->whereNotNull('geom');
    }

    public function scopeForLayer(
        Builder $query,
        string $layerId
    ): Builder {
        return $query->where('layer_id', $layerId);
    }
}
