<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RadiologyServiceType extends Model
{
    protected $table = 'radiology_service_types';

    protected $fillable = [
        'name',
        'code',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];
}
