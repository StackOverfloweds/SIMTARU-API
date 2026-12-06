<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialDomain extends BaseModel
{
    protected $fillable = [
        'dataset_id',
        'name',
        'description',
        'domain_type',
        'field_type',
        'split_policy',
        'merge_policy',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(
            SpatialDataset::class,
            'dataset_id'
        );
    }

    public function values(): HasMany
    {
        return $this->hasMany(
            SpatialDomainValue::class,
            'domain_id'
        );
    }

    public function fields(): HasMany
    {
        return $this->hasMany(
            SpatialLayerField::class,
            'domain_id'
        );
    }
}
