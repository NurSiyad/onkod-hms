<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountRoleLimit extends Model
{
    protected $fillable = [
        'role_id',
        'user_id',
        'max_discount_percent',
        'max_discount_amount',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'max_discount_percent' => 'decimal:2',
        'max_discount_amount'  => 'decimal:2',
        'is_active'            => 'boolean',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
