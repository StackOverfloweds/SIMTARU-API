<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersion extends BaseModel
{
    protected $fillable = [
        'document_id',
        'version_number',
        'original_name',
        'storage_disk',
        'storage_path',
        'mime_type',
        'file_size',
        'checksum',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}