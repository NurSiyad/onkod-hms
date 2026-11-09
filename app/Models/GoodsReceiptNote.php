<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial_number', 'grn_number', 'purchase_order_id', 'vendor_id', 'receipt_date',
        'received_by', 'delivery_note_number', 'vehicle_number',
        'status', 'approved_by', 'approved_at', 'remarks', 'created_by'
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'receipt_date' => 'date',
        'approved_at'  => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public static function generateGrnNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->grn_number, 4)) + 1 : 1;
        return 'GRN-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge bg-secondary">Draft</span>',
            'confirmed' => '<span class="badge bg-warning text-dark">Confirmed</span>',
            'approved'  => '<span class="badge bg-success">Approved</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
