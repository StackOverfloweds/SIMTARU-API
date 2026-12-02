<?php

namespace App\Models;

class IntegrationLog extends BaseModel
{
    public $timestamps = false;

    protected $fillable = [
        'integration_name',
        'direction',
        'endpoint',
        'status',
        'request_id',
        'response_code',
        'error_message',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'response_code' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}