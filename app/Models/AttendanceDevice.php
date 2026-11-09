<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_identifier',
        'device_name',
        'model_name',
        'status',
    ];

    /**
     * One device → many staff mappings.
     */
    public function staffMappings()
    {
        return $this->hasMany(StaffDeviceMapping::class);
    }

    /**
     * Convenience: only active mappings.
     */
    public function activeStaffMappings()
    {
        return $this->hasMany(StaffDeviceMapping::class)->where('is_active', true);
    }

    /**
     * Human-readable status badge.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'   => '<span class="badge bg-success">Active</span>',
            'inactive' => '<span class="badge bg-secondary">Inactive</span>',
            default    => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
