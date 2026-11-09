<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseRequisitionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_requisition_id', 'item_name', 'description',
        'quantity', 'unit', 'estimated_unit_price', 'medicine_id'
    ];

    public function requisition()
    {
        return $this->belongsTo(PurchaseRequisition::class, 'purchase_requisition_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }
}
