<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvItem extends Model
{
    use HasFactory;

    protected $table = 'inv_items';

    public static $isSyncing = false;

    // Transient properties used during creation/stock synchronization (not database columns)
    public $initial_stock = 0;
    public $initial_expiry_date = null;
    public $initial_batch_number = null;

    protected $fillable = [
        'item_code', 'barcode', 'name', 'generic_name', 'category_id', 'brand',
        'manufacturer', 'unit_id', 'medicine_id', 'reorder_level', 'min_stock',
        'max_stock', 'purchase_price', 'average_cost', 'selling_price',
        'expiry_tracking', 'batch_tracking', 'status', 'notes'
    ];

    protected $appends = ['original_warehouse_id'];

    protected static function booted()
    {
        // When an InvItem is being created without a linked Medicine, auto-create or link one
        // ONLY if the item belongs to a recognized pharmaceutical/medicine category.
        static::creating(function ($item) {
            if (static::$isSyncing || \App\Models\Medicine::$isSyncing) return;
            if (!$item->medicine_id) {
                $category = $item->category_id
                    ? \App\Models\InvCategory::find($item->category_id)
                    : null;

                // Only pharmaceutical items should be synchronized into Medicine Inventory
                if (!$category || !$category->isMedicineCategory()) {
                    return;
                }

                static::$isSyncing = true;
                \App\Models\Medicine::$isSyncing = true;
                try {
                    $linkedIds = \App\Models\InvItem::whereNotNull('medicine_id')->pluck('medicine_id')->toArray();
                    $medicine = \App\Models\Medicine::where('name', $item->name)
                        ->whereNotIn('id', $linkedIds)
                        ->first();

                    if (!$medicine) {
                        $unit = $item->unit_id
                            ? \App\Models\Unit::find($item->unit_id)
                            : null;

                        $medicine = \App\Models\Medicine::create([
                            'name'         => $item->name,
                            'category'     => $category->name,
                            'manufacturer' => $item->manufacturer,
                            'unit'         => $unit ? $unit->name : 'pcs',
                            'unit_id'      => $item->unit_id ?? 1,
                            'price'        => $item->selling_price ?? 0,
                            'cost'         => $item->purchase_price ?? 0,
                            'average_cost' => $item->average_cost ?? $item->purchase_price ?? 0,
                            'stock'        => 0,
                            'status'       => $item->status === 'active' ? 1 : 0,
                            // Pass batch/expiry meta so Medicine record is fully populated;
                            // actual warehouse stock is set by InvItemController after creation.
                            'batch_number' => $item->initial_batch_number ?: ($item->initial_expiry_date ? 'STOCK-SYNC' : null),
                            'expiry_date'  => $item->initial_expiry_date ?? null,
                        ]);
                    }

                    $item->medicine_id = $medicine->id;
                } finally {
                    static::$isSyncing = false;
                    \App\Models\Medicine::$isSyncing = false;
                }
            }
        });

        // When an InvItem is updated, sync changes to the linked Medicine.
        static::updated(function ($item) {
            if (static::$isSyncing || \App\Models\Medicine::$isSyncing) return;
            if (!$item->medicine_id) return;

            static::$isSyncing = true;
            \App\Models\Medicine::$isSyncing = true;
            try {
                $medicine = \App\Models\Medicine::find($item->medicine_id);
                if ($medicine) {
                    $category = $item->category_id
                        ? \App\Models\InvCategory::find($item->category_id)
                        : null;
                    $unit = $item->unit_id
                        ? \App\Models\Unit::find($item->unit_id)
                        : null;

                    $syncData = [
                        'name'         => $item->name,
                        'category'     => $category ? $category->name : 'General',
                        'manufacturer' => $item->manufacturer,
                        'unit'         => $unit ? $unit->name : 'pcs',
                        'unit_id'      => $item->unit_id ?? $medicine->unit_id,
                        'price'        => $item->selling_price ?? $medicine->price,
                        'cost'         => $item->purchase_price ?? $medicine->cost,
                        'average_cost' => $item->average_cost ?? $medicine->average_cost,
                    ];

                    // Item 20 fix: only propagate status to Medicine when the InvItem status
                    // column itself was deliberately changed by the caller.
                    // This prevents average-cost updates (e.g. from updateAverageCost() in
                    // InventoryService) from inadvertently setting Medicine.status = 0 (Inactive)
                    // when inv_items.status is null/empty rather than the literal string 'active'.
                    if ($item->wasChanged('status')) {
                        $syncData['status'] = $item->status === 'active' ? 1 : 0;
                    }

                    $medicine->update($syncData);
                }
            } finally {
                static::$isSyncing = false;
                \App\Models\Medicine::$isSyncing = false;
            }
        });

        // When an InvItem is deleted, delete the linked Medicine (if safe).
        static::deleted(function ($item) {
            if (static::$isSyncing || \App\Models\Medicine::$isSyncing) return;
            if (!$item->medicine_id) return;

            static::$isSyncing = true;
            \App\Models\Medicine::$isSyncing = true;
            try {
                // Only delete if not referenced in pharmacy sales
                $inUse = \App\Models\PharmacySaleItem::where('medicine_id', $item->medicine_id)->exists();
                if (!$inUse) {
                    \App\Models\Medicine::where('id', $item->medicine_id)->delete();
                }
            } finally {
                static::$isSyncing = false;
                \App\Models\Medicine::$isSyncing = false;
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(InvCategory::class, 'category_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id');
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class, 'medicine_id');
    }

    public function stocks()
    {
        return $this->hasMany(InvWarehouseStock::class, 'item_id');
    }

    public function movements()
    {
        return $this->hasMany(InvStockMovement::class, 'item_id');
    }

    public function getOriginalWarehouseIdAttribute(): ?int
    {
        // 1. Earliest stock-in / registration stock movement for this item
        $firstMovement = InvStockMovement::where('item_id', $this->id)
            ->whereIn('movement_type', ['stock_in', 'opening_balance', 'transfer_in', 'adjustment_in'])
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if ($firstMovement && $firstMovement->warehouse_id) {
            return (int) $firstMovement->warehouse_id;
        }

        // 2. Any earliest stock movement for this item
        $anyMovement = InvStockMovement::where('item_id', $this->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->first();

        if ($anyMovement && $anyMovement->warehouse_id) {
            return (int) $anyMovement->warehouse_id;
        }

        // 3. Current or historical warehouse stock record
        $stock = InvWarehouseStock::where('item_id', $this->id)
            ->orderBy('id', 'asc')
            ->first();

        if ($stock && $stock->warehouse_id) {
            return (int) $stock->warehouse_id;
        }

        // 4. If linked to a Medicine record, medicines belong to Pharmacy Store (WH-PHRM)
        if ($this->medicine_id) {
            $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
            if ($pharmWare) {
                return (int) $pharmWare->id;
            }
        }

        return null;
    }

    public function originalWarehouse()
    {
        $warehouseId = $this->original_warehouse_id;
        return $warehouseId ? Warehouse::find($warehouseId) : null;
    }

    public static function generateItemCode(): string
    {
        $last = static::orderByDesc('id')->first();
        $num  = $last ? ((int) substr($last->item_code, 5)) + 1 : 1;
        return 'ITEM-' . str_pad($num, 5, '0', STR_PAD_LEFT);
    }
}
