<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\DocumentSequenceService;

class PharmacyReturn extends Model
{
    use HasFactory;

    protected $table = 'pharmacy_returns';

    protected $fillable = [
        'serial_number',
        'return_number',
        'pharmacy_sale_id',
        'patient_id',
        'return_date',
        'return_reason',
        'notes',
        'status',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'refund_amount',
        'refund_account_id',
        'refund_type',
        'journal_entry_id',
        'payment_transaction_id',
        'created_by',
    ];

    protected $casts = [
        'return_date'     => 'date',
        'subtotal'        => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount'      => 'decimal:2',
        'total_amount'    => 'decimal:2',
        'refund_amount'   => 'decimal:2',
    ];

    public static function nextSerialNumber(): int
    {
        return DocumentSequenceService::nextSerialNumber(static::class);
    }

    public static function generateReturnNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        if ($last && preg_match('/PR-(\d+)/', $last->return_number ?? '', $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = (static::count() ?: 0) + 1;
        }
        return 'PR-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }

    public function sale()
    {
        return $this->belongsTo(PharmacySale::class, 'pharmacy_sale_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function items()
    {
        return $this->hasMany(PharmacyReturnItem::class, 'pharmacy_return_id');
    }

    public function refundAccount()
    {
        return $this->belongsTo(Account::class, 'refund_account_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(ErpJournalEntry::class, 'journal_entry_id');
    }

    public function paymentTransaction()
    {
        return $this->belongsTo(AccountTransaction::class, 'payment_transaction_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
