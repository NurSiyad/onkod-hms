<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Medicine extends Model
{
    protected $fillable = [
        'name', 'category', 'manufacturer', 'unit', 'unit_id',
        'price', 'cost', 'average_cost', 'stock', 'low_stock_threshold',
        'expiry_date', 'status', 'batch_number'
    ];

    protected $casts = ['expiry_date' => 'date'];

    public static $isSyncing = false;

    protected static function booted()
    {
        static::created(function ($medicine) {
            if (static::$isSyncing || \App\Models\InvItem::$isSyncing) return;
            \App\Services\InventoryService::ensureInventoryItemForMedicine($medicine);
        });

        static::updated(function ($medicine) {
            if (static::$isSyncing || \App\Models\InvItem::$isSyncing) return;
            static::$isSyncing = true;
            \App\Models\InvItem::$isSyncing = true;
            try {
                $invItem = \App\Models\InvItem::where('medicine_id', $medicine->id)->first();
                if ($invItem) {
                    $invCategory = \App\Models\InvCategory::firstOrCreate(
                        ['name' => $medicine->category ?: 'General'],
                        ['status' => 'active']
                    );

                    $invItem->update([
                        'name' => $medicine->name,
                        'category_id' => $invCategory->id,
                        'unit_id' => $medicine->unit_id ?: $invItem->unit_id,
                        'purchase_price' => $medicine->cost ?? $invItem->purchase_price,
                        'selling_price' => $medicine->price ?? $invItem->selling_price,
                        'average_cost' => $medicine->average_cost ?? $invItem->average_cost,
                        'status' => $medicine->status == 1 ? 'active' : 'inactive',
                    ]);

                    // When Cost Price is changed, update current active warehouse stock batches
                    if ($medicine->wasChanged('cost') && $medicine->cost !== null) {
                        \App\Models\InvWarehouseStock::where('item_id', $invItem->id)
                            ->where('quantity', '>', 0)
                            ->where(function($q) use ($medicine) {
                                $q->where('batch_number', 'STOCK-SYNC')
                                  ->orWhere('batch_number', $medicine->batch_number)
                                  ->orWhereNull('batch_number');
                            })
                            ->update(['unit_cost' => (float)$medicine->cost]);
                    }
                }
            } finally {
                static::$isSyncing = false;
                \App\Models\InvItem::$isSyncing = false;
            }
        });

        static::saved(function ($medicine) {
            if (static::$isSyncing || \App\Models\InvItem::$isSyncing) return;
            static::$isSyncing = true;
            \App\Models\InvItem::$isSyncing = true;
            try {
                $invItem = \App\Models\InvItem::where('medicine_id', $medicine->id)->first();
                if ($invItem) {
                    $warehouseId = 2; // WH-PHRM
                    $currentWarehouseStock = \App\Models\InvWarehouseStock::where('warehouse_id', $warehouseId)
                        ->where('item_id', $invItem->id)
                        ->sum('quantity');
                    
                    $diff = $medicine->stock - $currentWarehouseStock;
                    if ($diff != 0) {
                        $inventoryService = app(\App\Services\InventoryService::class);
                        if ($diff > 0) {
                            $inventoryService->receiveStock(
                                $warehouseId,
                                $invItem->id,
                                $diff,
                                $medicine->batch_number ?: 'STOCK-SYNC',
                                $medicine->expiry_date ? $medicine->expiry_date->format('Y-m-d') : null,
                                $medicine->cost ?? 0,
                                get_class($medicine),
                                $medicine->id,
                                "Stock sync from legacy medicine record"
                            );
                        } else {
                            $inventoryService->consumeStock(
                                $warehouseId,
                                $invItem->id,
                                -$diff,
                                null,
                                get_class($medicine),
                                $medicine->id,
                                "Stock sync from legacy medicine record"
                            );
                        }
                    }
                }
            } catch (\Throwable $e) {
                \Log::error("Failed to sync legacy medicine stock: " . $e->getMessage());
                if (\Illuminate\Support\Facades\DB::transactionLevel() > 0) {
                    throw $e;
                }
            } finally {
                static::$isSyncing = false;
                \App\Models\InvItem::$isSyncing = false;
            }
        });

        static::deleted(function ($medicine) {
            if (static::$isSyncing || \App\Models\InvItem::$isSyncing) return;
            static::$isSyncing = true;
            \App\Models\InvItem::$isSyncing = true;
            try {
                \App\Models\InvItem::where('medicine_id', $medicine->id)->delete();
            } finally {
                static::$isSyncing = false;
                \App\Models\InvItem::$isSyncing = false;
            }
        });
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function invItem()
    {
        return $this->hasOne(InvItem::class, 'medicine_id');
    }

    public function prescriptionItems()
    {
        return $this->hasMany(PrescriptionItem::class, 'medicine_id');
    }

    public function prescriptions()
    {
        return $this->belongsToMany(Prescription::class, 'prescription_items', 'medicine_id', 'prescription_id')
            ->distinct();
    }

    /**
     * Get the display unit name — from relationship if available, else legacy string column.
     */
    public function getUnitNameAttribute(): string
    {
        return $this->unit?->name ?? ($this->attributes['unit'] ?? ($this->getOriginal('unit') ?? '—'));
    }
}
