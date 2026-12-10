<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientInsurance extends Model
{
    protected $fillable = [
        'patient_id',
        'insurance_provider_id',
        'insurance_plan_id',
        'policy_number',
        'card_number',
        'member_relationship',
        'principal_member_name',
        'annual_limit',
        'is_unlimited',
        'utilized_amount',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    protected $casts = [
        'annual_limit'    => 'decimal:2',
        'utilized_amount' => 'decimal:2',
        'is_unlimited'    => 'boolean',
        'valid_from'      => 'date',
        'valid_to'        => 'date',
        'is_active'       => 'boolean',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function provider()
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function plan()
    {
        return $this->belongsTo(InsurancePlan::class, 'insurance_plan_id');
    }

    public function claims()
    {
        return $this->hasMany(InsuranceClaim::class);
    }

    public function isValidNow(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        $today = now()->toDateString();
        return ($this->valid_from <= $today && $this->valid_to >= $today);
    }

    public function remainingBenefit(): float
    {
        // Treat NULL as unlimited (default is true; only NULL on un-refreshed in-memory instances)
        if ($this->is_unlimited === null || $this->is_unlimited) {
            return 999999999.99;
        }
        return max(0.00, (float)$this->annual_limit - (float)$this->utilized_amount);
    }
}
