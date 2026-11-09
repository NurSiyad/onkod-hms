<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Vendor;
use App\Models\Medicine;
use Illuminate\Support\Facades\DB;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $query  = PurchaseOrder::with(['vendor', 'creator'])->latest();
        if ($status !== 'all') $query->where('status', $status);

        $orders = $query->get();
        $stats  = [
            'draft'    => PurchaseOrder::where('status', 'draft')->count(),
            'sent'     => PurchaseOrder::where('status', 'sent')->count(),
            'received' => PurchaseOrder::where('status', 'received')->count(),
            'total'    => PurchaseOrder::sum('total'),
        ];

        return view('purchase_orders.index', compact('orders', 'stats', 'status'));
    }

    public function create()
    {
        $vendors    = Vendor::where('status', 'active')->orderBy('name')->get();
        $medicines  = Medicine::orderBy('name')->get();
        $nextSerial = PurchaseOrder::nextSerialNumber();
        return view('purchase_orders.create', compact('vendors', 'medicines', 'nextSerial'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'serial_number'            => 'nullable|string|max:100|unique:purchase_orders,serial_number',
            'vendor_id'                => 'required|exists:vendors,id',
            'order_date'               => 'required|date',
            'expected_delivery_date'   => 'nullable|date|after_or_equal:order_date',
            'items'                    => 'required|array|min:1',
            'items.*.item_name'        => 'required|string',
            'items.*.quantity'         => 'required|numeric|min:0.01',
            'items.*.unit_price'       => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $subtotal = 0;
            foreach ($request->items as $item) {
                $subtotal += $item['quantity'] * $item['unit_price'];
            }
            $discount = $request->discount ?? 0;
            $tax      = $request->tax      ?? 0;
            $total    = $subtotal - $discount + $tax;

            $po = PurchaseOrder::create([
                'serial_number'           => $request->serial_number ?: null,
                'po_number'               => PurchaseOrder::generatePoNumber(),
                'vendor_id'               => $request->vendor_id,
                'order_date'              => $request->order_date,
                'expected_delivery_date'  => $request->expected_delivery_date,
                'status'                  => 'draft',
                'subtotal'                => $subtotal,
                'discount'                => $discount,
                'tax'                     => $tax,
                'total'                   => $total,
                'notes'                   => $request->notes,
                'created_by'              => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'item_name'         => $item['item_name'],
                    'medicine_id'       => $item['medicine_id'] ?? null,
                    'quantity'          => $item['quantity'],
                    'unit'              => $item['unit'] ?? null,
                    'unit_price'        => $item['unit_price'],
                    'total_price'       => $item['quantity'] * $item['unit_price'],
                ]);
            }
        });

        return redirect()->route('purchase_orders.index')->with('success', 'Purchase order created.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['vendor', 'items.medicine', 'creator', 'invoices']);
        return view('purchase_orders.show', compact('purchaseOrder'));
    }

    public function updateStatus(Request $request, PurchaseOrder $purchaseOrder)
    {
        $request->validate(['status' => 'required|in:draft,approved,sent,received,partial,cancelled']);
        $purchaseOrder->update(['status' => $request->status]);
        return back()->with('success', 'Purchase order status updated.');
    }

    public function destroy(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->invoices()->exists()) {
            return back()->with('error', 'Cannot delete PO with linked invoices.');
        }
        $purchaseOrder->delete();
        return redirect()->route('purchase_orders.index')->with('success', 'Purchase order deleted.');
    }
}
