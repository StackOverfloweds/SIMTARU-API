<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends BaseModel
{
    use SoftDeletes;

    protected $fillable = [
        'display_name', 'type', 'reference_number', 'category', 'location_label',
        'latitude', 'longitude', 'message', 'status', 'handling_status',
        'tracking_code_hash', 'is_hidden', 'moderated_by', 'moderation_note',
    ];

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ComplaintStatusHistory::class)->latest();
    }
}
