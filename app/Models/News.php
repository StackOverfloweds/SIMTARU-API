<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class News extends BaseModel
{
    protected $fillable = [
        'category_id', 'title', 'slug', 'content', 'thumbnail', 'status',
        'is_enabled', 'published_at', 'created_by', 'reviewed_by', 'reviewed_at', 'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'is_enabled' => 'boolean',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(NewsCategory::class, 'category_id'); }
    public function author(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
