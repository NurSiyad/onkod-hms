<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    protected $fillable = [
        'first_name', 'last_name', 'email', 'phone', 'address',
        'dob', 'gender', 'blood_group', 'medical_history'
    ];

    protected $casts = [
        'dob' => 'date',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function admissions()
    {
        return $this->hasMany(Admission::class);
    }

    public function activeAdmission()
    {
        return $this->hasOne(Admission::class)->whereNotIn('status', ['discharged'])->latest();
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function labReports()
    {
        return $this->hasMany(LabReport::class);
    }

    public function medicationSchedules()
    {
        return $this->hasMany(MedicationSchedule::class);
    }

    public function medicationAdministrations()
    {
        return $this->hasMany(MedicationAdministration::class);
    }

    public function emergencyCases()
    {
        return $this->hasMany(EmergencyCase::class);
    }

    public function vitalSigns()
    {
        return $this->hasMany(VitalSign::class);
    }

    public function nursingNotes()
    {
        return $this->hasMany(NursingNote::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function operations()
    {
        return $this->hasMany(Operation::class);
    }

    public function referrals()
    {
        return $this->hasMany(Referral::class);
    }

    public function pharmacySales()
    {
        return $this->hasMany(PharmacySale::class);
    }

    public function ambulanceRequests()
    {
        return $this->hasMany(AmbulanceRequest::class);
    }

    public function maternities()
    {
        return $this->hasMany(Maternity::class, 'patient_id');
    }

    public function ancVisits()
    {
        return $this->hasMany(MaternityAncVisit::class, 'patient_id');
    }

    public function deliveries()
    {
        return $this->hasMany(MaternityDelivery::class, 'patient_id');
    }

    public function partographs()
    {
        return $this->hasMany(MaternityPartograph::class, 'patient_id');
    }

    public function deliveredNewborns()
    {
        return $this->hasMany(MaternityNewborn::class, 'mother_id');
    }

    public function newbornProfile()
    {
        return $this->hasOne(MaternityNewborn::class, 'patient_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . ($this->last_name ?? ''));
    }

    public function isAdmitted(): bool
    {
        return $this->admissions()->whereNotIn('status', ['discharged'])->exists();
    }

    /**
     * Check if the patient has any clinical, financial, administrative, or historical records.
     */
    public function hasMeaningfulHistory(): bool
    {
        return $this->appointments()->exists()
            || $this->bills()->exists()
            || $this->prescriptions()->exists()
            || $this->labReports()->exists()
            || $this->emergencyCases()->exists()
            || $this->vitalSigns()->exists()
            || $this->nursingNotes()->exists()
            || $this->radiologyRequests()->exists()
            || $this->operations()->exists()
            || $this->referrals()->exists()
            || $this->pharmacySales()->exists()
            || $this->ambulanceRequests()->exists()
            || $this->admissions()->exists()
            || \App\Models\Ward::where('patient_id', $this->id)->exists()
            || $this->maternities()->exists()
            || $this->ancVisits()->exists()
            || $this->partographs()->exists()
            || $this->deliveries()->exists()
            || $this->deliveredNewborns()->exists()
            || $this->newbornProfile()->exists()
            || \Illuminate\Support\Facades\DB::table('ambulance_trips')->where('patient_id', $this->id)->exists();
    }

    /**
     * Model booted lifecycle hooks
     */
    protected static function booted()
    {
        static::creating(function ($patient) {
            if (empty($patient->id)) {
                // Safely find the lowest available released ID
                $reusable = ReusablePatientId::orderBy('patient_id', 'asc')->lockForUpdate()->first();
                while ($reusable && static::where('id', $reusable->patient_id)->exists()) {
                    // ID is already in use by an active patient, purge invalid record
                    $reusable->delete();
                    $reusable = ReusablePatientId::orderBy('patient_id', 'asc')->lockForUpdate()->first();
                }

                if ($reusable) {
                    $patient->id = $reusable->patient_id;
                    $reusable->delete();
                }
            }
        });
    }
}

