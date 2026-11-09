<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class PharmacySale extends Model
{
    use HasFactory, Archivable;

    protected $fillable = [
        'serial_number', 'patient_id', 'invoice_number', 'sale_date', 'total_amount',
        'tax_amount', 'discount_amount', 'paid_amount', 'tax_percent',
        'account_id', 'discount_account_id', 'sold_by', 'status'
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function items()
    {
        return $this->hasMany(PharmacySaleItem::class);
    }

    public function returns()
    {
        return $this->hasMany(PharmacyReturn::class, 'pharmacy_sale_id');
    }

    public function returnedTotal(): float
    {
        return (float) $this->returns()->where('status', 'completed')->sum('total_amount');
    }

    public function returnableTotal(): float
    {
        return max(0.00, (float) $this->total_amount - $this->returnedTotal());
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function discountAccount()
    {
        return $this->belongsTo(Account::class, 'discount_account_id');
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'sold_by');
    }

    /**
     * Generate a sequential invoice number in the format SAL-00001.
     */
    public static function generateInvoiceNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        if ($last && preg_match('/SAL-(\d+)/', $last->invoice_number ?? '', $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = (static::count() ?: 0) + 1;
        }
        return 'SAL-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
