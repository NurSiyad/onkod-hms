<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvStockMovement extends Model
{
    use HasFactory;

    protected $table = 'inv_stock_movements';

    // Disable default Eloquent timestamps since we use custom created_at timestamp
    public $timestamps = false;

    // Explicitly cast created_at to Carbon even though timestamps are disabled
    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected $fillable = [
        'movement_number', 'warehouse_id', 'item_id', 'batch_number',
        'movement_type', 'quantity', 'before_quantity', 'after_quantity',
        'unit_cost', 'total_value', 'reference_type', 'reference_id',
        'notes', 'created_by', 'created_at'
    ];

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class, 'warehouse_id');
    }

    public function item()
    {
        return $this->belongsTo(InvItem::class, 'item_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public static function generateMovementNumber(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->movement_number, 5)) + 1 : 1;
        return 'IMOV-' . str_pad($num, 7, '0', STR_PAD_LEFT);
    }
}
