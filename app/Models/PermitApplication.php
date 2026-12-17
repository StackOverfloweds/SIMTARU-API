<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermitApplication extends BaseModel
{
    protected $hidden = [
        'shp_archive_path',
        'identity_document_path',
        'supporting_document_paths',
        'location_geom',
    ];

    protected $fillable = [
        'reference_code',
        'user_id',
        'application_type',
        'business_name',
        'applicant_name',
        'phone',
        'contact_email',
        'business_address',
        'answers',
        'coordinate_x',
        'coordinate_y',
        'coordinate_system',
        'shp_archive_path',
        'original_filename',
        'file_size',
        'identity_document_path',
        'identity_document_name',
        'supporting_document_paths',
        'supporting_document_names',
        'status',
        'admin_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'coordinate_x' => 'float',
            'coordinate_y' => 'float',
            'file_size' => 'integer',
            'supporting_document_paths' => 'array',
            'supporting_document_names' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
