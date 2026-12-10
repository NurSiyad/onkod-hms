<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsurancePlan extends Model
{
    protected $fillable = [
        'insurance_provider_id',
        'organization_id',
        'plan_name',
        'plan_code',
        'coverage_type',
        'default_coverage_percent',
        'default_copay_amount',
        'annual_limit',
        'is_unlimited',
        'coverage_rules_json',
        'is_active',
    ];

    protected $casts = [
        'default_coverage_percent' => 'decimal:2',
        'default_copay_amount'     => 'decimal:2',
        'annual_limit'             => 'decimal:2',
        'is_unlimited'             => 'boolean',
        'coverage_rules_json'      => 'array',
        'is_active'                => 'boolean',
    ];

    public function provider()
    {
        return $this->belongsTo(InsuranceProvider::class, 'insurance_provider_id');
    }

    public function organization()
    {
        return $this->belongsTo(InsuranceOrganization::class, 'organization_id');
    }

    public function patientInsurances()
    {
        return $this->hasMany(PatientInsurance::class);
    }
}
