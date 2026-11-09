<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbulanceDriver extends Model
{
    protected $fillable = [
        'staff_id', 'name', 'employee_id', 'license_number', 'license_expiry',
        'phone', 'address', 'emergency_contact_name', 'emergency_contact_phone', 'status',
    ];

    protected $casts = [
        'license_expiry' => 'date',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function ambulances()
    {
        return $this->hasMany(Ambulance::class, 'driver_id');
    }

    public function trips()
    {
        return $this->hasMany(AmbulanceTrip::class, 'driver_id');
    }

    public function getLicenseExpiredAttribute(): bool
    {
        return $this->license_expiry && $this->license_expiry->isPast();
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'    => '<span class="badge bg-success">Active</span>',
            'inactive'  => '<span class="badge bg-secondary">Inactive</span>',
            'suspended' => '<span class="badge bg-danger">Suspended</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
