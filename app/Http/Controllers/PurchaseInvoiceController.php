<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\PurchaseOrder;
use App\Models\Vendor;
use App\Models\Account;
use App\Models\Medicine;
use App\Models\InvItem;
use App\Models\Warehouse;
use App\Models\ErpJournalEntry;
use App\Services\InventoryService;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PurchaseInvoiceController extends Controller
{
    // =========================================================================
    // PRIVATE HELPERS  (mirror the GRN approval workflow exactly)
    // =========================================================================

    /**
     * Resolve or create an InvItem for a given item name / medicine_id.
     */
    private function resolveInvItem(string $itemName, ?int $medicineId, float $unitPrice): InvItem
    {
        return InventoryService::resolveOrCreateInvItem($itemName, $medicineId, $unitPrice);
    }

    /**
     * Resolve or create a Medicine for a given invoice item.
     */
    private function resolveMedicine(string $itemName, ?int $medicineId, float $unitPrice, string $unit, ?string $batchRef): Medicine
    {
        $invItem = InventoryService::resolveOrCreateInvItem($itemName, $medicineId, $unitPrice);
        if ($invItem->medicine_id) {
            $med = Medicine::find($invItem->medicine_id);
            if ($med) {
                if ($batchRef && empty($med->batch_number)) {
                    $med->update(['batch_number' => $batchRef]);
                }
                return $med;
            }
        }

        if ($medicineId) {
            $medicine = Medicine::find($medicineId);
            if ($medicine) return $medicine;
        }

        $medicine = Medicine::where('name', $itemName)->first();
        if ($medicine) return $medicine;

        return Medicine::create([
            'name'         => $itemName,
            'category'     => 'General',
            'unit'         => $unit ?: 'pcs',
            'unit_id'      => 1,
            'price'        => round($unitPrice * 1.2, 2),
            'cost'         => $unitPrice,
            'average_cost' => $unitPrice,
            'stock'        => 0,
            'status'       => 1,
            'batch_number' => $batchRef,
        ]);
    }

    /**
     * Receive inventory stock for every item in a direct purchase invoice.
     * Produces the same result as InventoryService::receiveFromGrn().
     *
     * Gross unit-cost policy (consistent with postInvoiceJournal):
     *   The GL Inventory Asset (104000) is debited for the gross subtotal.
     *   The subledger must therefore also record gross unit cost (= item->unit_price)
     *   so that both the GL and the inventory subledger use the same cost basis.
     *
     *   The vendor discount is recognised as income (Discount Received account credit)
     *   in the GL journal — it is not deducted from per-unit inventory cost.
     *   This is the standard gross-method treatment for purchase trade discounts.
     *
     *   Consistency invariant:
     *     GL Dr Inventory = subtotal (sum of gross line totals)
     *     Subledger Σ(qty × unit_cost) = subtotal
     *     Both = gross cost basis.
     */
    private function receiveDirectInvoiceStock(PurchaseInvoice $invoice, InventoryService $inventoryService): void
    {
        $pharmWare   = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
        $mainWare    = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
        $warehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

        foreach ($invoice->items as $item) {
            $qty   = (float) $item->quantity;
            $price = (float) $item->unit_price;   // GROSS unit price — matches GL Dr subtotal
            if ($qty <= 0) continue;

            $invItem = InventoryService::resolveOrCreateInvItem($item->item_name, $item->medicine_id, $price);

            // Link medicine_id on the invoice item if missing
            if (!$item->medicine_id && $invItem->medicine_id) {
                $item->update(['medicine_id' => $invItem->medicine_id]);
            }

            // Receive stock at gross unit cost (consistent with GL Inventory Asset debit)
            $inventoryService->receiveStock(
                $warehouseId,
                $invItem->id,
                $qty,
                $invoice->invoice_number,   // batch reference = invoice number
                null,                        // no expiry date
                $price,
                get_class($invoice),
                $invoice->id,
                'Received from Direct Purchase Invoice ' . $invoice->invoice_number
            );
        }
    }

    /**
     * Reverse the stock that was received for a direct purchase invoice.
     * Called before editing or deleting an approved direct invoice.
     */
    private function reverseDirectInvoiceStock(PurchaseInvoice $invoice, InventoryService $inventoryService): void
    {
        $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
        $mainWare  = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
        $warehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

        foreach ($invoice->items as $item) {
            $qty = (float) $item->quantity;
            if ($qty <= 0) continue;

            $invItem = null;
            if ($item->medicine_id) {
                $invItem = InvItem::where('medicine_id', $item->medicine_id)->first();
            }
            if (!$invItem) {
                $invItem = InvItem::where('name', $item->item_name)->first();
            }
            if (!$invItem) continue; // nothing to reverse

            // Try to consume the exact batch first, then fall back to FEFO
            try {
                $inventoryService->consumeStock(
                    $warehouseId,
                    $invItem->id,
                    $qty,
                    $invoice->invoice_number,
                    get_class($invoice),
                    $invoice->id,
                    'Reversal: Direct Purchase Invoice ' . $invoice->invoice_number
                );
            } catch (\Exception $e) {
                try {
                    $inventoryService->consumeStock(
                        $warehouseId,
                        $invItem->id,
                        $qty,
                        null, // FEFO auto-select
                        get_class($invoice),
                        $invoice->id,
                        'Reversal (FEFO): Direct Purchase Invoice ' . $invoice->invoice_number
                    );
                } catch (\Exception $ex) {
                    Log::error(
                        "Could not reverse stock for invoice {$invoice->invoice_number}, " .
                        "item '{$item->item_name}': " . $ex->getMessage()
                    );
                }
            }
        }
    }

    /**
     * Post journal entries for a purchase invoice.
     *
     * Gross-method with Discount Received when a discount account is selected:
     *   Dr  Inventory/Expense   subtotal
     *   Cr  Accounts Payable    total   (net = subtotal - discount + tax)
     *   Cr  Discount Account    discount
     *
     * Tax is currently folded into the net total (no separate tax-receivable
     * account exists in the chart of accounts). When a tax-receivable account
     * is added, this method can be extended.
     *
     * Zero-discount invoices post the original 2-line entry unchanged.
     */
    private function postInvoiceJournal(PurchaseInvoice $invoice, bool $isInventory): void
    {
        $apAccount = Account::withoutGlobalScopes()->where('code', '201000')->first();

        $debitAccount = null;
        if ($isInventory) {
            $debitAccount = Account::withoutGlobalScopes()->where('code', '104000')->first()
                         ?? Account::withoutGlobalScopes()->where('code', '104100')->first();
        }
        if (!$debitAccount && $invoice->account_id) {
            $debitAccount = Account::withoutGlobalScopes()->find($invoice->account_id);
        }
        if (!$debitAccount) {
            $debitAccount = Account::withoutGlobalScopes()->where('code', '503000')->first()
                         ?? Account::withoutGlobalScopes()->where('type', 'expense')->first();
        }

        if (!$apAccount || !$debitAccount) return;

        $label    = $isInventory ? 'Inventory received' : 'Expense/service';
        $discount = (float) $invoice->discount;

        // Build journal lines using gross-method when a discount account is set.
        if ($discount > 0 && $invoice->discount_account_id) {
            $discountAccount = Account::withoutGlobalScopes()->find($invoice->discount_account_id);
        } else {
            $discountAccount = null;
        }

        if ($discountAccount && $discount > 0) {
            // Gross-method: Dr debit for subtotal, Cr AP for net total, Cr discount account for discount.
            // Tax is included in the net AP credit (subtotal - discount + tax = total).
            $subtotal = (float) $invoice->subtotal;
            $lines = [
                [
                    'account_id'  => $debitAccount->id,
                    'debit'       => $subtotal,
                    'credit'      => 0.00,
                    'description' => "{$label} from {$invoice->invoice_number} (gross)",
                ],
                [
                    'account_id'  => $apAccount->id,
                    'debit'       => 0.00,
                    'credit'      => (float) $invoice->total,
                    'description' => "AP liability to vendor - {$invoice->invoice_number}",
                ],
                [
                    'account_id'  => $discountAccount->id,
                    'debit'       => 0.00,
                    'credit'      => $discount,
                    'description' => "Purchase discount received - {$invoice->invoice_number}",
                ],
            ];
        } else {
            // No discount or no discount account: original 2-line net-total entry.
            $lines = [
                [
                    'account_id'  => $debitAccount->id,
                    'debit'       => (float) $invoice->total,
                    'credit'      => 0.00,
                    'description' => "{$label} from {$invoice->invoice_number}",
                ],
                [
                    'account_id'  => $apAccount->id,
                    'debit'       => 0.00,
                    'credit'      => (float) $invoice->total,
                    'description' => "AP liability to vendor - {$invoice->invoice_number}",
                ],
            ];
        }

        (new FinancialPostingEngine())->post(
            $invoice->invoice_date->format('Y-m-d'),
            "Purchase Invoice approval - {$invoice->invoice_number}",
            'procurement',
            $invoice->id,
            $invoice->invoice_number,
            $lines,
            auth()->id()
        );
    }

    /**
     * Sync the invoice number as the batch_number on every Medicine linked to
     * this invoice. Called after approval so the Medicine Inventory table always
     * shows the correct latest invoice reference in the Batch No. column.
     *
     * Works for both direct invoices (via purchase_invoice_items) and
     * PO-linked invoices (via purchase_order_items).
     */
    private function syncMedicineBatchNumbers(PurchaseInvoice $invoice): void
    {
        $invoiceNumber = $invoice->invoice_number;
        $medicineIds   = collect();

        if ($invoice->purchase_order_id) {
            // PO-linked: gather medicine IDs from the PO items, matching by ID or name
            $po = PurchaseOrder::with('items')->find($invoice->purchase_order_id);
            if ($po) {
                foreach ($po->items as $poItem) {
                    if ($poItem->medicine_id) {
                        $medicineIds->push($poItem->medicine_id);
                    } else {
                        $med = Medicine::where('name', $poItem->item_name)->first();
                        if ($med) $medicineIds->push($med->id);
                    }
                }
            }
        } else {
            // Direct invoice: gather medicine IDs from the invoice items
            $invoice->loadMissing('items');
            foreach ($invoice->items as $item) {
                if ($item->medicine_id) {
                    $medicineIds->push($item->medicine_id);
                } else {
                    $med = Medicine::where('name', $item->item_name)->first();
                    if ($med) $medicineIds->push($med->id);
                }
            }
        }

        $medicineIds = $medicineIds->unique()->filter()->values();
        if ($medicineIds->isNotEmpty()) {
            // Disable sync hooks during this targeted update to prevent loops
            InvItem::$isSyncing  = true;
            Medicine::$isSyncing = true;
            try {
                Medicine::whereIn('id', $medicineIds)->update(['batch_number' => $invoiceNumber]);
            } finally {
                InvItem::$isSyncing  = false;
                Medicine::$isSyncing = false;
            }
        }
    }

    /**
     * Delete all journal entries previously posted for an invoice.
     */
    private function deleteInvoiceJournalEntries(PurchaseInvoice $invoice): void
    {
        $entries = ErpJournalEntry::where('source_module', 'procurement')
            ->where('source_id', $invoice->id)
            ->get();

        foreach ($entries as $entry) {
            foreach ($entry->lines as $line) {
                $line->delete();
            }
            $entry->delete();
        }
    }

    // =========================================================================
    // PUBLIC CONTROLLER ACTIONS
    // =========================================================================

    public function index(Request $request)
    {
        $status = $request->get('payment_status', 'all');
        $query  = PurchaseInvoice::with(['vendor', 'creator'])->orderBy('id', 'desc');
        if ($status !== 'all') $query->where('payment_status', $status);

        $invoices = $query->get();

        // ── Unified AP formula ──────────────────────────────────────────────────────
        // Outstanding = SUM(total − paid_amount) for approved invoices that are
        // unpaid or partially paid.  This MUST match Account::recalculateBalance()
        // for code 201000 and Vendor::getOutstandingBalanceAttribute().
        $stats = [
            'unpaid'  => PurchaseInvoice::getOutstandingPayables(),
            'partial' => (float) PurchaseInvoice::where('status', 'approved')
                            ->where('payment_status', 'partial')
                            ->sum('paid_amount'),
            'paid'    => (float) PurchaseInvoice::where('status', 'approved')
                            ->where('payment_status', 'paid')
                            ->sum('total'),
        ];

        return view('purchase_invoices.index', compact('invoices', 'stats', 'status'));
    }

    public function create()
    {
        $vendors  = Vendor::where('status', 'active')->orderBy('name')->get();
        $orders   = PurchaseOrder::whereIn('status', ['approved', 'sent', 'received', 'partial'])
                                 ->with(['vendor', 'items'])->latest()->get();
        $medicines = Medicine::orderBy('name')->get();
        $nextSerial = PurchaseInvoice::nextSerialNumber();

        // Eligible discount accounts: COA-only revenue accounts (purchase discount received is income).
        $discountAccounts = Account::withoutGlobalScopes()
            ->where('is_coa_only', true)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->where('type', 'revenue')
            ->orderBy('code')
            ->get();

        return view('purchase_invoices.create', compact('vendors', 'orders', 'medicines', 'nextSerial', 'discountAccounts'));
    }

    public function store(Request $request)
    {
        $discountVal = (float) ($request->discount ?? 0);

        $request->validate([
            'serial_number'       => 'nullable|string|max:100|unique:purchase_invoices,serial_number',
            'invoice_number'      => 'nullable|string|max:100|unique:purchase_invoices,invoice_number',
            'vendor_id'           => 'required|exists:vendors,id',
            'invoice_date'        => 'required|date',
            'due_date'            => 'nullable|date|after_or_equal:invoice_date',
            'subtotal'            => 'required|numeric|min:0',
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScopes()->where('id', $value)->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif ($account->type !== 'revenue') {
                            $fail('The discount account must be a revenue account.');
                        } elseif ($account->is_active !== null && !$account->is_active) {
                            $fail('The selected discount account is inactive.');
                        }
                    }
                },
            ],
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        $subtotal = (float) $request->subtotal;
        $discount = $discountVal;
        $tax      = (float) ($request->tax ?? 0);
        $total    = $subtotal - $discount + $tax;

        $invoice = PurchaseInvoice::create([
            'serial_number'       => $request->serial_number ?: null,
            'invoice_number'      => $request->invoice_number ?: PurchaseInvoice::generateInvoiceNumber(),
            'vendor_id'           => $request->vendor_id,
            'purchase_order_id'   => $request->purchase_order_id,
            'invoice_date'        => $request->invoice_date,
            'due_date'            => $request->due_date,
            'subtotal'            => $subtotal,
            'discount'            => $discount,
            'tax'                 => $tax,
            'total'               => $total,
            'paid_amount'         => 0,
            'payment_status'      => 'unpaid',
            'status'              => 'pending',
            'account_id'          => $request->account_id,
            'discount_account_id' => $discount > 0 ? (int) $request->discount_account_id : null,
            'notes'               => $request->notes,
            'created_by'          => auth()->id(),
        ]);

        // Save direct line items when no PO is linked
        if (!$request->purchase_order_id && $request->has('items')) {
            foreach ($request->items as $item) {
                $itemName = $item['item_name'] ?? '';
                $medicineId = $item['medicine_id'] ?: null;

                if (empty($itemName) && $medicineId) {
                    $med = Medicine::find($medicineId);
                    if ($med) {
                        $itemName = $med->name;
                    }
                }

                if (!empty($itemName) && !$medicineId) {
                    $med = Medicine::where('name', $itemName)->first();
                    if ($med) {
                        $medicineId = $med->id;
                    }
                }

                if (empty($itemName)) continue;
                $qty   = (float) ($item['quantity']  ?? 1);
                $price = (float) ($item['unit_price'] ?? 0);
                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'item_name'           => $itemName,
                    'medicine_id'         => $medicineId,
                    'quantity'            => $qty,
                    'unit'                => $item['unit'] ?? null,
                    'unit_price'          => $price,
                    'total_price'         => $qty * $price,
                ]);
            }
        }


        // Update vendor balance
        Vendor::find($request->vendor_id)->increment('balance_due', $total);

        return redirect()->route('purchase_invoices.index')->with('success', 'Purchase invoice created.');
    }

    public function show(PurchaseInvoice $purchaseInvoice)
    {
        $purchaseInvoice->load([
            'vendor',
            'purchaseOrder.items',
            'vendorPayments',
            'creator',
            'approver',
            'items.medicine',
        ]);
        return view('purchase_invoices.show', compact('purchaseInvoice'));
    }

    public function approve(PurchaseInvoice $purchaseInvoice)
    {
        try {
            DB::transaction(function () use ($purchaseInvoice) {

                $purchaseInvoice->update([
                    'status'      => 'approved',
                    'approved_by' => auth()->id(),
                    'approved_at' => now(),
                ]);

                $isInventory = false;

                // ── Procurement (PO-linked) invoice ────────────────────────────
                if ($purchaseInvoice->purchase_order_id) {
                    $po = PurchaseOrder::with('items')->find($purchaseInvoice->purchase_order_id);
                    if ($po) {
                        foreach ($po->items as $poItem) {
                            $linked = InvItem::where('name', $poItem->item_name)->first()
                                  ?? ($poItem->medicine_id
                                      ? InvItem::where('medicine_id', $poItem->medicine_id)->first()
                                      : null);
                            if ($linked) { $isInventory = true; break; }
                        }

                        // Close PO when fully invoiced
                        $invoicedSoFar = $po->invoices()
                            ->where('status', 'approved')
                            ->where('id', '!=', $purchaseInvoice->id)
                            ->sum('total');
                        if (($invoicedSoFar + $purchaseInvoice->total) >= $po->total) {
                            $po->update(['status' => 'closed']);
                        }
                    }

                // ── Direct Purchase Invoice ─────────────────────────────────────
                } else {
                    $purchaseInvoice->load('items');
                    if ($purchaseInvoice->items->isNotEmpty()) {
                        $isInventory = true;
                        // Receive stock exactly like GRN approval
                        $this->receiveDirectInvoiceStock(
                            $purchaseInvoice,
                            app(InventoryService::class)
                        );
                    }
                }

                // ── Post to General Ledger ──────────────────────────────────────
                $this->postInvoiceJournal($purchaseInvoice, $isInventory);

                // ── Sync batch_number on linked Medicines ───────────────────────
                // The Batch No. column in Medicine Inventory must show the invoice
                // number for every medicine received through this invoice.
                $this->syncMedicineBatchNumbers($purchaseInvoice);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to approve invoice: ' . $e->getMessage());
        }

        return back()->with('success', 'Invoice approved and posted to General Ledger.');
    }

    public function edit(PurchaseInvoice $purchaseInvoice)
    {
        // Opening Balance invoices can only be edited from the Vendor Details page
        if (str_starts_with($purchaseInvoice->invoice_number, 'OPB-VND-')) {
            return redirect()->route('vendors.show', $purchaseInvoice->vendor_id)
                ->with('error', 'Opening Balance transactions can only be edited from the Vendor Details page.');
        }
        // Procurement invoices are read-only
        if ($purchaseInvoice->purchase_order_id) {
            abort(403, 'Procurement-generated purchase invoices cannot be edited here.');
        }

        $vendors   = Vendor::where('status', 'active')->orderBy('name')->get();
        $medicines = Medicine::orderBy('name')->get();
        $purchaseInvoice->load('items');

        // Eligible discount accounts: COA-only revenue accounts
        $discountAccounts = Account::withoutGlobalScopes()
            ->where('is_coa_only', true)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->where('type', 'revenue')
            ->orderBy('code')
            ->get();

        return view('purchase_invoices.edit', compact('purchaseInvoice', 'vendors', 'medicines', 'discountAccounts'));
    }

    public function update(Request $request, PurchaseInvoice $purchaseInvoice)
    {
        // Opening Balance invoices can only be edited from the Vendor Details page
        if (str_starts_with($purchaseInvoice->invoice_number, 'OPB-VND-')) {
            return redirect()->route('vendors.show', $purchaseInvoice->vendor_id)
                ->with('error', 'Opening Balance transactions can only be edited from the Vendor Details page.');
        }
        // Procurement invoices are read-only
        if ($purchaseInvoice->purchase_order_id) {
            abort(403, 'Procurement-generated purchase invoices cannot be edited here.');
        }

        $discountVal = (float) ($request->discount ?? 0);

        $request->validate([
            'vendor_id'           => 'required|exists:vendors,id',
            'invoice_date'        => 'required|date',
            'due_date'            => 'nullable|date|after_or_equal:invoice_date',
            'subtotal'            => 'required|numeric|min:0',
            'discount_account_id' => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScopes()->where('id', $value)->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif ($account->type !== 'revenue') {
                            $fail('The discount account must be a revenue account.');
                        } elseif ($account->is_active !== null && !$account->is_active) {
                            $fail('The selected discount account is inactive.');
                        }
                    }
                },
            ],
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        $subtotal = (float) $request->subtotal;
        $discount = $discountVal;
        $tax      = (float) ($request->tax ?? 0);
        $newTotal = $subtotal - $discount + $tax;
        $newDiscountAccountId = $discount > 0 ? (int) $request->discount_account_id : null;

        try {
            DB::transaction(function () use ($request, $purchaseInvoice, $subtotal, $discount, $tax, $newTotal, $newDiscountAccountId) {
                $wasApproved = $purchaseInvoice->status === 'approved';
                $oldTotal    = (float) $purchaseInvoice->total;
                $oldVendorId = $purchaseInvoice->vendor_id;

                $inventoryService = app(InventoryService::class);

                // ── Step 1: Reverse previous effects if invoice was approved ──────
                if ($wasApproved) {
                    $purchaseInvoice->load('items');
                    $this->reverseDirectInvoiceStock($purchaseInvoice, $inventoryService);
                    $this->deleteInvoiceJournalEntries($purchaseInvoice);
                }

                // ── Step 2: Adjust vendor balance (old vendor, old total) ─────────
                Vendor::find($oldVendorId)->decrement('balance_due', $oldTotal);

                // ── Step 3: Update invoice header ────────────────────────────────
                $purchaseInvoice->update([
                    'vendor_id'           => $request->vendor_id,
                    'invoice_date'        => $request->invoice_date,
                    'due_date'            => $request->due_date,
                    'subtotal'            => $subtotal,
                    'discount'            => $discount,
                    'tax'                 => $tax,
                    'total'               => $newTotal,
                    'discount_account_id' => $newDiscountAccountId,
                    'notes'               => $request->notes,
                ]);

                // ── Step 4: Replace line items ────────────────────────────────────
                $purchaseInvoice->items()->delete();

                if ($request->has('items')) {
                    foreach ($request->items as $itemData) {
                        $itemName = $itemData['item_name'] ?? '';
                        $medicineId = $itemData['medicine_id'] ?: null;

                        if (empty($itemName) && $medicineId) {
                            $med = Medicine::find($medicineId);
                            if ($med) {
                                $itemName = $med->name;
                            }
                        }

                        if (!empty($itemName) && !$medicineId) {
                            $med = Medicine::where('name', $itemName)->first();
                            if ($med) {
                                $medicineId = $med->id;
                            }
                        }

                        if (empty($itemName)) continue;
                        $qty   = (float) ($itemData['quantity']  ?? 1);
                        $price = (float) ($itemData['unit_price'] ?? 0);
                        PurchaseInvoiceItem::create([
                            'purchase_invoice_id' => $purchaseInvoice->id,
                            'item_name'           => $itemName,
                            'medicine_id'         => $medicineId,
                            'quantity'            => $qty,
                            'unit'                => $itemData['unit'] ?? null,
                            'unit_price'          => $price,
                            'total_price'         => $qty * $price,
                        ]);
                    }
                }


                // ── Step 5: Adjust vendor balance (new vendor, new total) ─────────
                Vendor::find($request->vendor_id)->increment('balance_due', $newTotal);

                // ── Step 6: Re-apply inventory + GL if the invoice is approved ────
                if ($wasApproved) {
                    $purchaseInvoice->load('items'); // fresh items
                    if ($purchaseInvoice->items->isNotEmpty()) {
                        $this->receiveDirectInvoiceStock($purchaseInvoice, $inventoryService);
                    }
                    $this->postInvoiceJournal($purchaseInvoice, true);
                }
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update invoice: ' . $e->getMessage())->withInput();
        }

        return redirect()->route('purchase_invoices.index')->with('success', 'Purchase invoice updated successfully.');
    }

    public function destroy(PurchaseInvoice $purchaseInvoice)
    {
        // Opening Balance invoices cannot be deleted from Purchase Invoices — managed from Vendor Details
        if (str_starts_with($purchaseInvoice->invoice_number, 'OPB-VND-')) {
            return redirect()->route('vendors.show', $purchaseInvoice->vendor_id)
                ->with('error', 'Opening Balance transactions cannot be deleted here. Edit them from the Vendor Details page.');
        }
        if ($purchaseInvoice->payment_status !== 'unpaid') {
            return back()->with('error', 'Cannot delete an invoice that has payments recorded.');
        }

        try {
            DB::transaction(function () use ($purchaseInvoice) {
                $inventoryService = app(InventoryService::class);

                // Reverse stock and GL for approved direct invoices
                if ($purchaseInvoice->status === 'approved' && !$purchaseInvoice->purchase_order_id) {
                    $purchaseInvoice->load('items');
                    if ($purchaseInvoice->items->isNotEmpty()) {
                        $this->reverseDirectInvoiceStock($purchaseInvoice, $inventoryService);
                    }
                    $this->deleteInvoiceJournalEntries($purchaseInvoice);
                }

                // Adjust vendor balance
                Vendor::find($purchaseInvoice->vendor_id)->decrement('balance_due', $purchaseInvoice->total);

                $purchaseInvoice->delete();
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete invoice: ' . $e->getMessage());
        }

        return redirect()->route('purchase_invoices.index')->with('success', 'Invoice deleted.');
    }
}
