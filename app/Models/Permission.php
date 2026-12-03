<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends BaseModel
{
    protected $fillable = [
        'name',
        'slug',
        'module',
        'description',
    ];  

    public function roles()
    {
        return $this->belongsToMany(
            Role::class,
            'permission_role'
        )->withTimestamps();
    }
}