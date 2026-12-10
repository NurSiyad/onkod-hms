<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiologyServiceType extends Model
{
    protected $table = 'radiology_service_types';

    protected $fillable = [
        'name',
        'code',
        'price',
        'status',
    ];

    protected $casts = [
        'price'  => 'decimal:2',
        'status' => 'boolean',
    ];
}
