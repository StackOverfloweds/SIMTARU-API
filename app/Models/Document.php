<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends BaseModel
{
    protected $fillable = [
        'category_id',
        'title',
        'description',
        'visibility',
        'status',
        'created_by',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            DocumentCategory::class,
            'category_id'
        );
    }

    public function versions(): HasMany
    {
        return $this->hasMany(
            DocumentVersion::class
        )->orderByDesc('version_number');
    }

    public function latestVersion()
    {
        return $this->hasOne(DocumentVersion::class)
            ->ofMany('version_number', 'max');
    }

    public function planningDocuments(): HasMany
    {
        return $this->hasMany(PlanningDocument::class);
    }
}