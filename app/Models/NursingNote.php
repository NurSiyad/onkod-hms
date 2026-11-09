<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NursingNote extends Model
{
    protected $fillable = [
        'patient_id', 'admission_id', 'nurse_id',
        'note_type', 'shift', 'note', 'intake_output_details', 'noted_at',
    ];

    protected $casts = [
        'noted_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function nurse()
    {
        return $this->belongsTo(User::class, 'nurse_id');
    }

    public function noteTypeLabel(): string
    {
        return match ($this->note_type) {
            'nursing_note'              => 'Nursing Note',
            'bedside_note'              => 'Bedside Note',
            'shift_report'              => 'Shift Report',
            'intake_output'             => 'Intake & Output',
            'medication_administration' => 'Medication Admin.',
            'general'                   => 'General',
            default                     => ucfirst($this->note_type),
        };
    }

    public function shiftBadgeClass(): string
    {
        return match ($this->shift) {
            'morning'   => 'bg-warning text-dark',
            'afternoon' => 'bg-info text-dark',
            'night'     => 'bg-primary',
            default     => 'bg-secondary',
        };
    }
}
