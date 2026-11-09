<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAssetTransfer extends Model
{
    protected $table = 'fixed_asset_transfers';

    protected $fillable = [
        'fixed_asset_id',
        'from_type', 'from_id', 'from_location',
        'to_type', 'to_id', 'to_location',
        'transfer_date', 'reason', 'status',
        'requested_by', 'approved_by', 'approved_at',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'approved_at'   => 'datetime',
    ];

    public function asset()
    {
        return $this->belongsTo(FixedAsset::class, 'fixed_asset_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'pending'  => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default    => 'secondary',
        };
    }

    public function getFromLabelAttribute(): string
    {
        return $this->resolveLabel($this->from_type, $this->from_id, $this->from_location);
    }

    public function getToLabelAttribute(): string
    {
        return $this->resolveLabel($this->to_type, $this->to_id, $this->to_location);
    }

    private function resolveLabel(?string $type, ?int $id, ?string $location): string
    {
        if (!$type) return 'N/A';
        return match ($type) {
            'department' => optional(Department::find($id))->name ?? 'N/A',
            'staff'      => optional(Staff::find($id))->name ?? 'N/A',
            'ward'       => optional(Ward::find($id))->name ?? 'N/A',
            'warehouse'  => optional(Warehouse::find($id))->name ?? 'N/A',
            default      => $location ?? ucfirst($type),
        };
    }
}
