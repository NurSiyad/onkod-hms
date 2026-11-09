<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicationAdministration extends Model
{
    protected $table = 'medication_administrations';

    protected $fillable = [
        'medication_schedule_id',
        'patient_id',
        'admission_id',
        'scheduled_at',
        'administered_at',
        'status',
        'administered_by',
        'remarks',
    ];

    protected $casts = [
        'scheduled_at'    => 'datetime',
        'administered_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(MedicationSchedule::class, 'medication_schedule_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function administrator()
    {
        return $this->belongsTo(User::class, 'administered_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'given'     => '<span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fa-solid fa-circle-check me-1"></i> Given</span>',
            'not_given' => '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger"><i class="fa-solid fa-circle-xmark me-1"></i> Not Given</span>',
            'refused'   => '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning"><i class="fa-solid fa-hand me-1"></i> Refused</span>',
            'held'      => '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary"><i class="fa-solid fa-pause me-1"></i> Held</span>',
            default     => '<span class="badge bg-info bg-opacity-10 text-info border border-info"><i class="fa-solid fa-clock me-1"></i> Scheduled</span>',
        };
    }
}
