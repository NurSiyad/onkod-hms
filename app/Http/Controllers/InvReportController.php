<?php

namespace App\Http\Controllers;

use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Models\InvStockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Carbon\Carbon;

class InvReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Stock Ledger — full movement history for a selected item/warehouse
     */
    public function stockLedger(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = InvStockMovement::with(['warehouse', 'item.unit', 'creator'])
            ->orderBy('id', 'desc');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('item_id')) {
            $query->where('item_id', $request->item_id);
        }
        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $movements = $query->paginate(30)->withQueryString();
        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();
        $items = InvItem::where('status', 'active')->orderBy('name')->get();

        return view('inventory.reports.stock_ledger', compact('movements', 'warehouses', 'items'));
    }

    /**
     * Expiry & Batch Alert Report
     */
    public function expiryAlert(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $days = $request->get('days', 30);
        $warehouse_id = $request->get('warehouse_id');

        $query = InvWarehouseStock::with(['warehouse', 'item.unit', 'item.category'])
            ->where('quantity', '>', 0)
            ->whereNotNull('expiry_date');

        if ($warehouse_id) {
            $query->where('warehouse_id', $warehouse_id);
        }

        // Expired
        $expired = (clone $query)->where('expiry_date', '<', Carbon::today())->orderBy('expiry_date')->get();

        // Expiring within selected days
        $expiringSoon = (clone $query)
            ->where('expiry_date', '>=', Carbon::today())
            ->where('expiry_date', '<=', Carbon::today()->addDays($days))
            ->orderBy('expiry_date')
            ->get();

        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();

        return view('inventory.reports.expiry', compact('expired', 'expiringSoon', 'warehouses', 'days'));
    }

    /**
     * Low Stock / Reorder Report
     */
    public function lowStock(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $stocks = InvWarehouseStock::with(['warehouse', 'item.unit', 'item.category'])
            ->join('inv_items', 'inv_warehouse_stock.item_id', '=', 'inv_items.id')
            ->whereRaw('inv_warehouse_stock.quantity <= inv_items.reorder_level AND inv_items.reorder_level > 0')
            ->select('inv_warehouse_stock.*')
            ->orderBy('inv_warehouse_stock.quantity', 'asc')
            ->paginate(25);

        return view('inventory.reports.low_stock', compact('stocks'));
    }
}
