<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends BaseModel
{
    protected $fillable = ['category_id', 'title', 'description', 'visibility', 'status', 'created_by'];

    public function category(): BelongsTo { return $this->belongsTo(DocumentCategory::class, 'category_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function versions(): HasMany { return $this->hasMany(DocumentVersion::class)->orderByDesc('version_number'); }
    public function latestVersion(): HasOne
{
    return $this->hasOne(DocumentVersion::class)
        ->whereRaw(
            'document_versions.version_number = (
                SELECT MAX(dv.version_number)
                FROM document_versions AS dv
                WHERE dv.document_id = document_versions.document_id
            )'
        );
    }
}
