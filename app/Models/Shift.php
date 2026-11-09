<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'start_time', 'end_time', 'days_applicable', 'description', 'status'];

    protected $casts = [
        'days_applicable' => 'array',
        'status'          => 'boolean',
    ];

    public function staff()
    {
        return $this->hasMany(Staff::class);
    }

    public function getDurationAttribute(): string
    {
        return $this->start_time . ' – ' . $this->end_time;
    }
}
