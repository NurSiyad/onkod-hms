<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbulanceMaintenance extends Model
{
    protected $fillable = [
        'ambulance_id', 'service_date', 'maintenance_type',
        'cost', 'next_service_date', 'vendor', 'notes',
    ];

    protected $casts = [
        'service_date'      => 'date',
        'next_service_date' => 'date',
        'cost'              => 'decimal:2',
    ];

    public function ambulance()
    {
        return $this->belongsTo(Ambulance::class);
    }
}
