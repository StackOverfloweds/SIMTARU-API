<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpatialThematicData extends BaseModel
{
    protected $table = 'spatial_thematic_data';
    protected $fillable = [
        'name', 'category', 'source', 'year', 'geometry_type', 'status',
        'description', 'dataset_id', 'layer_id', 'created_by',
    ];

    protected function casts(): array
    {
        return ['year' => 'integer'];
    }

    public function dataset(): BelongsTo { return $this->belongsTo(SpatialDataset::class, 'dataset_id'); }
    public function layer(): BelongsTo { return $this->belongsTo(SpatialLayer::class, 'layer_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
