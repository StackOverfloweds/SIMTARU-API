<?php

namespace App\Models;

class AdminActivityNotification extends BaseModel
{
    protected $table = 'admin_activity_notifications';

    protected $fillable = [
        'actor_id', 'actor_name', 'module', 'action', 'title', 'message',
        'subject_type', 'subject_id', 'expires_at',
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
