<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bed extends Model
{
    protected $fillable = ['ward_id', 'bed_number', 'status', 'notes'];

    public function ward()
    {
        return $this->belongsTo(Ward::class);
    }

    public function admission()
    {
        return $this->hasOne(Admission::class)->whereNotIn('status', ['discharged']);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    public function scopeOccupied($query)
    {
        return $query->where('status', 'occupied');
    }

    public function getIsAvailableAttribute(): bool
    {
        return $this->status === 'available';
    }
}
