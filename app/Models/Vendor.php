<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_code', 'name', 'company_name', 'contact_person',
        'phone', 'email', 'address', 'tax_number', 'payment_terms',
        'opening_balance', 'balance_due', 'credit_limit', 'category', 'status', 'notes',
    ];

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function purchaseInvoices()
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function payments()
    {
        return $this->hasMany(VendorPayment::class);
    }

    /**
     * Dynamic outstanding balance:
     *   SUM(invoice total − paid_amount) for approved, unpaid/partial invoices
     *   MINUS SUM(completed supplier return total_value) for this vendor.
     *
     * This ensures that when a supplier return is completed (goods sent back,
     * AP debited), the vendor's balance is immediately reduced without needing
     * a manual payment entry.
     */
    public function getOutstandingBalanceAttribute(): float
    {
        $invoiceOutstanding = (float) \Illuminate\Support\Facades\DB::table('purchase_invoices')
            ->where('vendor_id', $this->id)
            ->where('status', 'approved')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as outstanding')
            ->value('outstanding');

        $returnedValue = (float) \Illuminate\Support\Facades\DB::table('supplier_returns')
            ->where('vendor_id', $this->id)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(total_value), 0) as returned')
            ->value('returned');

        return max(0.0, $invoiceOutstanding - $returnedValue);
    }

    /**
     * Override the DB column accessor so that $vendor->balance_due always
     * returns the live dynamic value rather than the potentially stale column.
     */
    public function getBalanceDueAttribute(): float
    {
        return $this->outstanding_balance;
    }

    public static function generateVendorCode(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->vendor_code, 4)) + 1 : 1;
        return 'VND-' . str_pad($num, 4, '0', STR_PAD_LEFT);
    }
}
