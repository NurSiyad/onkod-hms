<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

use App\Traits\Archivable;

class Admission extends Model
{
    use Archivable;

    protected $fillable = [
        'admission_number', 'patient_id', 'ward_id', 'bed_id', 'staff_id',
        'department_id', 'admission_date', 'admitted_at', 'estimated_discharge_date',
        'actual_discharge_date', 'diagnosis', 'status', 'notes', 'discharge_notes',
    ];

    protected $casts = [
        'admission_date'            => 'datetime',
        'admitted_at'               => 'datetime',
        'estimated_discharge_date'  => 'datetime',
        'actual_discharge_date'     => 'datetime',
    ];

    // ─── Relationships ────────────────────────────────────────────────────────

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function ward()
    {
        return $this->belongsTo(Ward::class);
    }

    public function bed()
    {
        return $this->belongsTo(Bed::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function admissionNotes()
    {
        return $this->hasMany(AdmissionNote::class)->latest();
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

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function medicationSchedules()
    {
        return $this->hasMany(MedicationSchedule::class);
    }

    public function medicationAdministrations()
    {
        return $this->hasMany(MedicationAdministration::class);
    }

    // ─── Accessors / Helpers ──────────────────────────────────────────────────

    public function isActive(): bool
    {
        return !in_array($this->status, ['discharged']);
    }

    public function getDurationDaysAttribute(): int
    {
        $start = $this->admission_date ?? Carbon::today();
        $end   = $this->actual_discharge_date ?? Carbon::today();
        return max(0, (int) $start->diffInDays($end));
    }

    public function getStatusBadgeAttribute(): string
    {
        $labels = [
            'admitted'        => ['color' => 'primary',   'icon' => 'fa-user-check',         'label' => 'Admitted'],
            'under_treatment' => ['color' => 'info',      'icon' => 'fa-stethoscope',        'label' => 'Under Treatment'],
            'critical'        => ['color' => 'danger',    'icon' => 'fa-triangle-exclamation','label' => 'Critical'],
            'stable'          => ['color' => 'success',   'icon' => 'fa-circle-check',       'label' => 'Stable'],
            'discharged'      => ['color' => 'secondary', 'icon' => 'fa-door-open',          'label' => 'Discharged'],
        ];
        $s = $labels[$this->status] ?? ['color' => 'secondary', 'icon' => 'fa-question', 'label' => ucfirst($this->status ?? '')];
        return "<span class=\"badge bg-{$s['color']}\"><i class=\"fa-solid {$s['icon']} me-1\"></i>{$s['label']}</span>";
    }

    // ─── Static helpers ───────────────────────────────────────────────────────

    public static function generateAdmissionNumber(): string
    {
        $last = static::latest('id')->first();
        $next = $last ? (intval(substr($last->admission_number, 4)) + 1) : 1;
        return 'ADM-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    /** @deprecated Use generateAdmissionNumber() */
    public static function generateNumber(): string
    {
        return static::generateAdmissionNumber();
    }
}
