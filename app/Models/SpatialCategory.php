<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialCategory extends BaseModel
{
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'description',
        'plan_types',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'plan_types' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(SpatialCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(SpatialCategory::class, 'parent_id');
    }

    public function layers(): HasMany
    {
        return $this->hasMany(SpatialLayer::class, 'category_id');
    }

    public function plans(): HasMany
    {
        return $this->hasMany(SpatialPlan::class, 'category_id');
    }
}
