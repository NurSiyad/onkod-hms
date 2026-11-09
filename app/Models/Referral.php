<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    protected $fillable = [
        'referral_number', 'referral_type', 'sub_type',
        'patient_id', 'referring_staff_id', 'receiving_staff_id',
        'referring_department_id', 'receiving_department_id',
        'receiving_hospital', 'receiving_specialist',
        'appointment_id', 'admission_id', 'emergency_case_id',
        'referral_date', 'reason', 'notes', 'attachment', 'status',
        'created_by_user_id',
    ];

    protected $casts = [
        'referral_date' => 'date',
    ];

    public static function generateReferralNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'REF-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function createdByUser()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function referringStaff()
    {
        return $this->belongsTo(Staff::class, 'referring_staff_id');
    }

    public function receivingStaff()
    {
        return $this->belongsTo(Staff::class, 'receiving_staff_id');
    }

    public function referringDepartment()
    {
        return $this->belongsTo(Department::class, 'referring_department_id');
    }

    public function receivingDepartment()
    {
        return $this->belongsTo(Department::class, 'receiving_department_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function emergencyCase()
    {
        return $this->belongsTo(EmergencyCase::class, 'emergency_case_id');
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending'   => 'bg-warning text-dark',
            'accepted'  => 'bg-info text-dark',
            'completed' => 'bg-success',
            'cancelled' => 'bg-danger',
            default     => 'bg-secondary',
        };
    }

    public function subTypeLabel(): string
    {
        return match ($this->sub_type) {
            'doctor_to_doctor'        => 'Doctor → Doctor',
            'dept_to_dept'            => 'Dept → Dept',
            'hospital_to_hospital'    => 'Hospital → Hospital',
            'hospital_to_specialist'  => 'Hospital → Specialist',
            'external_doctor'         => 'External Doctor',
            default                   => ucfirst($this->sub_type),
        };
    }
}
