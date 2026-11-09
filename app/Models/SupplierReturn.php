<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\DocumentSequenceService;

class SupplierReturn extends Model
{
    use HasFactory;

    protected $table = 'supplier_returns';

    protected $fillable = [
        'serial_number',
        'return_number',
        'return_type',
        'vendor_id',
        'purchase_invoice_id',
        'grn_id',
        'return_date',
        'return_reason',
        'notes',
        'status',
        'total_value',
        'journal_entry_id',
        'created_by',
        'completed_by',
        'completed_at',
    ];

    protected $casts = [
        'return_date'  => 'date',
        'completed_at' => 'datetime',
        'total_value'  => 'decimal:2',
    ];

    public static function nextSerialNumber(): int
    {
        return DocumentSequenceService::nextSerialNumber(static::class);
    }

    public static function generateReturnNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->return_number, 4)) + 1 : 1;
        return 'RET-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function grn()
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'grn_id');
    }

    public function items()
    {
        return $this->hasMany(SupplierReturnItem::class);
    }

    public function assetReturn()
    {
        return $this->hasOne(SupplierReturnAsset::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'draft'     => '<span class="badge bg-secondary">Draft</span>',
            'completed' => '<span class="badge bg-success">Completed</span>',
            'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
            default     => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }
}
