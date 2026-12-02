<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Complaint extends BaseModel
{
    protected $fillable = [
        'ticket_number',
        'user_id',
        'reporter_name',
        'reporter_email',
        'reporter_phone',
        'title',
        'description',
        'location_description',
        'status',
        'assigned_to',
    ];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ComplaintAttachment::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ComplaintStatusHistory::class)
            ->orderByDesc('created_at');
    }
}