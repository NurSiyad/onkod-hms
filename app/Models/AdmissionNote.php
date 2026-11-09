<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdmissionNote extends Model
{
    protected $fillable = [
        'admission_id', 'staff_id', 'note_type',
        'blood_pressure', 'pulse', 'temperature', 'oxygen_saturation', 'weight',
        'notes',
    ];

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function getNoteTypeLabelAttribute(): string
    {
        return match($this->note_type) {
            'progress'  => 'Progress Note',
            'vitals'    => 'Vitals Check',
            'treatment' => 'Treatment',
            'nursing'   => 'Nursing Note',
            'other'     => 'Other',
            default     => ucfirst($this->note_type),
        };
    }

    public function getNoteTypeBadgeAttribute(): string
    {
        return match($this->note_type) {
            'progress'  => 'primary',
            'vitals'    => 'info',
            'treatment' => 'warning',
            'nursing'   => 'success',
            default     => 'secondary',
        };
    }
}
