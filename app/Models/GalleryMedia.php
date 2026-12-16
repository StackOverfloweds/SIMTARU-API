<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryMedia extends BaseModel
{
    protected $hidden = ['media_path', 'thumbnail_path'];
    protected $fillable = ['category_id','type','title','description','documented_at','media_path','thumbnail_path','mime_type','file_size','sort_order','status','created_by'];
    protected $casts = ['documented_at' => 'date:Y-m-d', 'file_size' => 'integer', 'sort_order' => 'integer'];
    protected $appends = ['media_url', 'thumbnail_url'];
    public function category(): BelongsTo { return $this->belongsTo(GalleryCategory::class, 'category_id'); }
    public function getMediaUrlAttribute(): string { return route('public.gallery.media.file', ['media' => $this->getKey()]); }
    public function getThumbnailUrlAttribute(): ?string { return $this->thumbnail_path ? route('public.gallery.media.thumbnail', ['media' => $this->getKey()]) : null; }
}
