<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SupplierReturnAsset extends Model
{
    use HasFactory;

    protected $table = 'supplier_return_assets';

    protected $fillable = [
        'supplier_return_id',
        'fixed_asset_id',
        'purchase_cost',
        'accumulated_depreciation',
        'net_book_value',
        'return_value',
        'disposal_id',
    ];

    protected $casts = [
        'purchase_cost'            => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'net_book_value'           => 'decimal:2',
        'return_value'             => 'decimal:2',
    ];

    public function supplierReturn()
    {
        return $this->belongsTo(SupplierReturn::class);
    }

    public function fixedAsset()
    {
        return $this->belongsTo(FixedAsset::class);
    }

    public function disposal()
    {
        return $this->belongsTo(FixedAssetDisposal::class, 'disposal_id');
    }
}
