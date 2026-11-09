<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceiptNote;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GoodsReceiptController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $status = $request->get('status', 'all');
        $query = GoodsReceiptNote::with(['purchaseOrder', 'vendor', 'receiver'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $receipts = $query->paginate(25)->withQueryString();

        return view('goods_receipts.index', compact('receipts', 'status'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('procurement.receive_goods')) {
            abort(403, 'Unauthorized action.');
        }

        $purchase_order_id = $request->get('purchase_order_id');
        $purchaseOrder = null;
        $pos = PurchaseOrder::whereIn('status', ['approved', 'sent', 'partial'])
            ->with(['vendor', 'items', 'goodsReceiptNotes.items'])
            ->latest()
            ->get()
            ->filter(function ($po) {
                $totalOrdered = $po->items->sum('quantity');
                $totalAccepted = 0;
                foreach ($po->goodsReceiptNotes as $grn) {
                    if ($grn->status === 'approved') {
                        $totalAccepted += $grn->items->sum('accepted_quantity');
                    }
                }
                return $totalAccepted < $totalOrdered;
            });

        if ($purchase_order_id) {
            $purchaseOrder = PurchaseOrder::with(['vendor', 'items'])->findOrFail($purchase_order_id);
        }

        $nextSerial = GoodsReceiptNote::nextSerialNumber();

        return view('goods_receipts.create', compact('pos', 'purchaseOrder', 'purchase_order_id', 'nextSerial'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('procurement.receive_goods')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'serial_number'     => 'nullable|string|max:100|unique:goods_receipt_notes,serial_number',
            'purchase_order_id' => 'required|exists:purchase_orders,id',
            'receipt_date'      => 'required|date',
            'delivery_note_number' => 'nullable|string|max:100',
            'vehicle_number'    => 'nullable|string|max:100',
            'items'             => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,id',
            'items.*.received_quantity'      => 'required|numeric|min:0',
            'items.*.damaged_quantity'       => 'required|numeric|min:0',
            'items.*.accepted_quantity'      => 'required|numeric|min:0',
        ]);

        $grn = DB::transaction(function () use ($request) {
            $po = PurchaseOrder::findOrFail($request->purchase_order_id);

            $grn = GoodsReceiptNote::create([
                'serial_number' => $request->serial_number ?: null,
                'grn_number' => GoodsReceiptNote::generateGrnNumber(),
                'purchase_order_id' => $po->id,
                'vendor_id' => $po->vendor_id,
                'receipt_date' => $request->receipt_date,
                'received_by' => auth()->id(),
                'delivery_note_number' => $request->delivery_note_number,
                'vehicle_number' => $request->vehicle_number,
                'status' => 'draft',
                'remarks' => $request->remarks,
                'created_by' => auth()->id(),
            ]);

            $totalOrdered = 0;
            $totalReceived = 0;

            foreach ($request->items as $itemData) {
                $poItem = PurchaseOrderItem::findOrFail($itemData['purchase_order_item_id']);
                
                GoodsReceiptItem::create([
                    'goods_receipt_note_id' => $grn->id,
                    'purchase_order_item_id' => $poItem->id,
                    'item_name' => $poItem->item_name,
                    'ordered_quantity' => $poItem->quantity,
                    'received_quantity' => $itemData['received_quantity'],
                    'accepted_quantity' => $itemData['accepted_quantity'],
                    'damaged_quantity' => $itemData['damaged_quantity'],
                    'unit' => $poItem->unit,
                    'unit_price' => $poItem->unit_price,
                    'remarks' => $itemData['remarks'] ?? null,
                ]);

                $totalOrdered += $poItem->quantity;
                // Accumulate already received + new received to check status
                $previousReceived = GoodsReceiptItem::whereHas('goodsReceiptNote', function ($q) use ($po) {
                    $q->where('purchase_order_id', $po->id)->where('status', 'approved');
                })->where('purchase_order_item_id', $poItem->id)->sum('accepted_quantity');

                $totalReceived += ($previousReceived + $itemData['accepted_quantity']);
            }

            // Update PO status
            if ($totalReceived >= $totalOrdered) {
                $po->update(['status' => 'received']);
            } else if ($totalReceived > 0) {
                $po->update(['status' => 'partial']);
            }

            return $grn;
        });

        return redirect()->route('goods-receipts.show', $grn->id)->with('success', 'Goods Receipt Note created successfully in draft.');
    }

    public function show(GoodsReceiptNote $goodsReceipt)
    {
        if (!auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $goodsReceiptNote = $goodsReceipt;
        $goodsReceiptNote->load(['purchaseOrder.items', 'vendor', 'receiver', 'approver', 'items.purchaseOrderItem']);

        return view('goods_receipts.show', compact('goodsReceiptNote'));
    }

    public function approve(GoodsReceiptNote $goodsReceipt, \App\Services\InventoryService $inventoryService)
    {
        if (!auth()->user()->hasPermission('procurement.receive_goods')) {
            abort(403, 'Unauthorized action.');
        }

        $goodsReceiptNote = $goodsReceipt;

        if ($goodsReceiptNote->status !== 'draft') {
            return back()->with('error', 'Only draft receipt notes can be approved.');
        }

        try {
            DB::beginTransaction();

            $goodsReceiptNote->update([
                'status' => 'approved',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
            ]);

            // Add items to warehouse inventory
            $inventoryService->receiveFromGrn($goodsReceiptNote);

            DB::commit();
            return back()->with('success', 'Goods Receipt Note approved. Inventory levels have been updated.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to approve receipt note: ' . $e->getMessage());
        }
    }

    public function destroy(GoodsReceiptNote $goodsReceipt)
    {
        if (!auth()->user()->hasPermission('procurement.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $goodsReceiptNote = $goodsReceipt;

        if ($goodsReceiptNote->status !== 'draft') {
            return back()->with('error', 'Only draft receipt notes can be deleted.');
        }

        $goodsReceiptNote->delete();

        return redirect()->route('goods-receipts.index')->with('success', 'Goods Receipt Note deleted.');
    }
}
