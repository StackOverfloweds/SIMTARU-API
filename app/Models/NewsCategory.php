<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsCategory extends BaseModel
{
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function news(): HasMany
    {
        return $this->hasMany(News::class, 'category_id');
    }
}