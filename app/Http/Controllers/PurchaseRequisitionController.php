<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\Department;
use App\Models\Medicine;
use App\Models\Vendor;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseRequisitionController extends Controller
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
        $query = PurchaseRequisition::with(['department', 'requester'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $requisitions = $query->paginate(25)->withQueryString();

        return view('purchase_requisitions.index', compact('requisitions', 'status'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('procurement.create')) {
            abort(403, 'Unauthorized action.');
        }

        $departments = Department::orderBy('name')->get();
        $medicines = Medicine::orderBy('name')->get();
        $nextSerial = PurchaseRequisition::nextSerialNumber();

        return view('purchase_requisitions.create', compact('departments', 'medicines', 'nextSerial'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('procurement.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'serial_number' => 'nullable|string|max:100|unique:purchase_requisitions,serial_number',
            'department_id' => 'required|exists:departments,id',
            'request_date'  => 'required|date',
            'required_by'   => 'nullable|date|after_or_equal:request_date',
            'priority'      => 'required|in:low,normal,high,urgent',
            'items'         => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity'  => 'required|numeric|min:0.01',
            'items.*.unit'      => 'nullable|string',
            'items.*.estimated_unit_price' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request) {
            $pr = PurchaseRequisition::create([
                'serial_number' => $request->serial_number ?: null,
                'pr_number'     => PurchaseRequisition::generatePrNumber(),
                'department_id' => $request->department_id,
                'requested_by'  => auth()->id(),
                'request_date'  => $request->request_date,
                'required_by'   => $request->required_by,
                'priority'      => $request->priority,
                'status'        => 'draft',
                'reason'        => $request->reason,
                'notes'         => $request->notes,
                'created_by'    => auth()->id(),
            ]);

            foreach ($request->items as $item) {
                PurchaseRequisitionItem::create([
                    'purchase_requisition_id' => $pr->id,
                    'item_name' => $item['item_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? 'units',
                    'estimated_unit_price' => $item['estimated_unit_price'] ?? 0,
                    'medicine_id' => $item['medicine_id'] ?? null,
                ]);
            }
        });

        return redirect()->route('purchase-requisitions.index')->with('success', 'Purchase Requisition created successfully.');
    }

    public function edit(PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($purchaseRequisition->status, ['approved', 'converted'])) {
            return redirect()->route('purchase-requisitions.show', $purchaseRequisition->id)
                ->with('error', 'Approved or converted purchase requisitions cannot be edited.');
        }

        $departments = Department::orderBy('name')->get();
        $medicines = Medicine::orderBy('name')->get();

        return view('purchase_requisitions.edit', compact('purchaseRequisition', 'departments', 'medicines'));
    }

    public function update(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($purchaseRequisition->status, ['approved', 'converted'])) {
            return redirect()->route('purchase-requisitions.show', $purchaseRequisition->id)
                ->with('error', 'Approved or converted purchase requisitions cannot be edited.');
        }

        $request->validate([
            'department_id' => 'required|exists:departments,id',
            'request_date'  => 'required|date',
            'required_by'   => 'nullable|date|after_or_equal:request_date',
            'priority'      => 'required|in:low,normal,high,urgent',
            'items'         => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity'  => 'required|numeric|min:0.01',
            'items.*.unit'      => 'nullable|string',
            'items.*.estimated_unit_price' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $purchaseRequisition) {
            $purchaseRequisition->update([
                'department_id' => $request->department_id,
                'request_date'  => $request->request_date,
                'required_by'   => $request->required_by,
                'priority'      => $request->priority,
                'reason'        => $request->reason,
                'notes'         => $request->notes,
            ]);

            $purchaseRequisition->items()->delete();

            foreach ($request->items as $item) {
                PurchaseRequisitionItem::create([
                    'purchase_requisition_id' => $purchaseRequisition->id,
                    'item_name' => $item['item_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit' => $item['unit'] ?? 'units',
                    'estimated_unit_price' => $item['estimated_unit_price'] ?? 0,
                    'medicine_id' => $item['medicine_id'] ?? null,
                ]);
            }
        });

        return redirect()->route('purchase-requisitions.show', $purchaseRequisition->id)->with('success', 'Purchase Requisition updated successfully.');
    }

    public function show(PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $purchaseRequisition->load(['department', 'requester', 'reviewer', 'items.medicine', 'purchaseOrder']);
        $vendors = Vendor::where('status', 'active')->orderBy('name')->get();

        return view('purchase_requisitions.show', compact('purchaseRequisition', 'vendors'));
    }

    public function submit(PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if ($purchaseRequisition->status !== 'draft') {
            return back()->with('error', 'Only draft requisitions can be submitted.');
        }

        $purchaseRequisition->update(['status' => 'submitted']);

        return back()->with('success', 'Purchase Requisition submitted for review.');
    }

    public function approve(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.approve_pr')) {
            abort(403, 'Unauthorized action.');
        }

        if ($purchaseRequisition->status !== 'submitted') {
            return back()->with('error', 'Only submitted requisitions can be approved.');
        }

        // Server-side validation: All line items must have Estimated Unit Price > 0
        $invalidItems = $purchaseRequisition->items()
            ->where(function ($q) {
                $q->whereNull('estimated_unit_price')
                  ->orWhere('estimated_unit_price', '<=', 0);
            })
            ->get();

        if ($invalidItems->isNotEmpty()) {
            $invalidNames = $invalidItems->pluck('item_name')->join(', ');
            return back()->with('error', "Cannot approve requisition. All requested items must have an Estimated Unit Price greater than zero. Invalid item(s): {$invalidNames}. Please edit the requisition and enter valid prices before approval.");
        }

        $purchaseRequisition->update([
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'notes' => $request->notes ?? $purchaseRequisition->notes,
        ]);

        return back()->with('success', 'Purchase Requisition approved.');
    }

    public function reject(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.approve_pr')) {
            abort(403, 'Unauthorized action.');
        }

        if ($purchaseRequisition->status !== 'submitted') {
            return back()->with('error', 'Only submitted requisitions can be rejected.');
        }

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $purchaseRequisition->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);

        return back()->with('success', 'Purchase Requisition rejected.');
    }

    public function convertToPo(Request $request, PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.create')) {
            abort(403, 'Unauthorized action.');
        }

        if ($purchaseRequisition->status !== 'approved') {
            return back()->with('error', 'Only approved requisitions can be converted.');
        }

        $request->validate([
            'vendor_id' => 'required|exists:vendors,id',
        ]);

        $po = DB::transaction(function () use ($purchaseRequisition, $request) {
            $subtotal = 0;
            foreach ($purchaseRequisition->items as $item) {
                $subtotal += $item->quantity * ($item->estimated_unit_price ?? 0);
            }

            $po = PurchaseOrder::create([
                'po_number' => PurchaseOrder::generatePoNumber(),
                'vendor_id' => $request->vendor_id,
                'requisition_id' => $purchaseRequisition->id,
                'order_date' => now(),
                'expected_delivery_date' => $purchaseRequisition->required_by,
                'status' => 'approved',
                'subtotal' => $subtotal,
                'discount' => 0,
                'tax' => 0,
                'total' => $subtotal,
                'notes' => 'Generated from requisition ' . $purchaseRequisition->pr_number,
                'currency' => 'USD',
                'created_by' => auth()->id(),
            ]);

            foreach ($purchaseRequisition->items as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'item_name' => $item->item_name,
                    'medicine_id' => $item->medicine_id,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->estimated_unit_price ?? 0,
                    'total_price' => $item->quantity * ($item->estimated_unit_price ?? 0),
                ]);
            }

            $purchaseRequisition->update([
                'status' => 'converted',
                'converted_to_po_id' => $po->id,
            ]);

            return $po;
        });

        return redirect()->route('purchase_orders.show', $po->id)->with('success', 'Purchase order created successfully from requisition.');
    }

    public function destroy(PurchaseRequisition $purchaseRequisition)
    {
        if (!auth()->user()->hasPermission('procurement.delete')) {
            abort(403, 'Unauthorized action.');
        }

        if ($purchaseRequisition->status !== 'draft') {
            return back()->with('error', 'Only draft requisitions can be deleted.');
        }

        $purchaseRequisition->delete();

        return redirect()->route('purchase-requisitions.index')->with('success', 'Purchase Requisition deleted.');
    }
}
