<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetType extends Model
{
    protected $table = 'fixed_asset_types';

    protected $fillable = [
        'name', 'code', 'description', 'status',
    ];

    public function assets()
    {
        return $this->hasMany(FixedAsset::class, 'asset_type', 'code');
    }
}
