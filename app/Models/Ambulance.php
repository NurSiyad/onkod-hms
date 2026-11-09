<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ambulance extends Model
{
    protected $fillable = [
        'vehicle_number', 'registration_number', 'vehicle_type', 'model', 'brand',
        'year', 'driver_id', 'capacity', 'fuel_type', 'insurance_number',
        'registration_expiry', 'service_due_date', 'status', 'notes',
    ];

    protected $casts = [
        'registration_expiry' => 'date',
        'service_due_date'    => 'date',
    ];

    public function driver()
    {
        return $this->belongsTo(AmbulanceDriver::class, 'driver_id');
    }

    public function trips()
    {
        return $this->hasMany(AmbulanceTrip::class);
    }

    public function maintenances()
    {
        return $this->hasMany(AmbulanceMaintenance::class);
    }

    public function fuelLogs()
    {
        return $this->hasMany(AmbulanceFuelLog::class);
    }

    public function requests()
    {
        return $this->hasMany(AmbulanceRequest::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'available'   => '<span class="badge bg-success">Available</span>',
            'on_duty'     => '<span class="badge bg-primary">On Duty</span>',
            'maintenance' => '<span class="badge bg-warning text-dark">Maintenance</span>',
            'inactive'    => '<span class="badge bg-secondary">Inactive</span>',
            default       => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public function getServiceDueAttribute(): bool
    {
        return $this->service_due_date && $this->service_due_date->isPast();
    }
}
