<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PharmacySaleItem extends Model
{
    use HasFactory;

    protected $fillable = ['pharmacy_sale_id', 'medicine_id', 'quantity', 'unit_price', 'subtotal'];

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function sale()
    {
        return $this->belongsTo(PharmacySale::class, 'pharmacy_sale_id');
    }

    public function returnItems()
    {
        return $this->hasMany(PharmacyReturnItem::class, 'pharmacy_sale_item_id');
    }

    public function returnedQuantity(): float
    {
        return (float) $this->returnItems()
            ->whereHas('pharmacyReturn', function ($q) {
                $q->where('status', 'completed');
            })
            ->sum('quantity');
    }

    public function returnableQuantity(): float
    {
        return max(0.00, (float) $this->quantity - $this->returnedQuantity());
    }
}
