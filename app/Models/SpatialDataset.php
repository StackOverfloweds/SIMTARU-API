<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpatialDataset extends BaseModel
{
    protected $fillable = [
        'name',
        'code',
        'source',
        'format',
        'plan_type',
        'source_srid',
        'status',
        'metadata',
        'created_by',

        'original_filename',
        'file_path',
        'file_size',
        'imported_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'source_srid' => 'integer',
            'metadata' => 'array',
            'file_size' => 'integer',
            'imported_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function layers(): HasMany
    {
        return $this->hasMany(SpatialLayer::class, 'dataset_id');
    }

    public function domains(): HasMany
    {
        return $this->hasMany(
            SpatialDomain::class,
            'dataset_id'
        );
    }
}
