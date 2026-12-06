<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialStyle extends BaseModel
{
    protected $fillable = [
        'layer_id',
        'name',
        'style_type',
        'style_config',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'style_config' => 'array',
            'is_default' => 'boolean',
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
