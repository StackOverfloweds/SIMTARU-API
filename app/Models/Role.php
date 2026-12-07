<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends BaseModel
{
    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            'permission_role'
        )->withTimestamps();
    }

    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'role_user'
        )->withTimestamps();
    }
}