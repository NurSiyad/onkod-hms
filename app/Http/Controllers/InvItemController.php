<?php

namespace App\Http\Controllers;

use App\Models\InvItem;
use App\Models\InvCategory;
use App\Models\Unit;
use App\Models\Medicine;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvItemController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = InvItem::with(['category', 'unit', 'medicine']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('item_code', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $items = $query->paginate(20)->withQueryString();
        $categories = InvCategory::where('status', 'active')->orderBy('name')->get();

        return view('inventory.items.index', compact('items', 'categories'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $categories = InvCategory::where('status', 'active')->orderBy('name')->get();
        $units = Unit::where('status', 1)->orderBy('name')->get();

        // Medicines not yet linked to any inventory item
        $linkedMedicineIds = InvItem::whereNotNull('medicine_id')->pluck('medicine_id')->toArray();
        $unlinkedMedicines = Medicine::whereNotIn('id', $linkedMedicineIds)->orderBy('name')->get();

        return view('inventory.items.create', compact('categories', 'units', 'unlinkedMedicines'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'generic_name'    => 'nullable|string|max:255',
            'barcode'         => 'nullable|string|max:100|unique:inv_items,barcode',
            'category_id'     => 'required|exists:inv_categories,id',
            'brand'           => 'nullable|string|max:100',
            'manufacturer'    => 'nullable|string|max:100',
            'unit_id'         => 'required|exists:units,id',
            'medicine_id'     => 'nullable|exists:medicines,id|unique:inv_items,medicine_id',
            'reorder_level'   => 'required|numeric|min:0',
            'min_stock'       => 'required|numeric|min:0',
            'max_stock'       => 'required|numeric|min:0',
            'purchase_price'  => 'required|numeric|min:0',
            'selling_price'   => 'nullable|numeric|min:0',
            'expiry_tracking' => 'required|boolean',
            'batch_tracking'  => 'required|boolean',
            'status'          => 'required|in:active,inactive',
            'notes'           => 'nullable|string',
            // Stock & expiry — used only for medicine categories; optional for all others.
            'stock'           => 'nullable|numeric|min:0',
            'expiry_date'     => 'nullable|date',
        ]);

        try {
            DB::beginTransaction();

            // Extract transient fields that are not real inv_items columns.
            $initialStock = isset($validated['stock']) ? (float) $validated['stock'] : 0;
            $expiryDate   = $validated['expiry_date'] ?? null;
            unset($validated['stock'], $validated['expiry_date']);

            $validated['item_code']    = InvItem::generateItemCode();
            $validated['average_cost'] = $validated['purchase_price'];

            // Build the item instance and set transient attributes directly on declared public properties
            // so the InvItem::creating hook can read initial_expiry_date and initial_batch_number when
            // auto-creating the linked Medicine record without Eloquent treating them as table columns.
            $item = new InvItem($validated);
            $item->initial_stock        = $initialStock;
            $item->initial_expiry_date  = $expiryDate;
            $item->initial_batch_number = 'STOCK-SYNC';
            $item->save();

            // If this item belongs to a medicine/pharmaceutical category AND an initial stock
            // quantity was provided, receive that stock into the Pharmacy warehouse (WH-PHRM, ID 2).
            // This populates inv_warehouse_stock and keeps medicines.stock in sync via InventoryService.
            $category = InvCategory::find($item->category_id);
            if ($category && $category->isMedicineCategory() && $initialStock > 0) {
                $inventoryService = app(InventoryService::class);
                $inventoryService->receiveStock(
                    warehouseId:  2,           // WH-PHRM — Pharmacy warehouse
                    itemId:       $item->id,
                    quantity:     $initialStock,
                    batchNumber:  'STOCK-SYNC',
                    expiryDate:   $expiryDate,
                    unitCost:     (float) ($validated['purchase_price'] ?? 0),
                    refType:      InvItem::class,
                    refId:        $item->id,
                    notes:        'Initial stock registered from Item Master Registry.',
                    movementType: 'opening'
                );
            }

            DB::commit();
            return redirect()->route('inv.items.index')->with('success', 'Item registered successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to save item: ' . $e->getMessage());
        }
    }

    public function show(InvItem $item)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $item->load(['category', 'unit', 'medicine', 'stocks.warehouse']);
        return view('inventory.items.show', compact('item'));
    }

    public function edit(InvItem $item)
    {
        if (!auth()->user()->hasPermission('inventory.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $categories = InvCategory::where('status', 'active')->orderBy('name')->get();
        $units = Unit::where('status', 1)->orderBy('name')->get();

        // Medicines not linked (excluding this item's own link)
        $linkedMedicineIds = InvItem::where('id', '!=', $item->id)->whereNotNull('medicine_id')->pluck('medicine_id')->toArray();
        $unlinkedMedicines = Medicine::whereNotIn('id', $linkedMedicineIds)->orderBy('name')->get();

        return view('inventory.items.edit', compact('item', 'categories', 'units', 'unlinkedMedicines'));
    }

    public function update(Request $request, InvItem $item)
    {
        if (!auth()->user()->hasPermission('inventory.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'generic_name' => 'nullable|string|max:255',
            'barcode' => 'nullable|string|max:100|unique:inv_items,barcode,' . $item->id,
            'category_id' => 'required|exists:inv_categories,id',
            'brand' => 'nullable|string|max:100',
            'manufacturer' => 'nullable|string|max:100',
            'unit_id' => 'required|exists:units,id',
            'medicine_id' => 'nullable|exists:medicines,id|unique:inv_items,medicine_id,' . $item->id,
            'reorder_level' => 'required|numeric|min:0',
            'min_stock' => 'required|numeric|min:0',
            'max_stock' => 'required|numeric|min:0',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'expiry_tracking' => 'required|boolean',
            'batch_tracking' => 'required|boolean',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Medicine sync is handled automatically by the InvItem::updated model event.
            $item->update($validated);

            DB::commit();
            return redirect()->route('inv.items.index')->with('success', 'Item updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update item: ' . $e->getMessage());
        }
    }

    public function destroy(InvItem $item)
    {
        if (!auth()->user()->hasPermission('inventory.delete')) {
            abort(403, 'Unauthorized action.');
        }

        // 1. Inventory stock and movement checks (always checked by item_id / inv_item_id)
        $hasInventoryActivity = $item->stocks()->where('quantity', '>', 0)->exists() ||
            \App\Models\InvStockMovement::where('item_id', $item->id)->exists() ||
            \DB::table('inv_stock_request_items')->where('item_id', $item->id)->exists() ||
            \DB::table('inv_stock_transfer_items')->where('item_id', $item->id)->exists() ||
            \DB::table('supplier_return_items')->where('inv_item_id', $item->id)->exists();

        // 2. Procurement checks (applicable only when linked to a medicine record via medicine_id)
        $hasProcurementActivity = false;
        if ($item->medicine_id) {
            $hasProcurementActivity = \DB::table('purchase_order_items')->where('medicine_id', $item->medicine_id)->exists() ||
                \DB::table('purchase_invoice_items')->where('medicine_id', $item->medicine_id)->exists();
        }

        if ($hasInventoryActivity || $hasProcurementActivity) {
            return back()->with('error', 'Cannot delete item with active stock or existing transactions.');
        }

        $item->delete();

        return redirect()->route('inv.items.index')->with('success', 'Item deleted successfully.');
    }
}
