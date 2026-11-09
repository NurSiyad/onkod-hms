<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prescription extends Model
{
    protected $fillable = [
        'prescription_number', 'patient_id', 'staff_id', 'appointment_id', 'admission_id',
        'medicines', 'notes', 'prescribed_date', 'status'
    ];

    protected $casts = ['prescribed_date' => 'date'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function medicationSchedules()
    {
        return $this->hasMany(MedicationSchedule::class);
    }

    /**
     * Structured medication rows (new format).
     * Returns empty collection for legacy free-text prescriptions.
     */
    public function items()
    {
        return $this->hasMany(PrescriptionItem::class)->orderBy('sort_order');
    }

    /**
     * Generate a sequential prescription number in the format RX-00001.
     */
    public static function generateNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        if ($last && preg_match('/RX-(\d+)/', $last->prescription_number ?? '', $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = (static::count() ?: 0) + 1;
        }
        return 'RX-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
