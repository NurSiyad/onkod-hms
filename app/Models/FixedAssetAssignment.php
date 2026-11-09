<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAssetAssignment extends Model
{
    protected $table = 'fixed_asset_assignments';

    protected $fillable = [
        'fixed_asset_id', 'assigned_to', 'assigned_id', 'assigned_location',
        'assigned_date', 'returned_date', 'assigned_by', 'notes',
    ];

    protected $casts = [
        'assigned_date'  => 'date',
        'returned_date'  => 'date',
    ];

    public function asset()
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function assigner()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** Resolve the target entity label dynamically */
    public function getTargetLabelAttribute(): string
    {
        return match ($this->assigned_to) {
            'department' => optional(Department::find($this->assigned_id))->name ?? 'N/A',
            'staff'      => optional(Staff::find($this->assigned_id))->full_name ?? 'N/A',
            'ward'       => optional(Ward::find($this->assigned_id))->name ?? 'N/A',
            'bed'        => ($bed = Bed::find($this->assigned_id)) ? "Bed {$bed->bed_number}" : 'N/A',
            'ambulance'  => optional(Ambulance::find($this->assigned_id))->vehicle_number ?? 'N/A',
            'room'       => $this->assigned_location ?? 'Room',
            default      => $this->assigned_location ?? 'N/A',
        };
    }
}
