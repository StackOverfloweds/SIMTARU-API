<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Region extends BaseModel
{
    protected $fillable = [
        'parent_id',
        'code',
        'name',
        'type',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            Region::class,
            'parent_id'
        );
    }

    public function children(): HasMany
    {
        return $this->hasMany(
            Region::class,
            'parent_id'
        );
    }

    public function profile(): HasOne
    {
        return $this->hasOne(RegionalProfile::class);
    }

    public function planningDocuments(): HasMany
    {
        return $this->hasMany(PlanningDocument::class);
    }
}