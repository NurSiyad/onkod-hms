<?php

namespace App\Http\Controllers;

use App\Models\InvStockRequest;
use App\Models\InvStockRequestItem;
use App\Models\Warehouse;
use App\Models\Department;
use App\Models\InvItem;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvStockRequestController extends Controller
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

        $query = InvStockRequest::with(['department', 'warehouse', 'requester']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->latest()->paginate(20)->withQueryString();

        return view('inventory.requests.index', compact('requests'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $warehouses = Warehouse::where('status', 'active')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();
        $items = InvItem::where('status', 'active')->orderBy('name')->get();
        $nextSerial = InvStockRequest::nextSerialNumber();

        return view('inventory.requests.create', compact('warehouses', 'departments', 'items', 'nextSerial'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('inventory.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'serial_number' => 'nullable|string|max:100|unique:inv_stock_requests,serial_number',
            'department_id' => 'required|exists:departments,id',
            'warehouse_id' => 'required|exists:inv_warehouses,id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:inv_items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $isr = InvStockRequest::create([
                'serial_number' => $request->serial_number ?: null,
                'request_number' => InvStockRequest::generateRequestNumber(),
                'department_id' => $request->department_id,
                'warehouse_id' => $request->warehouse_id,
                'requested_by' => auth()->id(),
                'status' => $request->submit ? 'submitted' : 'draft',
                'notes' => $request->notes,
            ]);

            foreach ($request->items as $item) {
                $invItem = InvItem::find($item['item_id']);
                InvStockRequestItem::create([
                    'stock_request_id' => $isr->id,
                    'item_id' => $item['item_id'],
                    'requested_quantity' => $item['quantity'],
                    'unit_cost' => $invItem ? $invItem->average_cost : 0,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('inv.requests.show', $isr->id)
                ->with('success', $request->submit ? 'Stock request submitted for approval.' : 'Draft stock request saved.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to submit stock request: ' . $e->getMessage());
        }
    }

    public function show(InvStockRequest $request)
    {
        if (!auth()->user()->hasPermission('inventory.view')) {
            abort(403, 'Unauthorized action.');
        }

        $request->load(['department', 'warehouse', 'requester', 'approver', 'issuer', 'items.item.unit']);
        return view('inventory.requests.show', compact('request'));
    }

    public function approve(Request $request, InvStockRequest $stockRequest)
    {
        if (!auth()->user()->hasPermission('inventory.approve_requests')) {
            abort(403, 'Unauthorized action.');
        }

        if ($stockRequest->status !== 'submitted') {
            return back()->with('error', 'Only submitted requests can be approved.');
        }

        $stockRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('inv.requests.show', $stockRequest->id)->with('success', 'Stock request approved.');
    }

    public function reject(Request $request, InvStockRequest $stockRequest)
    {
        if (!auth()->user()->hasPermission('inventory.approve_requests')) {
            abort(403, 'Unauthorized action.');
        }

        if ($stockRequest->status !== 'submitted') {
            return back()->with('error', 'Only submitted requests can be rejected.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $stockRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return redirect()->route('inv.requests.show', $stockRequest->id)->with('success', 'Stock request rejected.');
    }

    public function issue(InvStockRequest $stockRequest)
    {
        if (!auth()->user()->hasPermission('inventory.issue_stock')) {
            abort(403, 'Unauthorized action.');
        }

        if ($stockRequest->status !== 'approved') {
            return back()->with('error', 'Only approved requests can be issued.');
        }

        try {
            DB::beginTransaction();

            $this->inventoryService->issueForRequest($stockRequest);

            $stockRequest->update([
                'status' => 'issued',
                'issued_by' => auth()->id(),
                'issued_at' => now(),
            ]);

            DB::commit();
            return redirect()->route('inv.requests.show', $stockRequest->id)->with('success', 'Inventory issued. Stock levels updated.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to issue stock: ' . $e->getMessage());
        }
    }

    public function destroy(InvStockRequest $stockRequest)
    {
        if (!auth()->user()->hasPermission('inventory.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if ($stockRequest->status !== 'draft') {
            return back()->with('error', 'Only draft requests can be deleted.');
        }

        $stockRequest->delete();

        return redirect()->route('inv.requests.index')->with('success', 'Stock request deleted.');
    }
}
