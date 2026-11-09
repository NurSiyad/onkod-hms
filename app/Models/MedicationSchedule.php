<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationSchedule extends Model
{
    protected $table = 'medication_schedules';

    protected $fillable = [
        'prescription_id',
        'patient_id',
        'admission_id',
        'medicine_id',
        'medicine_name',
        'dose',
        'route',
        'frequency',
        'scheduled_times',
        'start_date',
        'end_date',
        'status',
        'instructions',
        'created_by',
    ];

    protected $casts = [
        'scheduled_times' => 'array',
        'start_date'      => 'date',
        'end_date'        => 'date',
    ];

    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function administrations()
    {
        return $this->hasMany(MedicationAdministration::class, 'medication_schedule_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'       => '<span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Active</span>',
            'completed'    => '<span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-check-double me-1"></i> Completed</span>',
            'discontinued' => '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-ban me-1"></i> Discontinued</span>',
            default        => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
