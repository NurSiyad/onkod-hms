<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorPayment extends Model
{
    use HasFactory;

    /**
     * Keep the Accounts Payable ledger balance (code 201000) in sync on every
     * payment save or delete — critical for payments recorded without an account_id
     * (which produce no journal entries and therefore no automatic recalculation).
     */
    protected static function booted(): void
    {
        $syncVendorBalance = function ($payment) {
            try {
                // Sync vendor balance_due (denormalized field for quick display).
                // Account->balance (AP 201000) is derived live from journal lines — no save needed.
                if ($payment && $payment->vendor_id) {
                    $vendor = \App\Models\Vendor::find($payment->vendor_id);
                    if ($vendor) {
                        $vendor->balance_due = $vendor->outstanding_balance;
                        $vendor->saveQuietly();
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Vendor sync (VendorPayment) failed: ' . $e->getMessage());
            }
        };
        static::saved($syncVendorBalance);
        static::deleted($syncVendorBalance);
    }

    protected $fillable = [
        'serial_number', 'vendor_id', 'purchase_invoice_id', 'allocated_invoices', 'amount', 'payment_date',
        'payment_method', 'account_id', 'reference_number', 'notes', 'created_by',
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function invoice()
    {
        return $this->belongsTo(PurchaseInvoice::class, 'purchase_invoice_id');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
