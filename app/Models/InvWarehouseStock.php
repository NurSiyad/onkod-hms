<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvWarehouseStock extends Model
{
    use HasFactory;

    protected $table = 'inv_warehouse_stock';

    protected $fillable = [
        'warehouse_id', 'item_id', 'batch_number', 'manufacturing_date',
        'expiry_date', 'quantity', 'reserved_quantity', 'unit_cost'
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'manufacturing_date' => 'date',
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function item()
    {
        return $this->belongsTo(InvItem::class, 'item_id');
    }

    protected static function booted()
    {
        $sync = function ($stock) {
            try {
                $item = InvItem::find($stock->item_id);
                if ($item && $item->medicine_id) {
                    $totalStock = static::where('item_id', $stock->item_id)->sum('quantity');
                    Medicine::where('id', $item->medicine_id)->update(['stock' => $totalStock]);
                }
            } catch (\Exception $e) {
                \Log::warning("InvWarehouseStock sync failed: " . $e->getMessage());
            }
        };

        static::saved($sync);
        static::deleted($sync);
    }
}
