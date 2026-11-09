<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = ['name', 'description', 'status'];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    public function doctors()
    {
        return $this->hasMany(Staff::class)->where('designation', 'Doctor');
    }
    
    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}
