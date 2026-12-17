<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class GalleryCategory extends BaseModel
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order', 'is_active'];
    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];
    public function media(): HasMany { return $this->hasMany(GalleryMedia::class, 'category_id'); }
}
