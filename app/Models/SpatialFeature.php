<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialFeature extends BaseModel
{
    protected $fillable = [
        'layer_id',
        'feature_code',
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
}