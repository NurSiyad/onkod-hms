<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InsuranceOrganization extends Model
{
    protected $fillable = [
        'code',
        'name',
        'contact_person',
        'phone',
        'email',
        'address',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function plans()
    {
        return $this->hasMany(InsurancePlan::class, 'organization_id');
    }
}
