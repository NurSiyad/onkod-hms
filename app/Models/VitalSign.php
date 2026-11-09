<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class VitalSign extends Model
{
    use Archivable;

    protected $fillable = [
        'patient_id', 'admission_id', 'emergency_case_id', 'recorded_by',
        'temperature', 'blood_pressure', 'pulse', 'respiration',
        'oxygen_saturation', 'weight', 'height', 'notes', 'recorded_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function emergencyCase()
    {
        return $this->belongsTo(EmergencyCase::class, 'emergency_case_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
