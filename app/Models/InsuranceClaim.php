<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceClaim extends Model
{
    protected $fillable = [
        'claim_number',
        'bill_id',
        'pharmacy_sale_id',
        'insurance_provider_id',
        'patient_insurance_id',
        'total_bill_amount',
        'patient_copay_amount',
        'claim_amount',
        'adjudicated_amount',
        'remitted_amount',
        'disallowed_amount',
        'disputed_amount',
        'patient_transferred_amount',
        'written_off_amount',
        'status',
        'submission_date',
        'adjudication_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'total_bill_amount'          => 'decimal:2',
        'patient_copay_amount'       => 'decimal:2',
        'claim_amount'               => 'decimal:2',
        'adjudicated_amount'         => 'decimal:2',
        'remitted_amount'            => 'decimal:2',
        'disallowed_amount'          => 'decimal:2',
        'disputed_amount'            => 'decimal:2',
        'patient_transferred_amount' => 'decimal:2',
        'written_off_amount'         => 'decimal:2',
        'submission_date'            => 'date',
        'adjudication_date'          => 'date',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function pharmacySale()
    {
        return $this->belongsTo(PharmacySale::class);
    }

    public function provider()
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function patientInsurance()
    {
        return $this->belongsTo(PatientInsurance::class);
    }

    public function getPatientAttribute(): ?Patient
    {
        return $this->bill?->patient ?? $this->patientInsurance?->patient ?? $this->pharmacySale?->patient;
    }

    public function remittances()
    {
        return $this->hasMany(InsuranceClaimRemittance::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateClaimNumber(): string
    {
        $date = date('Ymd');
        $count = self::whereDate('created_at', today())->count() + 1;
        return 'CLM-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    public function getOutstandingInsurerReceivableAttribute(): float
    {
        return round(
            (float)$this->claim_amount
            - (float)$this->remitted_amount
            - (float)$this->patient_transferred_amount
            - (float)$this->written_off_amount,
            2
        );
    }
}
