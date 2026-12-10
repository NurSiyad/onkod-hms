<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class LabReport extends Model
{
    use Archivable;

    protected $fillable = [
        'patient_id', 'staff_id', 'appointment_id', 'admission_id',
        'lab_test_id', 'test_date', 'result_summary', 'doctor_notes', 'conclusion', 'recommendation', 'status',
        'is_released', 'released_at', 'released_by',
        'report_file', 'created_by', 'bill_id'
    ];

    protected $casts = [
        'is_released' => 'boolean',
        'released_at' => 'datetime',
    ];

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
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

    public function labTest()
    {
        return $this->belongsTo(LabTest::class);
    }

    public function labTests()
    {
        return $this->belongsToMany(LabTest::class, 'lab_report_test')
            ->withPivot(['result_value', 'normal_range', 'remarks', 'interpretation'])
            ->withTimestamps();
    }

    public function componentResults()
    {
        return $this->hasMany(LabReportComponentResult::class, 'lab_report_id')
            ->orderBy('sort_order', 'asc');
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'created_by');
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
