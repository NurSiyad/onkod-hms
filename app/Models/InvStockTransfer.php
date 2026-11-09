<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvStockTransfer extends Model
{
    use HasFactory;

    protected $table = 'inv_stock_transfers';

    protected $fillable = [
        'serial_number', 'transfer_number', 'from_warehouse_id', 'to_warehouse_id', 'requested_by',
        'approved_by', 'status', 'notes', 'approved_at', 'completed_at'
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'approved_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function fromWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse()
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(InvStockTransferItem::class, 'stock_transfer_id');
    }

    public static function generateTransferNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->transfer_number, 3)) + 1 : 1;
        return 'ST-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge bg-secondary">Draft</span>',
            'approved'  => '<span class="badge bg-info">Approved</span>',
            'completed' => '<span class="badge bg-success">Completed</span>',
            'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
