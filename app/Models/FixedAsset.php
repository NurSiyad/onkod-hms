<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FixedAsset extends Model
{
    protected $table = 'fixed_assets';

    protected $fillable = [
        'asset_number', 'name', 'category_id', 'asset_type',
        'brand', 'model', 'serial_number', 'barcode_or_qr',
        'purchase_date', 'purchase_cost', 'salvage_value',
        'vendor_id', 'payment_account_id', 'supplier_name',
        'current_value', 'useful_life', 'is_depreciable', 'depreciation_method', 'status',
        'warranty_start', 'warranty_expiry', 'warranty_details',
        'department_id', 'assigned_staff_id',
        'assigned_to', 'assigned_id', 'assigned_location',
        'notes', 'created_by',
    ];

    protected $casts = [
        'purchase_date'    => 'date',
        'warranty_start'   => 'date',
        'warranty_expiry'  => 'date',
        'purchase_cost'    => 'decimal:2',
        'salvage_value'    => 'decimal:2',
        'current_value'    => 'decimal:2',
        'is_depreciable'   => 'boolean',
    ];

    public static function generateAssetNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = $last ? ($last->id + 1) : 1;
        return 'AST-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    // ---------- Relationships ----------
    public function category()
    {
        return $this->belongsTo(AssetCategory::class, 'category_id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function assignedStaff()
    {
        return $this->belongsTo(Staff::class, 'assigned_staff_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments()
    {
        return $this->hasMany(FixedAssetAssignment::class, 'fixed_asset_id')->orderBy('assigned_date', 'desc');
    }

    public function transfers()
    {
        return $this->hasMany(FixedAssetTransfer::class, 'fixed_asset_id')->orderBy('created_at', 'desc');
    }

    public function maintenances()
    {
        return $this->hasMany(FixedAssetMaintenance::class, 'fixed_asset_id')->orderBy('scheduled_date', 'desc');
    }

    public function depreciations()
    {
        return $this->hasMany(FixedAssetDepreciation::class, 'fixed_asset_id')->orderBy('depreciation_date', 'desc');
    }

    public function disposal()
    {
        return $this->hasOne(FixedAssetDisposal::class, 'fixed_asset_id');
    }

    // ---------- Computed Accessors ----------
    public function getAnnualDepreciationAttribute(): float
    {
        if (!$this->useful_life || $this->useful_life <= 0) return 0.0;
        return round(($this->purchase_cost - $this->salvage_value) / $this->useful_life, 2);
    }

    public function getMonthlyDepreciationAttribute(): float
    {
        return round($this->annual_depreciation / 12, 2);
    }

    public function getAccumulatedDepreciationAttribute(): float
    {
        return (float) $this->depreciations()->sum('amount');
    }

    public function getBookValueAttribute(): float
    {
        return max(0, $this->purchase_cost - $this->accumulated_depreciation);
    }

    public function getIsWarrantyExpiringAttribute(): bool
    {
        if (!$this->warranty_expiry) return false;
        return $this->warranty_expiry->diffInDays(now(), false) >= -30 && $this->warranty_expiry->isFuture();
    }

    public function getIsWarrantyExpiredAttribute(): bool
    {
        if (!$this->warranty_expiry) return false;
        return $this->warranty_expiry->isPast();
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'active'            => 'success',
            'in_use'            => 'primary',
            'available'         => 'info',
            'under_maintenance' => 'warning',
            'damaged'           => 'danger',
            'disposed'          => 'secondary',
            'lost'              => 'danger',
            'retired'           => 'secondary',
            default             => 'secondary',
        };
    }

    public function getAssignedTargetLabelAttribute(): string
    {
        if (!$this->assigned_to) return 'Unassigned';

        return match ($this->assigned_to) {
            'department' => 'Department',
            'staff'      => 'Staff Member',
            'ward'       => 'Ward',
            'bed'        => 'Bed',
            'ambulance'  => 'Ambulance',
            'room'       => 'Room',
            default      => ucfirst($this->assigned_to),
        };
    }
}
