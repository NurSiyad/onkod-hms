<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ErpAccountGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'type', 'description', 'is_system'
    ];

    protected $casts = [
        'is_system' => 'boolean'
    ];

    public function accounts()
    {
        return $this->hasMany(Account::class, 'group_id');
    }
}
