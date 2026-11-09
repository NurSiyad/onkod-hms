<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierReturnItem extends Model
{
    use HasFactory;

    protected $table = 'supplier_return_items';

    protected $fillable = [
        'supplier_return_id',
        'inv_item_id',
        'medicine_id',
        'warehouse_id',
        'batch_number',
        'quantity_returned',
        'unit_cost',
        'total_value',
        'purchase_invoice_id',
        'grn_id',
    ];

    protected $casts = [
        'quantity_returned' => 'decimal:2',
        'unit_cost'          => 'decimal:2',
        'total_value'        => 'decimal:2',
    ];

    public function supplierReturn()
    {
        return $this->belongsTo(SupplierReturn::class);
    }

    public function invItem()
    {
        return $this->belongsTo(InvItem::class);
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function purchaseInvoice()
    {
        return $this->belongsTo(PurchaseInvoice::class);
    }

    public function grn()
    {
        return $this->belongsTo(GoodsReceiptNote::class, 'grn_id');
    }
}
