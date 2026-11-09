<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BloodInventory extends Model
{
    protected $fillable = [
        'blood_group', 'quantity', 'available_units', 'reserved_units',
        'issued_units', 'expired_units', 'storage_location',
    ];

    public static function addUnits(string $bloodGroup, int $units): void
    {
        static::where('blood_group', $bloodGroup)->increment('available_units', $units);
        static::where('blood_group', $bloodGroup)->increment('quantity', $units);
    }

    public static function deductUnits(string $bloodGroup, int $units): void
    {
        static::where('blood_group', $bloodGroup)->decrement('available_units', $units);
        static::where('blood_group', $bloodGroup)->increment('issued_units', $units);
    }

    public static function reserveUnits(string $bloodGroup, int $units): void
    {
        static::where('blood_group', $bloodGroup)->decrement('available_units', $units);
        static::where('blood_group', $bloodGroup)->increment('reserved_units', $units);
    }

    public static function releaseReserved(string $bloodGroup, int $units): void
    {
        static::where('blood_group', $bloodGroup)->decrement('reserved_units', $units);
        static::where('blood_group', $bloodGroup)->increment('available_units', $units);
    }

    public function getLowStockAttribute(): bool
    {
        return $this->available_units <= 5;
    }

    public static function bloodGroups(): array
    {
        return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
    }
}
