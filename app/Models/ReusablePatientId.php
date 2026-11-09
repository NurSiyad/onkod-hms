<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReusablePatientId extends Model
{
    protected $fillable = [
        'patient_id',
        'reason',
    ];
}
