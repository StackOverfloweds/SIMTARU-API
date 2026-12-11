<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialPlan extends BaseModel
{
    protected $fillable = [
        'plan_type', 'name', 'code', 'category', 'category_id', 'area', 'status',
        'period', 'description', 'source', 'dataset_id', 'layer_id', 'document_id', 'created_by',
    ];

    public function categoryRelation(): BelongsTo
    {
        return $this->belongsTo(SpatialCategory::class, 'category_id');
    }

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(SpatialDataset::class, 'dataset_id');
    }

    public function layer(): BelongsTo
    {
        return $this->belongsTo(SpatialLayer::class, 'layer_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
