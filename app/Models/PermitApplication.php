<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermitApplication extends BaseModel
{
    protected $hidden = ['shp_archive_path', 'location_geom'];

    protected $fillable = [
        'reference_code', 'user_id', 'application_type', 'business_name',
        'applicant_name', 'phone', 'business_address', 'answers',
        'coordinate_x', 'coordinate_y', 'coordinate_system',
        'shp_archive_path', 'original_filename', 'file_size', 'status',
        'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'coordinate_x' => 'float',
            'coordinate_y' => 'float',
            'file_size' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
