<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAssetMaintenance extends Model
{
    protected $table = 'fixed_asset_maintenances';

    protected $fillable = [
        'maintenance_number', 'fixed_asset_id', 'maintenance_type',
        'technician_staff_id', 'technician_name',
        'scheduled_date', 'completion_date', 'cost', 'status', 'notes',
        'created_by',
    ];

    protected $casts = [
        'scheduled_date'   => 'date',
        'completion_date'  => 'date',
        'cost'             => 'decimal:2',
    ];

    public static function generateMaintenanceNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'MX-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function asset()
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function technicianStaff()
    {
        return $this->belongsTo(Staff::class, 'technician_staff_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'scheduled'   => 'info',
            'in_progress' => 'warning',
            'completed'   => 'success',
            'closed'      => 'secondary',
            default       => 'secondary',
        };
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->maintenance_type) {
            'preventive'  => 'info',
            'corrective'  => 'warning',
            'emergency'   => 'danger',
            default       => 'secondary',
        };
    }
}
