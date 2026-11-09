<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffDeviceMapping extends Model
{
    use HasFactory;

    protected $fillable = [
        'staff_id',
        'attendance_device_id',
        'external_user_id',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The enrolled HMS staff member.
     */
    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    /**
     * The attendance device this mapping belongs to.
     */
    public function attendanceDevice()
    {
        return $this->belongsTo(AttendanceDevice::class);
    }

    /**
     * Human-readable status badge.
     */
    public function getStatusBadgeAttribute(): string
    {
        return $this->is_active
            ? '<span class="badge bg-success">Active</span>'
            : '<span class="badge bg-secondary">Inactive</span>';
    }
}
