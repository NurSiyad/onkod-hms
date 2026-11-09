<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Designation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'status',
    ];

    /**
     * Count staff members who carry this designation string.
     * Note: staff.designation stores the name string (not an FK).
     */
    public function staff()
    {
        return $this->hasMany(Staff::class, 'designation', 'name');
    }

    /**
     * Scope: only active designations.
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
