<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class RadiologyRequest extends Model
{
    use Archivable;

    protected $fillable = [
        'request_number', 'patient_id', 'staff_id', 'technician_id',
        'appointment_id', 'admission_id', 'emergency_case_id', 'bill_id',
        'service_type', 'service_name', 'request_date', 'clinical_notes',
        'findings', 'impression', 'result_summary', 'recommendations', 'result_notes', 'report_file', 'status', 'payment_status',
        'cost', 'completed_at',
    ];

    protected $casts = [
        'request_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public static function generateRequestNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'RAD-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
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

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function serviceTypeLabel(): string
    {
        $type = RadiologyServiceType::where('code', $this->service_type)->first();
        if ($type) {
            return $type->name;
        }

        return match ($this->service_type) {
            'xray'       => 'X-Ray',
            'ultrasound' => 'Ultrasound',
            'ct_scan'    => 'CT Scan',
            'mri'        => 'MRI',
            'ecg'        => 'ECG',
            'echo'       => 'Echo',
            'other'      => 'Other',
            default      => ucfirst(str_replace('_', ' ', $this->service_type)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending'     => 'bg-warning text-dark',
            'in_progress' => 'bg-info text-dark',
            'completed'   => 'bg-success',
            'cancelled'   => 'bg-danger',
            default       => 'bg-secondary',
        };
    }

    public function getPaymentStatusAttribute(): string
    {
        if (!$this->bill_id) {
            return 'na';
        }

        $bill = $this->relationLoaded('bill') ? $this->bill : $this->bill()->first();
        if (!$bill) {
            return 'na';
        }

        $status = strtolower((string) $bill->payment_status);
        if ($status === 'paid') {
            return 'paid';
        } elseif ($status === 'partial') {
            return 'partial';
        } else {
            return 'unpaid';
        }
    }
}
