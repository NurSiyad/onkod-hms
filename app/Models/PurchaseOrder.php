<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'serial_number', 'po_number', 'vendor_id', 'requisition_id', 'order_date', 'expected_delivery_date',
        'status', 'subtotal', 'discount', 'tax', 'total', 'notes', 'currency', 'created_by',
        'approved_by', 'approved_at'
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'order_date'              => 'date',
        'expected_delivery_date'  => 'date',
        'approved_at'             => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function requisition()
    {
        return $this->belongsTo(PurchaseRequisition::class, 'requisition_id');
    }

    public function items()
    {
        return $this->hasMany(PurchaseOrderItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function invoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function goodsReceiptNotes()
    {
        return $this->hasMany(GoodsReceiptNote::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'      => '<span class="badge bg-secondary">Draft</span>',
            'approved'   => '<span class="badge bg-success">Approved</span>',
            'sent'       => '<span class="badge bg-primary">Sent to Vendor</span>',
            'received'   => '<span class="badge bg-success">Received</span>',
            'partial'    => '<span class="badge bg-info text-dark">Partially Received</span>',
            'closed'     => '<span class="badge bg-dark">Closed</span>',
            'cancelled'  => '<span class="badge bg-danger">Cancelled</span>',
            default      => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public static function generatePoNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->po_number, 3)) + 1 : 1;
        return 'PO-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }
}
