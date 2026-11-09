<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbulanceRequest extends Model
{
    protected $fillable = [
        'request_number', 'patient_id', 'patient_name', 'pickup_location', 'destination',
        'emergency_level', 'ambulance_id', 'driver_id', 'requested_by_id',
        'request_date', 'request_time', 'status',
    ];

    protected $casts = [
        'request_date' => 'date',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function ambulance()
    {
        return $this->belongsTo(Ambulance::class);
    }

    public function driver()
    {
        return $this->belongsTo(AmbulanceDriver::class, 'driver_id');
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by_id');
    }

    public function trip()
    {
        return $this->hasOne(AmbulanceTrip::class);
    }

    public static function generateRequestNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/AR-(\d+)/', $last->request_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'AR-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function getEmergencyBadgeAttribute(): string
    {
        return match ($this->emergency_level) {
            'low'      => '<span class="badge bg-info text-dark">Low</span>',
            'medium'   => '<span class="badge bg-warning text-dark">Medium</span>',
            'high'     => '<span class="badge bg-orange" style="background:#fd7e14;color:#fff">High</span>',
            'critical' => '<span class="badge bg-danger">Critical</span>',
            default    => '<span class="badge bg-secondary">' . ucfirst($this->emergency_level) . '</span>',
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending'   => '<span class="badge bg-warning text-dark">Pending</span>',
            'assigned'  => '<span class="badge bg-info text-dark">Assigned</span>',
            'on_route'  => '<span class="badge bg-primary">On Route</span>',
            'arrived'   => '<span class="badge bg-indigo" style="background:#6610f2;color:#fff">Arrived</span>',
            'completed' => '<span class="badge bg-success">Completed</span>',
            'cancelled' => '<span class="badge bg-secondary">Cancelled</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
