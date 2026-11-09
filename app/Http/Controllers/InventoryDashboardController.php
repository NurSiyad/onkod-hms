<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Models\InvStockMovement;
use App\Models\InvStockRequest;
use App\Models\InvStockTransfer;
use Illuminate\Http\Request;
use Carbon\Carbon;

class InventoryDashboardController extends Controller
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

        // Key stats
        $stats = [
            'total_items'       => InvItem::where('status', 'active')->count(),
            'total_warehouses'  => Warehouse::where('status', 'active')->count(),
            'low_stock_items'   => InvWarehouseStock::join('inv_items', 'inv_warehouse_stock.item_id', '=', 'inv_items.id')
                                    ->whereRaw('inv_warehouse_stock.quantity <= inv_items.reorder_level AND inv_items.reorder_level > 0')
                                    ->distinct('inv_warehouse_stock.item_id')
                                    ->count('inv_warehouse_stock.item_id'),
            'expiring_soon'     => InvWarehouseStock::where('expiry_date', '!=', null)
                                    ->where('expiry_date', '<=', Carbon::today()->addDays(30))
                                    ->where('expiry_date', '>=', Carbon::today())
                                    ->where('quantity', '>', 0)
                                    ->count(),
            'expired_items'     => InvWarehouseStock::where('expiry_date', '!=', null)
                                    ->where('expiry_date', '<', Carbon::today())
                                    ->where('quantity', '>', 0)
                                    ->count(),
            'pending_requests'  => InvStockRequest::whereIn('status', ['submitted', 'approved'])->count(),
            'pending_transfers' => InvStockTransfer::whereIn('status', ['draft', 'approved'])->count(),
            'total_stock_value' => InvWarehouseStock::selectRaw('SUM(quantity * unit_cost) as total')->value('total') ?? 0,
        ];

        // Recent movements
        $recentMovements = InvStockMovement::with(['warehouse', 'item', 'creator'])
            ->orderBy('id', 'desc')
            ->take(8)
            ->get();

        // Low stock alerts
        $lowStockAlerts = InvWarehouseStock::with(['warehouse', 'item.unit'])
            ->join('inv_items', 'inv_warehouse_stock.item_id', '=', 'inv_items.id')
            ->whereRaw('inv_warehouse_stock.quantity <= inv_items.reorder_level AND inv_items.reorder_level > 0')
            ->select('inv_warehouse_stock.*')
            ->orderBy('inv_warehouse_stock.quantity', 'asc')
            ->take(10)
            ->get();

        // Expiry alerts
        $expiryAlerts = InvWarehouseStock::with(['warehouse', 'item.unit'])
            ->where('expiry_date', '!=', null)
            ->where('expiry_date', '<=', Carbon::today()->addDays(30))
            ->where('quantity', '>', 0)
            ->orderBy('expiry_date', 'asc')
            ->take(10)
            ->get();

        // Stock by warehouse (donut chart data)
        $warehouseStocks = Warehouse::where('status', 'active')
            ->withSum('stocks', 'quantity')
            ->orderByDesc('stocks_sum_quantity')
            ->get()
            ->map(fn($w) => [
                'name'     => $w->name,
                'quantity' => (float)$w->stocks_sum_quantity,
            ]);

        // Movement trend (last 7 days)
        $movementTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $inQty  = InvStockMovement::whereDate('created_at', $day)
                ->whereIn('movement_type', ['stock_in', 'opening', 'return_in', 'transfer_in'])
                ->sum('quantity');
            $outQty = InvStockMovement::whereDate('created_at', $day)
                ->whereIn('movement_type', ['stock_out', 'return_out', 'transfer_out', 'damaged', 'expired'])
                ->sum('quantity');
            $movementTrend[] = [
                'date'   => $day->format('M d'),
                'in'     => abs((float)$inQty),
                'out'    => abs((float)$outQty),
            ];
        }

        return view('inventory.dashboard', compact(
            'stats', 'recentMovements', 'lowStockAlerts',
            'expiryAlerts', 'warehouseStocks', 'movementTrend'
        ));
    }
}
