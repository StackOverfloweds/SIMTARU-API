<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use JsonException;

class SpatialDomainValue extends BaseModel
{
    protected $fillable = [
        'domain_id',
        'code',
        'label',
        'sort_order',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'metadata' => 'array',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null
                ? null
                : json_decode($value, true, 512, JSON_THROW_ON_ERROR),

            set: fn ($value) => json_encode(
                $value,
                JSON_THROW_ON_ERROR
            ),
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
