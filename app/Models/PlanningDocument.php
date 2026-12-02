<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlanningDocument extends BaseModel
{
    protected $fillable = [
        'region_id',
        'document_id',
        'code',
        'title',
        'plan_type',
        'effective_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}