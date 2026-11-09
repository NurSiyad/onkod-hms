<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Unit extends Model
{
    protected $fillable = ['name', 'status'];

    public function medicines()
    {
        return $this->hasMany(Medicine::class);
    }
}
