<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodDonor extends Model
{
    protected $fillable = [
        'donor_id', 'name', 'gender', 'age', 'dob', 'blood_group', 'weight',
        'phone', 'email', 'address', 'national_id',
        'emergency_contact_name', 'emergency_contact_phone',
        'last_donation_date', 'eligibility_status', 'medical_history', 'notes', 'status',
    ];

    protected $casts = [
        'dob'                => 'date',
        'last_donation_date' => 'date',
        'status'             => 'boolean',
    ];

    public function donations()
    {
        return $this->hasMany(BloodDonation::class);
    }

    public static function generateDonorId(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/BD-(\d+)/', $last->donor_id ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'BD-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function getEligibilityBadgeAttribute(): string
    {
        return match ($this->eligibility_status) {
            'eligible'               => '<span class="badge bg-success">Eligible</span>',
            'temporary_ineligible'   => '<span class="badge bg-warning text-dark">Temp. Ineligible</span>',
            'permanently_ineligible' => '<span class="badge bg-danger">Perm. Ineligible</span>',
            default                  => '<span class="badge bg-secondary">Unknown</span>',
        };
    }
}
