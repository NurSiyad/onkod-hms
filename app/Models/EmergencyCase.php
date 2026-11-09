<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmergencyCase extends Model
{
    protected $fillable = [
        'case_number', 'patient_id', 'staff_id', 'department_id',
        'admission_id', 'appointment_id', 'bill_id',
        'triage_level', 'arrival_at', 'referred_by',
        'chief_complaint', 'emergency_notes', 'immediate_treatment',
        'status', 'discharge_at',
    ];

    protected $casts = [
        'arrival_at'   => 'datetime',
        'discharge_at' => 'datetime',
    ];

    public static function generateCaseNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'ER-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class, 'emergency_case_id');
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class, 'emergency_case_id');
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class, 'emergency_case_id');
    }

    public function triageBadgeClass(): string
    {
        return match ($this->triage_level) {
            'critical' => 'bg-danger',
            'high'     => 'bg-warning text-dark',
            'moderate' => 'bg-info text-dark',
            'low'      => 'bg-success',
            default    => 'bg-secondary',
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'waiting'          => 'bg-warning text-dark',
            'under_treatment'  => 'bg-info text-dark',
            'admitted'         => 'bg-primary',
            'referred'         => 'bg-secondary',
            'discharged'       => 'bg-success',
            'deceased'         => 'bg-dark',
            default            => 'bg-secondary',
        };
    }
}
