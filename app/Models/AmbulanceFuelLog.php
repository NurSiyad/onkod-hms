<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AmbulanceFuelLog extends Model
{
    protected $fillable = [
        'ambulance_id', 'fuel_amount', 'cost', 'date', 'odometer_reading',
    ];

    protected $casts = [
        'date'       => 'date',
        'fuel_amount'=> 'decimal:2',
        'cost'       => 'decimal:2',
    ];

    public function ambulance()
    {
        return $this->belongsTo(Ambulance::class);
    }
}
