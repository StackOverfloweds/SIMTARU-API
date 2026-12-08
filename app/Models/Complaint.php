<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Complaint extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['display_name', 'message', 'status', 'is_hidden', 'moderated_by', 'moderation_note'];

    protected function casts(): array
    {
        return ['is_hidden' => 'boolean'];
    }

    public function moderator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'moderated_by');
    }
}
