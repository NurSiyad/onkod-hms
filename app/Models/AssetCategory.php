<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetCategory extends Model
{
    protected $table = 'fixed_asset_categories';

    protected $fillable = [
        'name', 'description',
        'asset_account_id', 'accum_depreciation_account_id', 'depreciation_expense_account_id', 'payment_account_id',
        'status',
    ];

    public function assets()
    {
        return $this->hasMany(FixedAsset::class, 'category_id');
    }

    public function assetAccount()
    {
        return $this->belongsTo(Account::class, 'asset_account_id');
    }

    public function accumDepreciationAccount()
    {
        return $this->belongsTo(Account::class, 'accum_depreciation_account_id');
    }

    public function depreciationExpenseAccount()
    {
        return $this->belongsTo(Account::class, 'depreciation_expense_account_id');
    }

    public function paymentAccount()
    {
        return $this->belongsTo(Account::class, 'payment_account_id');
    }
}
