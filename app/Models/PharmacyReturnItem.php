<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PharmacyReturnItem extends Model
{
    use HasFactory;

    protected $table = 'pharmacy_return_items';

    protected $fillable = [
        'pharmacy_return_id',
        'pharmacy_sale_item_id',
        'medicine_id',
        'inv_item_id',
        'quantity',
        'unit_price',
        'subtotal',
        'unit_cost',
        'condition',
        'batch_number',
        'expiry_date',
        'reason',
    ];

    protected $casts = [
        'quantity'   => 'decimal:2',
        'unit_price' => 'decimal:2',
        'subtotal'   => 'decimal:2',
        'unit_cost'  => 'decimal:4',
        'expiry_date'=> 'date',
    ];

    public function pharmacyReturn()
    {
        return $this->belongsTo(PharmacyReturn::class, 'pharmacy_return_id');
    }

    public function saleItem()
    {
        return $this->belongsTo(PharmacySaleItem::class, 'pharmacy_sale_item_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function invItem()
    {
        return $this->belongsTo(InvItem::class, 'inv_item_id');
    }
}
