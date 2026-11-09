<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubPaymentAllocation extends Model
{
    protected $table = 'sub_payment_allocations';

    protected $fillable = [
        'payment_id',
        'subscription_id',
        'amount',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function payment(): BelongsTo
    {
        return $this->belongsTo(SubPayment::class, 'payment_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(SubSubscription::class, 'subscription_id');
    }
}
