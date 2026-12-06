<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialLayerField extends BaseModel
{
    protected $fillable = [
        'layer_id',
        'domain_id',
        'name',
        'alias',
        'data_type',
        'width',
        'precision',
        'is_nullable',
        'is_unique',
        'default_value',
        'sort_order',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'precision' => 'integer',
            'is_nullable' => 'boolean',
            'is_unique' => 'boolean',
            'sort_order' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(
            SpatialLayer::class,
            'layer_id'
        );
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(
            SpatialDomain::class,
            'domain_id'
        );
    }
}
