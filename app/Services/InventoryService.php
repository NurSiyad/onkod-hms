<?php

namespace App\Services;

use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Models\InvStockMovement;
use App\Models\Medicine;
use App\Models\Warehouse;
use App\Models\GoodsReceiptNote;
use App\Models\InvStockRequest;
use App\Models\InvStockTransfer;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    /**
     * Receive stock into a warehouse.
     */
    public function receiveStock(
        int $warehouseId,
        int $itemId,
        float $quantity,
        ?string $batchNumber = null,
        ?string $expiryDate = null,
        float $unitCost = 0,
        ?string $refType = null,
        ?int $refId = null,
        ?string $notes = null,
        string $movementType = 'stock_in'
    ): InvStockMovement {
        if ($quantity <= 0) {
            throw new Exception("Received quantity must be positive.");
        }

        return DB::transaction(function () use ($warehouseId, $itemId, $quantity, $batchNumber, $expiryDate, $unitCost, $refType, $refId, $notes, $movementType) {
            $item = InvItem::findOrFail($itemId);

            // Fetch current warehouse stock
            $stock = InvWarehouseStock::where('warehouse_id', $warehouseId)
                ->where('item_id', $itemId)
                ->where('batch_number', $batchNumber)
                ->first();

            $beforeQty = $stock ? $stock->quantity : 0;
            $afterQty = $beforeQty + $quantity;

            if ($stock) {
                $stock->update([
                    'quantity' => $afterQty,
                    'unit_cost' => $unitCost > 0 ? $unitCost : $stock->unit_cost,
                    'expiry_date' => $expiryDate ?: $stock->expiry_date,
                ]);
            } else {
                $stock = InvWarehouseStock::create([
                    'warehouse_id' => $warehouseId,
                    'item_id' => $itemId,
                    'batch_number' => $batchNumber,
                    'expiry_date' => $expiryDate,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                ]);
            }

            // Create movement record
            $movement = InvStockMovement::create([
                'movement_number' => InvStockMovement::generateMovementNumber(),
                'warehouse_id' => $warehouseId,
                'item_id' => $itemId,
                'batch_number' => $batchNumber,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'before_quantity' => $beforeQty,
                'after_quantity' => $afterQty,
                'unit_cost' => $stock->unit_cost,
                'total_value' => $quantity * $stock->unit_cost,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'notes' => $notes,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            // Update average cost in item master
            $this->updateAverageCost($itemId);

            // Sync legacy medicine stock if linked
            $this->syncMedicineStock($itemId);

            return $movement;
        });
    }

    /**
     * Consume stock from a warehouse.
     */
    public function consumeStock(
        int $warehouseId,
        int $itemId,
        float $quantity,
        ?string $batchNumber = null,
        ?string $refType = null,
        ?int $refId = null,
        ?string $notes = null,
        string $movementType = 'stock_out'
    ): InvStockMovement {
        if ($quantity <= 0) {
            throw new Exception("Consumed quantity must be positive.");
        }

        return DB::transaction(function () use ($warehouseId, $itemId, $quantity, $batchNumber, $refType, $refId, $notes, $movementType) {
            $item = InvItem::findOrFail($itemId);

            if ($batchNumber) {
                $stock = InvWarehouseStock::where('warehouse_id', $warehouseId)
                    ->where('item_id', $itemId)
                    ->where('batch_number', $batchNumber)
                    ->first();

                if (!$stock || $stock->quantity < $quantity) {
                    $avail = $stock ? $stock->quantity : 0;
                    throw new Exception("Insufficient stock for item {$item->name} (Batch: {$batchNumber}) in warehouse. Requested: {$quantity}, Available: {$avail}");
                }

                $beforeQty = $stock->quantity;
                $afterQty = $beforeQty - $quantity;

                $stock->update(['quantity' => $afterQty]);
                $unitCost = $stock->unit_cost;
            } else {
                // Auto-deduct from batches with stock (FIFO/FEFO order preferred)
                $stocks = InvWarehouseStock::where('warehouse_id', $warehouseId)
                    ->where('item_id', $itemId)
                    ->where('quantity', '>', 0)
                    ->orderBy('expiry_date', 'asc') // FEFO
                    ->orderBy('id', 'asc')
                    ->get();

                $totalAvail = $stocks->sum('quantity');
                if ($totalAvail < $quantity) {
                    throw new Exception("Insufficient overall stock for item {$item->name} in warehouse. Requested: {$quantity}, Available: {$totalAvail}");
                }

                $remaining = $quantity;
                $unitCost = 0;
                $beforeQty = $totalAvail;

                foreach ($stocks as $s) {
                    if ($remaining <= 0) break;
                    $deduct = min($s->quantity, $remaining);
                    $s->decrement('quantity', $deduct);
                    $remaining -= $deduct;
                    $unitCost = $s->unit_cost; // Use last deducted unit cost for valuation
                }

                $afterQty = $beforeQty - $quantity;
            }

            // Create movement record
            $movement = InvStockMovement::create([
                'movement_number' => InvStockMovement::generateMovementNumber(),
                'warehouse_id' => $warehouseId,
                'item_id' => $itemId,
                'batch_number' => $batchNumber,
                'movement_type' => $movementType,
                'quantity' => -$quantity, // negative for stock out
                'before_quantity' => $beforeQty,
                'after_quantity' => $afterQty,
                'unit_cost' => $unitCost,
                'total_value' => -$quantity * $unitCost,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'notes' => $notes,
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);

            // Sync legacy medicine stock if linked
            $this->syncMedicineStock($itemId);

            return $movement;
        });
    }

    /**
     * Sync legacy medicine stock column.
     */
    public function syncMedicineStock(int $itemId): void
    {
        $item = InvItem::find($itemId);
        if ($item && $item->medicine_id) {
            $totalStock = InvWarehouseStock::where('item_id', $itemId)->sum('quantity');
            Medicine::where('id', $item->medicine_id)->update(['stock' => $totalStock]);
        }
    }

    /**
     * Calculate and update average cost.
     */
    private function updateAverageCost(int $itemId): void
    {
        $item = InvItem::find($itemId);
        if (!$item) return;

        // Sum values of positive stock remaining
        $stocks = InvWarehouseStock::where('item_id', $itemId)->where('quantity', '>', 0)->get();
        $totalQty = $stocks->sum('quantity');
        $totalVal = $stocks->sum(function ($s) {
            return $s->quantity * $s->unit_cost;
        });

        if ($totalQty > 0) {
            $avg = $totalVal / $totalQty;
            $item->update(['average_cost' => $avg]);

            if ($item->medicine_id) {
                Medicine::where('id', $item->medicine_id)->update(['average_cost' => $avg]);
            }
        }
    }

    /**
     * Ensure an InvItem exists and is linked 1-to-1 with a given Medicine.
     * Guarantees that duplicate entries for key 'inv_items_medicine_id_unique'
     * are never triggered and concurrency race conditions are handled safely.
     *
     * @param Medicine $medicine
     * @param float|null $unitPrice
     * @return InvItem
     */
    public static function ensureInventoryItemForMedicine(Medicine $medicine, ?float $unitPrice = null): InvItem
    {
        // 1. Direct lookup by medicine_id
        $invItem = InvItem::where('medicine_id', $medicine->id)->first();
        if ($invItem) {
            return $invItem;
        }

        // 2. Lookup by exact item name where medicine_id is either NULL or points to a non-existent medicine
        $candidate = InvItem::where('name', $medicine->name)->first();
        if ($candidate) {
            if (!$candidate->medicine_id || !Medicine::where('id', $candidate->medicine_id)->exists()) {
                InvItem::$isSyncing = true;
                Medicine::$isSyncing = true;
                try {
                    $candidate->update(['medicine_id' => $medicine->id]);
                    return $candidate->fresh();
                } catch (\Throwable $e) {
                    $existing = InvItem::where('medicine_id', $medicine->id)->first();
                    if ($existing) {
                        return $existing;
                    }
                } finally {
                    InvItem::$isSyncing = false;
                    Medicine::$isSyncing = false;
                }
            }
        }

        // 3. Resolve category and unit
        $category = \App\Models\InvCategory::firstOrCreate(
            ['name' => $medicine->category ?: 'General'],
            ['status' => 'active']
        );
        $unitId = $medicine->unit_id;
        if (!$unitId && $medicine->unit) {
            $unit = \App\Models\Unit::where('name', $medicine->unit)->first();
            $unitId = $unit ? $unit->id : 1;
        }
        if (!$unitId) {
            $unitId = 1;
        }

        $price = $unitPrice ?? $medicine->cost ?? 0;

        // 4. Safely create InvItem with isSyncing flag set so creating hook does not loop
        InvItem::$isSyncing = true;
        Medicine::$isSyncing = true;
        try {
            $invItem = InvItem::firstOrCreate(
                ['medicine_id' => $medicine->id],
                [
                    'item_code'       => InvItem::generateItemCode(),
                    'name'            => $medicine->name,
                    'generic_name'    => $medicine->name,
                    'category_id'     => $category->id,
                    'unit_id'         => $unitId,
                    'purchase_price'  => $price,
                    'selling_price'   => $medicine->price ?? 0,
                    'average_cost'    => $medicine->average_cost ?? $price,
                    'reorder_level'   => 0,
                    'min_stock'       => 0,
                    'max_stock'       => 0,
                    'expiry_tracking' => $medicine->expiry_date ? 1 : 0,
                    'batch_tracking'  => $medicine->batch_number ? 1 : 0,
                    'status'          => $medicine->status == 1 ? 'active' : 'inactive',
                ]
            );
        } catch (\Throwable $e) {
            // Concurrency race condition recovery
            $invItem = InvItem::where('medicine_id', $medicine->id)->first();
            if (!$invItem) {
                throw $e;
            }
        } finally {
            InvItem::$isSyncing = false;
            Medicine::$isSyncing = false;
        }

        return $invItem;
    }

    /**
     * Resolve or create an InvItem for an item name or medicine_id.
     * Guarantees 1-to-1 linkage between InvItem and Medicine without duplicates.
     *
     * @param string|null $itemName
     * @param int|null $medicineId
     * @param float|null $unitPrice
     * @return InvItem
     */
    public static function resolveOrCreateInvItem(?string $itemName, ?int $medicineId = null, ?float $unitPrice = null): InvItem
    {
        $itemName = trim((string)$itemName);

        // 1. Lookup by medicine_id if provided
        if ($medicineId) {
            $invItem = InvItem::where('medicine_id', $medicineId)->first();
            if ($invItem) {
                return $invItem;
            }
            $medicine = Medicine::find($medicineId);
            if ($medicine) {
                return self::ensureInventoryItemForMedicine($medicine, $unitPrice);
            }
        }

        // 2. Lookup by item name in InvItem
        if ($itemName !== '') {
            $invItem = InvItem::where('name', $itemName)->first();
            if ($invItem) {
                // Ensure it has a valid linked medicine
                if (!$invItem->medicine_id || !Medicine::where('id', $invItem->medicine_id)->exists()) {
                    $medicine = Medicine::where('name', $itemName)->first();
                    if (!$medicine) {
                        InvItem::$isSyncing = true;
                        Medicine::$isSyncing = true;
                        try {
                            $medicine = Medicine::create([
                                'name'         => $itemName,
                                'category'     => 'General',
                                'unit'         => 'pcs',
                                'unit_id'      => $invItem->unit_id ?? 1,
                                'price'        => $invItem->selling_price ?? round(($unitPrice ?? $invItem->purchase_price ?? 0) * 1.2, 2),
                                'cost'         => $unitPrice ?? $invItem->purchase_price ?? 0,
                                'average_cost' => $unitPrice ?? $invItem->average_cost ?? 0,
                                'stock'        => 0,
                                'status'       => 1,
                            ]);
                        } finally {
                            InvItem::$isSyncing = false;
                            Medicine::$isSyncing = false;
                        }
                    }
                    InvItem::$isSyncing = true;
                    Medicine::$isSyncing = true;
                    try {
                        $invItem->update(['medicine_id' => $medicine->id]);
                    } finally {
                        InvItem::$isSyncing = false;
                        Medicine::$isSyncing = false;
                    }
                }
                return $invItem->fresh();
            }

            // 3. Lookup by item name in Medicine
            $medicine = Medicine::where('name', $itemName)->first();
            if ($medicine) {
                return self::ensureInventoryItemForMedicine($medicine, $unitPrice);
            }
        }

        // 4. Neither exists: create Medicine first, then ensure InvItem
        InvItem::$isSyncing = true;
        Medicine::$isSyncing = true;
        try {
            $price = (float)($unitPrice ?? 0);
            $medicine = Medicine::create([
                'name'         => $itemName ?: ('Item ' . time()),
                'category'     => 'General',
                'unit'         => 'pcs',
                'unit_id'      => 1,
                'price'        => round($price * 1.2, 2),
                'cost'         => $price,
                'average_cost' => $price,
                'stock'        => 0,
                'status'       => 1,
            ]);
        } finally {
            InvItem::$isSyncing = false;
            Medicine::$isSyncing = false;
        }

        return self::ensureInventoryItemForMedicine($medicine, $unitPrice);
    }

    /**
     * Process Goods Receipt Note approval.
     */
    public function receiveFromGrn(GoodsReceiptNote $grn): void
    {
        DB::transaction(function () use ($grn) {
            // Find main warehouse or pharmacy warehouse depending on items
            $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
            $mainWare = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
            $targetWarehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

            foreach ($grn->items as $item) {
                $medicineId = ($item->purchaseOrderItem && $item->purchaseOrderItem->medicine_id)
                    ? $item->purchaseOrderItem->medicine_id
                    : null;

                $invItem = self::resolveOrCreateInvItem($item->item_name, $medicineId, (float)$item->unit_price);

                if ($item->accepted_quantity > 0) {
                    $this->receiveStock(
                        $targetWarehouseId,
                        $invItem->id,
                        $item->accepted_quantity,
                        $grn->grn_number, // use GRN as batch
                        null,
                        $item->unit_price,
                        get_class($grn),
                        $grn->id,
                        "Received from GRN " . $grn->grn_number
                    );
                }
            }
        });
    }

    /**
     * Process Internal Stock Request issue.
     */
    public function issueForRequest(InvStockRequest $request): void
    {
        DB::transaction(function () use ($request) {
            foreach ($request->items as $item) {
                if ($item->requested_quantity > 0) {
                    $this->consumeStock(
                        $request->warehouse_id,
                        $item->item_id,
                        $item->requested_quantity,
                        null,
                        get_class($request),
                        $request->id,
                        "Issued for department " . ($request->department->name ?? 'Internal'),
                        'stock_out'
                    );

                    $item->update(['issued_quantity' => $item->requested_quantity]);
                }
            }
        });
    }

    /**
     * Process Warehouse to Warehouse Transfer.
     */
    public function processTransfer(InvStockTransfer $transfer): void
    {
        DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $item) {
                // 1. Stock Out from Source
                $this->consumeStock(
                    $transfer->from_warehouse_id,
                    $item->item_id,
                    $item->quantity,
                    $item->batch_number,
                    get_class($transfer),
                    $transfer->id,
                    "Transferred to " . $transfer->toWarehouse->name,
                    'transfer_out'
                );

                // 2. Stock In to Destination
                // Find matching source stock to preserve expiry date
                $srcStock = InvWarehouseStock::where('warehouse_id', $transfer->from_warehouse_id)
                    ->where('item_id', $item->item_id)
                    ->where('batch_number', $item->batch_number)
                    ->first();

                $expiryDate = $srcStock ? $srcStock->expiry_date : null;

                $this->receiveStock(
                    $transfer->to_warehouse_id,
                    $item->item_id,
                    $item->quantity,
                    $item->batch_number,
                    $expiryDate,
                    $item->unit_cost,
                    get_class($transfer),
                    $transfer->id,
                    "Transferred from " . $transfer->fromWarehouse->name,
                    'transfer_in'
                );
            }
        });
    }
}
