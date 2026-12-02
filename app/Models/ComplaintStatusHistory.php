<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComplaintStatusHistory extends BaseModel
{
    protected $fillable = [
        'complaint_id',
        'previous_status',
        'current_status',
        'notes',
        'changed_by',
    ];

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}