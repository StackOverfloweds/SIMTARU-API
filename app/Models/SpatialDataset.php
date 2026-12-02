<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialDataset extends BaseModel
{
    protected $fillable = [
        'name',
        'code',
        'source',
        'format',
        'source_srid',
        'status',
        'metadata',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'source_srid' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function layers(): HasMany
    {
        return $this->hasMany(SpatialLayer::class, 'dataset_id');
    }
}