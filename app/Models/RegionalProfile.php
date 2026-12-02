<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegionalProfile extends BaseModel
{
    protected $fillable = [
        'region_id',
        'description',
        'area_size',
        'population',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'area_size' => 'decimal:2',
            'population' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}