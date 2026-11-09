<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbulanceTrip extends Model
{
    protected $fillable = [
        'trip_number', 'ambulance_request_id', 'patient_id', 'patient_name',
        'ambulance_id', 'driver_id', 'pickup_time', 'arrival_time', 'completion_time',
        'distance', 'charges', 'payment_status', 'bill_id', 'notes',
    ];

    protected $casts = [
        'pickup_time'     => 'datetime',
        'arrival_time'    => 'datetime',
        'completion_time' => 'datetime',
        'charges'         => 'decimal:2',
    ];

    public function request()
    {
        return $this->belongsTo(AmbulanceRequest::class, 'ambulance_request_id');
    }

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

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public static function generateTripNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/AT-(\d+)/', $last->trip_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'AT-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function getDurationAttribute(): ?string
    {
        if ($this->pickup_time && $this->completion_time) {
            $diff = $this->pickup_time->diff($this->completion_time);
            return $diff->h . 'h ' . $diff->i . 'm';
        }
        return null;
    }
}
