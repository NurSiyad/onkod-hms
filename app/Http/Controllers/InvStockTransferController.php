<?php

namespace App\Http\Controllers;

use App\Models\InvStockTransfer;
use App\Models\InvStockTransferItem;
use App\Models\Warehouse;
use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvStockTransferController extends Controller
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

        $query = InvStockTransfer::with(['fromWarehouse', 'toWarehouse', 'requester']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transfers = $query->latest()->paginate(20)->withQueryString();

        return view('inventory.transfers.index', compact('transfers'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('inventory.transfer')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();
        $items = InvItem::where('status', 'active')->orderBy('name')->get();
        $nextSerial = InvStockTransfer::nextSerialNumber();

        return view('inventory.transfers.create', compact('warehouses', 'items', 'nextSerial'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.transfer')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'serial_number' => 'nullable|string|max:100|unique:inv_stock_transfers,serial_number',
            'from_warehouse_id' => 'required|exists:inv_warehouses,id',
            'to_warehouse_id' => 'required|exists:inv_warehouses,id|different:from_warehouse_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inv_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.batch_number' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $transfer = InvStockTransfer::create([
                'serial_number' => $request->serial_number ?: null,
                'transfer_number' => InvStockTransfer::generateTransferNumber(),
                'from_warehouse_id' => $request->from_warehouse_id,
                'to_warehouse_id' => $request->to_warehouse_id,
                'requested_by' => auth()->id(),
                'status' => 'draft',
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $invItem = InvItem::find($item['item_id']);
                InvStockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $item['item_id'],
                    'batch_number' => $item['batch_number'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_cost' => $invItem ? $invItem->average_cost : 0,
                ]);
            }

            DB::commit();
            return redirect()->route('inv.transfers.show', $transfer->id)
                ->with('success', 'Transfer request created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create transfer: ' . $e->getMessage());
        }
    }

    public function show(InvStockTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $transfer->load(['fromWarehouse', 'toWarehouse', 'requester', 'approver', 'items.item.unit']);

        return view('inventory.transfers.show', compact('transfer'));
    }

    public function approve(InvStockTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('inventory.approve_requests')) {
            abort(403, 'Unauthorized action.');
        }

        if ($transfer->status !== 'draft') {
            return back()->with('error', 'Only draft transfers can be approved.');
        }

        $transfer->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('inv.transfers.show', $transfer->id)->with('success', 'Transfer approved. Proceed to complete it.');
    }

    public function complete(InvStockTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('inventory.transfer')) {
            abort(403, 'Unauthorized action.');
        }

        if ($transfer->status !== 'approved') {
            return back()->with('error', 'Only approved transfers can be completed.');
        }

        try {
            DB::beginTransaction();

            $this->inventoryService->processTransfer($transfer);

            $transfer->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            DB::commit();
            return redirect()->route('inv.transfers.show', $transfer->id)->with('success', 'Transfer completed. Stock moved between warehouses.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to complete transfer: ' . $e->getMessage());
        }
    }

    public function cancel(InvStockTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('inventory.transfer')) {
            abort(403, 'Unauthorized action.');
        }

        if (!in_array($transfer->status, ['draft', 'approved'])) {
            return back()->with('error', 'Only draft or approved transfers can be cancelled.');
        }

        $transfer->update(['status' => 'cancelled']);

        return redirect()->route('inv.transfers.index')->with('success', 'Transfer cancelled.');
    }

    public function destroy(InvStockTransfer $transfer)
    {
        if (!auth()->user()->hasPermission('inventory.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if ($transfer->status !== 'draft') {
            return back()->with('error', 'Only draft transfers can be deleted.');
        }

        $transfer->delete();

        return redirect()->route('inv.transfers.index')->with('success', 'Transfer deleted.');
    }
}
