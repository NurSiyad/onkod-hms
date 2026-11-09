<?php

namespace App\Http\Controllers;

use App\Models\InvStockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class InvMovementController extends Controller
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

        $query = InvStockMovement::with(['warehouse', 'item', 'creator'])
            ->orderBy('id', 'desc');

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        if ($request->filled('movement_type')) {
            $query->where('movement_type', $request->movement_type);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->whereHas('item', function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('item_code', 'like', "%{$s}%");
            });
        }

        $movements = $query->paginate(25)->withQueryString();
        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();

        return view('inventory.movements.index', compact('movements', 'warehouses'));
    }
}
