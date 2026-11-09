<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodTransfer extends Model
{
    protected $fillable = [
        'transfer_number', 'blood_group', 'from_location',
        'to_location', 'units', 'staff_id', 'transfer_date',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public static function generateTransferNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        $next = ($last && preg_match('/BT-(\d+)/', $last->transfer_number ?? '', $m))
            ? (int) $m[1] + 1
            : (static::count() + 1);
        return 'BT-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
