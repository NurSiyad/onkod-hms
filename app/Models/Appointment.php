<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use App\Models\Setting;
use App\Traits\Archivable;

class Appointment extends Model
{
    use Archivable;

    protected $fillable = [
        'patient_id',
        'staff_id',
        'department_id',
        'appointment_date',
        'token_card_no',
        'time_slot',
        'status',
        'notes',
        'card_fee',
        'account_id'
    ];

    /**
     * Compute the next sequential Token Card No. for a given date and doctor.
     * Sequences are independent per (appointment_date, staff_id).
     * Returns null when token numbering is disabled in settings.
     */
    public static function getNextTokenCardNo(?string $date = null, ?int $staffId = null): ?int
    {
        // Check if token numbering is enabled
        if (!Setting::get('appointment_token_enabled', '1')) {
            return null;
        }

        $date = $date ?: date('Y-m-d');

        $query = self::where('appointment_date', $date);
        if ($staffId) {
            $query->where('staff_id', $staffId);
        }

        $max = $query->max('token_card_no');
        return $max ? ((int)$max + 1) : 1;
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
    
    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function labReports()
    {
        return $this->hasMany(LabReport::class);
    }

    public function prescriptions()
    {
        return $this->hasMany(Prescription::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    /**
     * Locate the exact Bill responsible for this Appointment's Card Fee / Consultation Fee.
     * Looks first at bills linked directly via appointment_id,
     * then at patient bills whose notes/items reference this appointment (e.g. 'APT-7').
     */
    public function getCardFeeBillAttribute(): ?Bill
    {
        // 1. Check eager-loaded or directly linked bills
        if ($this->relationLoaded('bills') && $this->bills->isNotEmpty()) {
            // Find a bill whose notes specifically mention consultation/card fee or this appointment
            $consultationBill = $this->bills->first(function ($b) {
                return stripos($b->notes ?? '', 'Consultation') !== false || stripos($b->notes ?? '', 'Card Fee') !== false;
            });
            if ($consultationBill) {
                return $consultationBill;
            }
            return $this->bills->sortByDesc('id')->first();
        }

        $directBill = $this->bills()->latest()->first();
        if ($directBill) {
            return $directBill;
        }

        // 2. Check patient bills where notes refer to this appointment ID (e.g., 'APT-10' or 'Appointment (APT-10)')
        $pattern = 'APT-' . $this->id;
        $fallbackBill = Bill::where('patient_id', $this->patient_id)
            ->where(function($q) use ($pattern) {
                $q->where('notes', 'LIKE', '%' . $pattern . '%');
            })
            ->latest()
            ->first();

        return $fallbackBill;
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }
}
