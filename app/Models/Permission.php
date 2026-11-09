<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    protected $fillable = ['module', 'action', 'slug', 'description'];

    public function getNameAttribute()
    {
        return $this->attributes['name'] ?? $this->attributes['action'] ?? $this->slug;
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permission');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_permissions', 'permission_id', 'user_id')
                    ->withPivot('type')
                    ->withTimestamps();
    }
}
