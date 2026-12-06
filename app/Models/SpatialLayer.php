<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialLayer extends BaseModel
{
    protected $fillable = [
        'dataset_id',
        'category_id',
        'name',
        'slug',
        'description',
        'layer_type',
        'geometry_type',
        'srid',
        'style',
        'is_visible',
        'sort_order',
        'is_active',

        'source_layer_name',
        'feature_count',
        'source_srid',
        'import_status',
        'error_message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'srid' => 'integer',
            'source_srid' => 'integer',
            'feature_count' => 'integer',
            'style' => 'array',
            'is_visible' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SpatialDataset::class, 'dataset_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(SpatialCategory::class, 'category_id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(SpatialFeature::class, 'layer_id');
    }

    public function styles(): HasMany
    {
        return $this->hasMany(SpatialStyle::class, 'layer_id');
    }
    public function fields(): HasMany
    {
        return $this->hasMany(
            SpatialLayerField::class,
            'layer_id'
        );
    }
}
