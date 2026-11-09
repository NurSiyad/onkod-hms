<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseInvoice extends Model
{
    use HasFactory;

    /**
     * Keep the Accounts Payable ledger balance (code 201000) in sync with
     * the actual total of all purchase invoices minus all vendor payments.
     * This fires on every save and delete so the COA is always accurate.
     */
    protected static function booted(): void
    {
        $syncVendorBalance = function ($invoice) {
            try {
                // Sync vendor balance_due (denormalized field for quick display).
                // Account->balance (AP 201000) is derived live from journal lines — no save needed.
                if ($invoice && $invoice->vendor_id) {
                    $vendor = \App\Models\Vendor::find($invoice->vendor_id);
                    if ($vendor) {
                        $vendor->balance_due = $vendor->outstanding_balance;
                        $vendor->saveQuietly();
                    }
                }
            } catch (\Exception $e) {
                \Log::warning('Vendor sync (PurchaseInvoice) failed: ' . $e->getMessage());
            }
        };
        static::saved($syncVendorBalance);
        static::deleted($syncVendorBalance);
    }

    protected $fillable = [
        'serial_number', 'invoice_number', 'vendor_id', 'purchase_order_id', 'invoice_date', 'due_date',
        'subtotal', 'discount', 'tax', 'total', 'paid_amount',
        'payment_status', 'status', 'approved_by', 'approved_at',
        'account_id', 'discount_account_id', 'notes', 'created_by',
    ];

    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'invoice_date' => 'date',
        'due_date'     => 'date',
        'approved_at'  => 'datetime',
    ];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function discountAccount()
    {
        return $this->belongsTo(Account::class, 'discount_account_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function vendorPayments()
    {
        return $this->hasMany(VendorPayment::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function recalculatePaymentStatus(): string
    {
        $total = (float) $this->total;
        $paid  = (float) $this->paid_amount;
        if ($paid >= $total && $total > 0) {
            return 'paid';
        } elseif ($paid > 0) {
            return 'partial';
        } else {
            return 'unpaid';
        }
    }

    public function getOutstandingAttribute(): float
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match($this->status) {
            'pending'  => '<span class="badge bg-warning text-dark">Pending</span>',
            'approved' => '<span class="badge bg-success">Approved</span>',
            'rejected' => '<span class="badge bg-danger">Rejected</span>',
            default    => '<span class="badge bg-secondary">' . ucfirst($this->status) . '</span>',
        };
    }

    public function getPaymentStatusBadgeAttribute(): string
    {
        return match($this->payment_status) {
            'unpaid'  => '<span class="badge bg-danger">Unpaid</span>',
            'partial' => '<span class="badge bg-warning text-dark">Partial</span>',
            'paid'    => '<span class="badge bg-success">Paid</span>',
            default   => '<span class="badge bg-secondary">' . ucfirst($this->payment_status) . '</span>',
        };
    }

    public static function generateInvoiceNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->invoice_number, 4)) + 1 : 1;
        return 'INV-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Unified calculations source of truth for outstanding payables.
     * Outstanding Payables = SUM(total - paid_amount) for approved invoices that are unpaid or partial.
     */
    public static function getOutstandingPayables(): float
    {
        $outstanding = \Illuminate\Support\Facades\DB::table('purchase_invoices')
            ->where('status', 'approved')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as outstanding')
            ->value('outstanding');
        return (float) ($outstanding ?? 0);
    }
}
