<?php

namespace App\Http\Controllers;

use App\Models\InvWarehouseStock;
use App\Models\Warehouse;
use App\Models\InvItem;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InvStockController extends Controller
{
    protected $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->middleware('auth');
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = InvWarehouseStock::with(['warehouse', 'item.unit', 'item.category']);

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('item', function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('item_code', 'like', "%{$s}%");
            });
        }

        $stocks = $query->orderBy('id', 'desc')->paginate(25)->withQueryString();
        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();

        return view('inventory.stock.index', compact('stocks', 'warehouses'));
    }

    public function createOpeningStock()
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();
        $items = InvItem::where('status', 'active')->orderBy('name')->get();

        return view('inventory.stock.opening', compact('warehouses', 'items'));
    }

    public function storeOpeningStock(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:inv_warehouses,id',
            'item_id' => 'required|exists:inv_items,id',
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'quantity' => 'required|numeric|min:0.01',
            'unit_cost' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            $this->inventoryService->receiveStock(
                $validated['warehouse_id'],
                $validated['item_id'],
                $validated['quantity'],
                $validated['batch_number'],
                $validated['expiry_date'],
                $validated['unit_cost'],
                null,
                null,
                $validated['notes'] ?: 'Opening Stock Entry',
                'opening'
            );

            return redirect()->route('inv.stock.index')->with('success', 'Opening stock registered successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to register opening stock: ' . $e->getMessage());
        }
    }

    public function createAdjustment()
    {
        if (!auth()->user()->hasPermission('inventory.adjust_stock')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();
        $items = InvItem::where('status', 'active')->orderBy('name')->get();

        return view('inventory.stock.adjust', compact('warehouses', 'items'));
    }

    public function storeAdjustment(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.adjust_stock')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'warehouse_id' => 'required|exists:inv_warehouses,id',
            'item_id' => 'required|exists:inv_items,id',
            'batch_number' => 'nullable|string|max:100',
            'expiry_date' => 'nullable|date',
            'quantity' => 'required|numeric',
            'adjustment_type' => 'required|in:increment,decrement',
            'notes' => 'required|string',
        ]);

        try {
            $qty = (float) $validated['quantity'];
            if ($validated['adjustment_type'] === 'increment') {
                $this->inventoryService->receiveStock(
                    $validated['warehouse_id'],
                    $validated['item_id'],
                    $qty,
                    $validated['batch_number'],
                    $validated['expiry_date'],
                    0, // will fall back to average cost
                    null,
                    null,
                    $validated['notes'],
                    'adjustment'
                );
            } else {
                $this->inventoryService->consumeStock(
                    $validated['warehouse_id'],
                    $validated['item_id'],
                    $qty,
                    $validated['batch_number'],
                    null,
                    null,
                    $validated['notes'],
                    'adjustment'
                );
            }

            return redirect()->route('inv.stock.index')->with('success', 'Stock adjustment posted successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to adjust stock: ' . $e->getMessage());
        }
    }
}
