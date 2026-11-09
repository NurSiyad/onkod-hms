<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvStockTransferItem extends Model
{
    use HasFactory;

    protected $table = 'inv_stock_transfer_items';

    protected $fillable = [
        'stock_transfer_id', 'item_id', 'batch_number', 'quantity', 'unit_cost'
    ];

    public function transfer()
    {
        return $this->belongsTo(InvStockTransfer::class, 'stock_transfer_id');
    }

    public function item()
    {
        return $this->belongsTo(InvItem::class, 'item_id');
    }
}
