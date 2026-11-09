<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $table = 'inv_warehouses';

    protected $fillable = [
        'warehouse_code', 'name', 'location', 'manager_id', 'status', 'description'
    ];

    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function stocks()
    {
        return $this->hasMany(InvWarehouseStock::class, 'warehouse_id');
    }

    public function movements()
    {
        return $this->hasMany(InvStockMovement::class, 'warehouse_id');
    }
}
