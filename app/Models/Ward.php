<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ward extends Model
{
    protected $fillable = [
        'name', 'ward_type', 'total_beds', 'available_beds',
        'department_id', 'patient_id', 'status', 'notes'
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    // IPD relationships
    public function beds()
    {
        return $this->hasMany(Bed::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function activeAdmissions()
    {
        return $this->hasMany(Admission::class)->whereNotIn('status', ['discharged']);
    }

    // Accessors
    public function getOccupiedBedsAttribute()
    {
        return $this->total_beds - $this->available_beds;
    }

    public function getOccupancyPercentAttribute()
    {
        if ($this->total_beds == 0) return 0;
        return round(($this->occupied_beds / $this->total_beds) * 100);
    }

    public function getAvailableBedsCountAttribute(): int
    {
        return $this->beds()->where('status', 'available')->count();
    }
}
