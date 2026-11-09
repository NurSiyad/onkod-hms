<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\User;
use App\Services\IdReuseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouses = Warehouse::with('manager')->get();
        return view('inventory.warehouses.index', compact('warehouses'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('inventory.manage_warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $managers = User::where('status', 'active')->orderBy('name')->get();
        return view('inventory.warehouses.create', compact('managers'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.manage_warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'warehouse_code' => 'required|string|unique:inv_warehouses,warehouse_code|max:50',
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'manager_id' => 'nullable|exists:users,id',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string',
        ]);

        app(IdReuseService::class)->create(Warehouse::class, $validated, 'Warehouse created');

        return redirect()->route('inv.warehouses.index')->with('success', 'Warehouse created successfully.');
    }

    public function show(Warehouse $warehouse)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouse->load([
            'manager', 
            'stocks' => function($q) {
                $q->orderBy('id', 'desc');
            },
            'stocks.item.unit', 
            'stocks.item.category'
        ]);
        return view('inventory.warehouses.show', compact('warehouse'));
    }

    public function edit(Warehouse $warehouse)
    {
        if (!auth()->user()->hasPermission('inventory.manage_warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $managers = User::where('status', 'active')->orderBy('name')->get();
        return view('inventory.warehouses.edit', compact('warehouse', 'managers'));
    }

    public function update(Request $request, Warehouse $warehouse)
    {
        if (!auth()->user()->hasPermission('inventory.manage_warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'warehouse_code' => 'required|string|max:50|unique:inv_warehouses,warehouse_code,' . $warehouse->id,
            'name' => 'required|string|max:255',
            'location' => 'nullable|string|max:255',
            'manager_id' => 'nullable|exists:users,id',
            'status' => 'required|in:active,inactive',
            'description' => 'nullable|string',
        ]);

        $warehouse->update($validated);

        return redirect()->route('inv.warehouses.index')->with('success', 'Warehouse updated successfully.');
    }

    public function destroy(Warehouse $warehouse)
    {
        if (!auth()->user()->hasPermission('inventory.manage_warehouses')) {
            abort(403, 'Unauthorized action.');
        }

        return DB::transaction(function () use ($warehouse) {
            $lockedWarehouse = Warehouse::where('id', $warehouse->id)->lockForUpdate()->first();
            if (!$lockedWarehouse) {
                return redirect()->route('inv.warehouses.index')->with('error', 'Warehouse not found.');
            }

            // Core system warehouses cannot be deleted
            if (in_array(strtoupper(trim($lockedWarehouse->warehouse_code)), ['WH-MAIN', 'WH-PHRM'])) {
                return back()->with('error', 'Core system warehouses (Main Store and Pharmacy Store) cannot be deleted.');
            }

            // Historical guards:
            // 1. Positive stock
            if (DB::table('inv_warehouse_stock')->where('warehouse_id', $lockedWarehouse->id)->where('quantity', '>', 0)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 2. Stock movements
            if (DB::table('inv_stock_movements')->where('warehouse_id', $lockedWarehouse->id)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 3. Goods receipt notes
            if (DB::table('goods_receipt_notes')->where('warehouse_id', $lockedWarehouse->id)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 4. Stock requests
            if (DB::table('inv_stock_requests')->where('warehouse_id', $lockedWarehouse->id)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 5. Stock transfers (from or to)
            if (DB::table('inv_stock_transfers')->where(function($q) use ($lockedWarehouse) {
                $q->where('from_warehouse_id', $lockedWarehouse->id)
                  ->orWhere('to_warehouse_id', $lockedWarehouse->id);
            })->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 6. Supplier returns
            if (DB::table('supplier_returns')->where('warehouse_id', $lockedWarehouse->id)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 7. Fixed asset transfers (from or to warehouse polymorphic reference)
            if (DB::table('fixed_asset_transfers')->where(function($q) use ($lockedWarehouse) {
                $q->where(function($sq) use ($lockedWarehouse) {
                    $sq->where('from_type', 'warehouse')->where('from_id', $lockedWarehouse->id);
                })->orWhere(function($sq) use ($lockedWarehouse) {
                    $sq->where('to_type', 'warehouse')->where('to_id', $lockedWarehouse->id);
                });
            })->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock or transaction history.');
            }

            // 8. Active reservations — block if any stock row has reserved_quantity > 0,
            //    regardless of physical quantity. Schema: reserved_quantity DECIMAL(12,4) NOT NULL DEFAULT 0.
            if (DB::table('inv_warehouse_stock')->where('warehouse_id', $lockedWarehouse->id)->where('reserved_quantity', '>', 0)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with active stock reservations. Release all reservations before deleting this warehouse.');
            }

            // 9. Negative-quantity anomaly guard — block if any stock row has quantity < 0.
            //    Negative quantities indicate an inventory anomaly requiring manual investigation.
            if (DB::table('inv_warehouse_stock')->where('warehouse_id', $lockedWarehouse->id)->where('quantity', '<', 0)->exists()) {
                return back()->with('error', 'Cannot delete warehouse with negative stock quantities. Resolve all inventory anomalies before deleting this warehouse.');
            }

            // Clean up eligible zero-stock rows only after ALL guards pass.
            // Eligible: quantity = 0 AND reserved_quantity = 0 (schema guarantees NOT NULL, default 0).
            // Note: this uses a raw DB query which bypasses the InvWarehouseStock Eloquent observer
            // (the deleted() observer syncs Medicine::stock). Since quantity = 0 for all cleaned
            // rows, Medicine::stock recomputation would yield no change; bypassing the observer is safe.
            DB::table('inv_warehouse_stock')
                ->where('warehouse_id', $lockedWarehouse->id)
                ->where('quantity', '=', 0)
                ->where('reserved_quantity', '=', 0)
                ->delete();

            app(IdReuseService::class)->release($lockedWarehouse, 'Warehouse deleted');
            $lockedWarehouse->delete();

            return redirect()->route('inv.warehouses.index')->with('success', 'Warehouse deleted successfully.');
        });
    }
}
