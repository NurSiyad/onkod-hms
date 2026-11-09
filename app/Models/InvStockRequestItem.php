<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvStockRequestItem extends Model
{
    use HasFactory;

    protected $table = 'inv_stock_request_items';

    protected $fillable = [
        'stock_request_id', 'item_id', 'requested_quantity', 'issued_quantity', 'unit_cost', 'notes'
    ];

    public function request()
    {
        return $this->belongsTo(InvStockRequest::class, 'stock_request_id');
    }

    public function item()
    {
        return $this->belongsTo(InvItem::class, 'item_id');
    }
}
