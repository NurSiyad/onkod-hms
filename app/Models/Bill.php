<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class Bill extends Model
{
    use Archivable;

    protected $fillable = [
        'serial_number', 'patient_id', 'appointment_id', 'admission_id', 'bill_number', 'bill_date', 'amount',
        'discount', 'tax', 'total', 'paid_amount', 'payment_status', 'payment_method',
        'notes', 'due_date', 'account_id'
    ];

    /**
     * Get the next suggested sequential serial number.
     */
    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'bill_date' => 'date',
        'due_date'  => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            if (empty($bill->bill_date)) {
                $bill->bill_date = $bill->due_date ?: date('Y-m-d');
            }
        });
    }


    public function getOutstandingBalanceAttribute()
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function labReports()
    {
        return $this->hasMany(LabReport::class);
    }

    /**
     * Generate a sequential bill number in the format BIL-00001.
     */
    public static function generateBillNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        if ($last && preg_match('/BIL-(\d+)/', $last->bill_number ?? '', $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = (static::count() ?: 0) + 1;
        }
        return 'BIL-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
