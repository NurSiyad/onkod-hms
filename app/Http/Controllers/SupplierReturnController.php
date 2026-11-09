<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use App\Models\SupplierReturnAsset;
use App\Models\Vendor;
use App\Models\PurchaseInvoice;
use App\Models\GoodsReceiptNote;
use App\Models\Warehouse;
use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Models\Medicine;
use App\Models\FixedAsset;
use App\Models\Account;
use App\Services\InventoryService;
use App\Services\AssetService;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Exception;

class SupplierReturnController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected AssetService $assetService,
        protected FinancialPostingEngine $postingEngine
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('supplier_returns.view') && !auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query = SupplierReturn::with(['vendor', 'purchaseInvoice', 'creator', 'completer'])
            ->orderBy('id', 'desc');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('vendor_id')) {
            $query->where('vendor_id', $request->vendor_id);
        }

        if ($request->filled('return_type')) {
            $query->where('return_type', $request->return_type);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('return_number', 'like', "%{$s}%")
                  ->orWhere('return_reason', 'like', "%{$s}%")
                  ->orWhereHas('vendor', function ($vq) use ($s) {
                      $vq->where('name', 'like', "%{$s}%")
                         ->orWhere('company_name', 'like', "%{$s}%");
                  });
            });
        }

        $returns = $query->paginate(20)->withQueryString();
        $vendors = Vendor::where('status', 'active')->orderBy('name')->get();

        $stats = [
            'total_returns'     => SupplierReturn::count(),
            'completed_returns' => SupplierReturn::where('status', 'completed')->count(),
            'total_value'       => (float) SupplierReturn::where('status', 'completed')->sum('total_value'),
            'draft_returns'     => SupplierReturn::where('status', 'draft')->count(),
        ];

        return view('supplier_returns.index', compact('returns', 'vendors', 'stats'));
    }

    public function create(Request $request)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') && !auth()->user()->hasPermission('procurement.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $vendors     = Vendor::where('status', 'active')->orderBy('name')->get();
        $warehouses  = Warehouse::where('status', 'active')->get();
        $nextSerial  = SupplierReturn::nextSerialNumber();
        $invItems    = InvItem::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('medicine_id')
                  ->orWhereHas('medicine');
            })
            ->orderBy('name')
            ->get();
        
        $selectedVendorId = $request->get('vendor_id');
        $selectedType     = $request->get('return_type', 'medicine');
        $selectedInvoiceId = $request->get('purchase_invoice_id');

        $invoices = [];
        $vendorAssets = [];
        if ($selectedVendorId) {
            $invoices = PurchaseInvoice::where('vendor_id', $selectedVendorId)
                ->where('status', 'approved')
                // Exclude Opening Balance invoices
                ->where('invoice_number', 'not like', 'OPB-%')
                ->where(function ($q) {
                    $q->whereNull('notes')
                      ->orWhere(function ($q2) {
                          $q2->where('notes', 'not like', '%Opening Balance%')
                             ->where('notes', 'not like', '%Open Balance%')
                             ->where('notes', 'not like', '%opening balance%');
                      });
                })
                ->where(function ($q) {
                    $q->whereNotNull('purchase_order_id')
                      ->orWhereHas('items');
                })
                ->latest()
                ->get();

            $vendorAssets = FixedAsset::where('vendor_id', $selectedVendorId)
                ->whereNotIn('status', ['disposed', 'lost'])
                ->orderBy('name')
                ->get();
        }

        return view('supplier_returns.create', compact(
            'vendors',
            'warehouses',
            'nextSerial',
            'invItems',
            'selectedVendorId',
            'selectedType',
            'selectedInvoiceId',
            'invoices',
            'vendorAssets'
        ));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') && !auth()->user()->hasPermission('procurement.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $rules = [
            'serial_number'       => 'nullable|string|max:100|unique:supplier_returns,serial_number',
            'return_type'         => 'required|in:medicine,asset',
            'vendor_id'           => 'required|exists:vendors,id',
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'grn_id'              => 'nullable|exists:goods_receipt_notes,id',
            'return_date'         => 'required|date',
            'return_reason'       => 'required|string|max:1000',
            'notes'               => 'nullable|string',
        ];

        if ($request->return_type === 'medicine') {
            $rules['items']                     = 'required|array|min:1';
            $rules['items.*.inv_item_id']       = 'required|exists:inv_items,id';
            $rules['items.*.quantity_returned'] = 'required|numeric|min:0.01';
            $rules['items.*.unit_cost']         = 'required|numeric|min:0';
            $rules['items.*.warehouse_id']      = 'nullable|exists:inv_warehouses,id';
            $rules['items.*.batch_number']      = 'nullable|string|max:100';
        } else {
            $rules['fixed_asset_id'] = 'required|exists:fixed_assets,id';
        }

        $validated = $request->validate($rules);

        return DB::transaction(function () use ($request, $validated) {
            $returnNumber = SupplierReturn::generateReturnNumber();

            $totalValue = 0;
            if ($request->return_type === 'medicine') {
                foreach ($request->items as $item) {
                    $totalValue += ((float) $item['quantity_returned']) * ((float) $item['unit_cost']);
                }
            } else {
                $asset = FixedAsset::findOrFail($request->fixed_asset_id);
                $totalValue = (float) $asset->book_value;
            }

            $supplierReturn = SupplierReturn::create([
                'serial_number'       => $request->serial_number ?: null,
                'return_number'       => $returnNumber,
                'return_type'         => $request->return_type,
                'vendor_id'           => $request->vendor_id,
                'purchase_invoice_id' => $request->purchase_invoice_id ?: null,
                'grn_id'              => $request->grn_id ?: null,
                'return_date'         => $request->return_date,
                'return_reason'       => $request->return_reason,
                'notes'               => $request->notes,
                'status'              => 'draft',
                'total_value'         => $totalValue,
                'created_by'          => auth()->id(),
            ]);

            if ($request->return_type === 'medicine') {
                foreach ($request->items as $item) {
                    $invItem = InvItem::find($item['inv_item_id']);
                    $qty     = (float) $item['quantity_returned'];
                    $cost    = (float) $item['unit_cost'];
                    $val     = $qty * $cost;

                    $medicineId = ($invItem && $invItem->medicine_id && Medicine::where('id', $invItem->medicine_id)->exists())
                        ? $invItem->medicine_id
                        : null;

                    SupplierReturnItem::create([
                        'supplier_return_id'  => $supplierReturn->id,
                        'inv_item_id'         => $item['inv_item_id'],
                        'medicine_id'         => $medicineId,
                        'warehouse_id'        => $item['warehouse_id'] ?? null,
                        'batch_number'        => $item['batch_number'] ?? null,
                        'quantity_returned'   => $qty,
                        'unit_cost'           => $cost,
                        'total_value'         => $val,
                        'purchase_invoice_id' => $request->purchase_invoice_id ?: null,
                        'grn_id'              => $request->grn_id ?: null,
                    ]);
                }
            } else {
                $asset = FixedAsset::findOrFail($request->fixed_asset_id);
                SupplierReturnAsset::create([
                    'supplier_return_id'       => $supplierReturn->id,
                    'fixed_asset_id'           => $asset->id,
                    'purchase_cost'            => $asset->purchase_cost,
                    'accumulated_depreciation' => $asset->accumulated_depreciation,
                    'net_book_value'           => $asset->book_value,
                    'return_value'             => $asset->book_value,
                ]);
            }

            // Auto-complete immediately if user clicked Complete
            if ($request->get('action') === 'complete') {
                $this->processComplete($supplierReturn);
                return redirect()->route('supplier-returns.show', $supplierReturn)
                    ->with('success', "Supplier return {$supplierReturn->return_number} completed successfully and posted to General Ledger.");
            }

            return redirect()->route('supplier-returns.show', $supplierReturn)
                ->with('success', "Draft supplier return {$supplierReturn->return_number} created successfully.");
        });
    }

    public function show(SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.view') && !auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $supplierReturn->load([
            'vendor',
            'purchaseInvoice.items',
            'grn',
            'items.invItem.medicine',
            'items.warehouse',
            'assetReturn.fixedAsset.category',
            'journalEntry.lines.account',
            'creator',
            'completer',
        ]);

        return view('supplier_returns.show', compact('supplierReturn'));
    }

    public function edit(SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') 
            && !auth()->user()->hasPermission('supplier_returns.edit')
            && !auth()->user()->hasPermission('procurement.manage')
            && !auth()->user()->hasPermission('procurement.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if (!in_array($supplierReturn->status, ['draft', 'completed'])) {
            return redirect()->route('supplier-returns.show', $supplierReturn)
                ->with('error', 'Only draft or completed supplier returns can be edited.');
        }

        $supplierReturn->load(['items', 'assetReturn']);
        $vendors     = Vendor::where('status', 'active')->orderBy('name')->get();
        $warehouses  = Warehouse::where('status', 'active')->get();
        $invItems    = InvItem::where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('medicine_id')
                  ->orWhereHas('medicine');
            })
            ->orderBy('name')
            ->get();

        $invoices = PurchaseInvoice::where('vendor_id', $supplierReturn->vendor_id)
            ->where('status', 'approved')
            // Exclude Opening Balance invoices
            ->where('invoice_number', 'not like', 'OPB-%')
            ->where(function ($q) {
                $q->whereNull('notes')
                  ->orWhere(function ($q2) {
                      $q2->where('notes', 'not like', '%Opening Balance%')
                         ->where('notes', 'not like', '%Open Balance%')
                         ->where('notes', 'not like', '%opening balance%');
                  });
            })
            ->where(function ($q) {
                $q->whereNotNull('purchase_order_id')
                  ->orWhereHas('items');
            })
            ->latest()
            ->get();

        $vendorAssets = FixedAsset::where('vendor_id', $supplierReturn->vendor_id)
            ->where(function($q) use ($supplierReturn) {
                $q->whereNotIn('status', ['disposed', 'lost']);
                if ($supplierReturn->assetReturn) {
                    $q->orWhere('id', $supplierReturn->assetReturn->fixed_asset_id);
                }
            })
            ->orderBy('name')
            ->get();

        return view('supplier_returns.edit', compact(
            'supplierReturn',
            'vendors',
            'warehouses',
            'invItems',
            'invoices',
            'vendorAssets'
        ));
    }

    public function update(Request $request, SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') 
            && !auth()->user()->hasPermission('supplier_returns.edit')
            && !auth()->user()->hasPermission('procurement.manage')
            && !auth()->user()->hasPermission('procurement.edit')) {
            abort(403, 'Unauthorized action.');
        }

        if (!in_array($supplierReturn->status, ['draft', 'completed'])) {
            return redirect()->route('supplier-returns.show', $supplierReturn)
                ->with('error', 'Only draft or completed supplier returns can be updated.');
        }

        $rules = [
            'return_date'   => 'required|date',
            'return_reason' => 'required|string|max:1000',
            'notes'         => 'nullable|string',
        ];

        if ($supplierReturn->return_type === 'medicine') {
            $rules['items']                     = 'required|array|min:1';
            $rules['items.*.inv_item_id']       = 'required|exists:inv_items,id';
            $rules['items.*.quantity_returned'] = 'required|numeric|min:0.01';
            $rules['items.*.unit_cost']         = 'required|numeric|min:0';
            $rules['items.*.warehouse_id']      = 'nullable|exists:inv_warehouses,id';
            $rules['items.*.batch_number']      = 'nullable|string|max:100';
        } else {
            $rules['fixed_asset_id'] = 'required|exists:fixed_assets,id';
        }

        $request->validate($rules);

        $wasCompleted = ($supplierReturn->status === 'completed');

        try {
            $result = DB::transaction(function () use ($request, $supplierReturn, $wasCompleted) {

                // ─── STEP 1: If previously completed, reverse all effects ────────────
                if ($wasCompleted) {
                    if ($supplierReturn->return_type === 'medicine') {
                        $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
                        $mainWare  = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
                        $defaultWarehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

                        $supplierReturn->loadMissing('items.invItem');

                        // Reverse inventory: put stock back (receive the returned qty back)
                        foreach ($supplierReturn->items as $oldItem) {
                            $warehouseId = $oldItem->warehouse_id ?: $defaultWarehouseId;
                            $this->inventoryService->receiveStock(
                                $warehouseId,
                                $oldItem->inv_item_id,
                                (float) $oldItem->quantity_returned,
                                $oldItem->batch_number ?: 'REVERSAL-' . $supplierReturn->return_number,
                                null,
                                (float) $oldItem->unit_cost,
                                get_class($supplierReturn),
                                $supplierReturn->id,
                                "Reversal of Return {$supplierReturn->return_number} — prior to correction"
                            );
                        }

                        // Clean up all stock movements for this return so we don't leave duplicate movements
                        \App\Models\InvStockMovement::where('reference_type', get_class($supplierReturn))
                            ->where('reference_id', $supplierReturn->id)
                            ->delete();

                    } elseif ($supplierReturn->return_type === 'asset' && $supplierReturn->assetReturn) {
                        $asset = $supplierReturn->assetReturn->fixedAsset;
                        if ($asset && $asset->status === 'disposed') {
                            $asset->update(['status' => 'active', 'disposal_id' => null]);
                            if ($supplierReturn->assetReturn->disposal_id) {
                                \App\Models\FixedAssetDisposal::where('id', $supplierReturn->assetReturn->disposal_id)->delete();
                            }
                        }
                    }

                    // Reverse journal entry (delete the old GL lines and entry)
                    if ($supplierReturn->journal_entry_id) {
                        $oldEntry = \App\Models\ErpJournalEntry::find($supplierReturn->journal_entry_id);
                        if ($oldEntry) {
                            $oldEntry->lines()->delete();
                            $oldEntry->delete();
                        }
                        $supplierReturn->journal_entry_id = null;
                    }
                    \App\Models\ErpJournalEntry::where('source_module', 'procurement')
                        ->where('source_id', $supplierReturn->id)
                        ->each(function ($je) {
                            $je->lines()->delete();
                            $je->delete();
                        });

                    // Temporarily mark as draft so processComplete can re-run
                    $supplierReturn->status = 'draft';
                    $supplierReturn->save();
                }

                // ─── STEP 2: Rebuild line items ──────────────────────────────────────
                $totalValue = 0;

                if ($supplierReturn->return_type === 'medicine') {
                    $supplierReturn->items()->delete();
                    foreach ($request->items as $item) {
                        $invItem = InvItem::find($item['inv_item_id']);
                        $qty     = (float) $item['quantity_returned'];
                        $cost    = (float) $item['unit_cost'];
                        $val     = $qty * $cost;
                        $totalValue += $val;

                        $medicineId = ($invItem && $invItem->medicine_id && Medicine::where('id', $invItem->medicine_id)->exists())
                            ? $invItem->medicine_id
                            : null;

                        SupplierReturnItem::create([
                            'supplier_return_id'  => $supplierReturn->id,
                            'inv_item_id'         => $item['inv_item_id'],
                            'medicine_id'         => $medicineId,
                            'warehouse_id'        => $item['warehouse_id'] ?? null,
                            'batch_number'        => $item['batch_number'] ?? null,
                            'quantity_returned'   => $qty,
                            'unit_cost'           => $cost,
                            'total_value'         => $val,
                            'purchase_invoice_id' => $supplierReturn->purchase_invoice_id,
                            'grn_id'              => $supplierReturn->grn_id,
                        ]);
                    }
                } else {
                    $asset = FixedAsset::findOrFail($request->fixed_asset_id);
                    $totalValue = (float) $asset->book_value;

                    SupplierReturnAsset::updateOrCreate(
                        ['supplier_return_id' => $supplierReturn->id],
                        [
                            'fixed_asset_id'           => $asset->id,
                            'purchase_cost'            => $asset->purchase_cost,
                            'accumulated_depreciation' => $asset->accumulated_depreciation,
                            'net_book_value'           => $asset->book_value,
                            'return_value'             => $asset->book_value,
                        ]
                    );
                }

                // ─── STEP 3: Update header ───────────────────────────────────────────
                $supplierReturn->update([
                    'return_date'   => $request->return_date,
                    'return_reason' => $request->return_reason,
                    'notes'         => $request->notes,
                    'total_value'   => $totalValue,
                ]);

                // ─── STEP 4: Re-complete if it was previously completed ──────────────
                if ($wasCompleted || $request->get('action') === 'complete') {
                    $supplierReturn->refresh();
                    $this->processComplete($supplierReturn);
                    return redirect()->route('supplier-returns.show', $supplierReturn)
                        ->with('success', "Supplier return {$supplierReturn->return_number} corrected, re-posted to General Ledger, and vendor balance updated.");
                }

                return redirect()->route('supplier-returns.show', $supplierReturn)
                    ->with('success', 'Supplier return updated.');
            });

            return $result;
        } catch (Exception $e) {
            return back()->with('error', 'Failed to update return: ' . $e->getMessage())->withInput();
        }
    }

    public function complete(SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') && !auth()->user()->hasPermission('procurement.manage')) {
            abort(403, 'Unauthorized action.');
        }

        if ($supplierReturn->status !== 'draft') {
            return back()->with('error', 'Only draft returns can be completed.');
        }

        try {
            DB::transaction(function () use ($supplierReturn) {
                $this->processComplete($supplierReturn);
            });
            return redirect()->route('supplier-returns.show', $supplierReturn)
                ->with('success', "Supplier return {$supplierReturn->return_number} completed successfully and posted to General Ledger.");
        } catch (Exception $e) {
            return back()->with('error', 'Failed to complete return: ' . $e->getMessage());
        }
    }

    /**
     * Core processing logic for completing a return.
     * Enforces returnable limits, executes inventory movements, and posts balanced journals.
     */
    protected function processComplete(SupplierReturn $supplierReturn): void
    {
        $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
        $mainWare  = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
        $defaultWarehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

        if ($supplierReturn->return_type === 'medicine') {
            $supplierReturn->load('items.invItem');

            // 1. VALIDATION STEP: Check returnable quantity limits & stock availability
            foreach ($supplierReturn->items as $item) {
                $warehouseId = $item->warehouse_id ?: $defaultWarehouseId;
                $invItemId   = $item->inv_item_id;
                $batchNumber = $item->batch_number;
                $qty         = (float) $item->quantity_returned;

                if ($qty <= 0) {
                    throw new Exception("Returned quantity for {$item->invItem->name} must be greater than zero.");
                }

                // Check physical stock in warehouse
                $stockQuery = InvWarehouseStock::where('warehouse_id', $warehouseId)
                    ->where('item_id', $invItemId);
                if ($batchNumber) {
                    $stockQuery->where('batch_number', $batchNumber);
                }
                $currentStock = (float) $stockQuery->sum('quantity');

                if ($currentStock < $qty) {
                    $batchStr = $batchNumber ? " (Batch: {$batchNumber})" : '';
                    throw new Exception("Insufficient warehouse stock for {$item->invItem->name}{$batchStr}. Requested return: {$qty}, Available: {$currentStock}.");
                }

                // Check against original invoice if linked
                if ($supplierReturn->purchase_invoice_id) {
                    $invoice = PurchaseInvoice::with('items')->find($supplierReturn->purchase_invoice_id);
                    if ($invoice) {
                        // Original purchased qty for this item
                        $purchasedQty = (float) $invoice->items()
                            ->where(function ($q) use ($item) {
                                $q->where('item_name', $item->invItem->name);
                                if ($item->medicine_id) {
                                    $q->orWhere('medicine_id', $item->medicine_id);
                                }
                            })
                            ->sum('quantity');

                        // Already returned qty from other COMPLETED returns for this invoice
                        $alreadyReturnedQty = (float) SupplierReturnItem::where('inv_item_id', $invItemId)
                            ->where('purchase_invoice_id', $invoice->id)
                            ->whereHas('supplierReturn', function ($q) use ($supplierReturn) {
                                $q->where('status', 'completed')
                                  ->where('id', '!=', $supplierReturn->id);
                            })
                            ->sum('quantity_returned');

                        $maxReturnable = max(0, $purchasedQty - $alreadyReturnedQty);

                        if ($purchasedQty > 0 && $qty > $maxReturnable) {
                            throw new Exception("Cannot return {$qty} units of {$item->invItem->name}. Original purchased: {$purchasedQty}, already returned: {$alreadyReturnedQty}. Maximum returnable remaining: {$maxReturnable}.");
                        }
                    }
                }
            }

            // 2. INVENTORY MOVEMENT STEP: Consume stock via InventoryService
            foreach ($supplierReturn->items as $item) {
                $warehouseId = $item->warehouse_id ?: $defaultWarehouseId;
                $this->inventoryService->consumeStock(
                    $warehouseId,
                    $item->inv_item_id,
                    (float) $item->quantity_returned,
                    $item->batch_number ?: null,
                    get_class($supplierReturn),
                    $supplierReturn->id,
                    "Return to Vendor {$supplierReturn->vendor->name} - Ref: {$supplierReturn->return_number} (Reason: {$supplierReturn->return_reason})",
                    'return_out'
                );
            }

            // 3. ACCOUNTING POSTING STEP:
            // Debit Accounts Payable (201000) / Credit Inventory Asset (104000)
            $apAccount = Account::withoutGlobalScopes()->where('code', '201000')->first();
            $invAssetAccount = Account::withoutGlobalScopes()->where('code', '104000')->first()
                            ?? Account::withoutGlobalScopes()->where('code', '104100')->first();

            if ($apAccount && $invAssetAccount && $supplierReturn->total_value > 0) {
                $journalEntry = $this->postingEngine->post(
                    $supplierReturn->return_date->format('Y-m-d'),
                    "Supplier Return {$supplierReturn->return_number} – Vendor: {$supplierReturn->vendor->name}",
                    'procurement',
                    $supplierReturn->id,
                    $supplierReturn->return_number,
                    [
                        [
                            'account_id'  => $apAccount->id,
                            'debit'       => (float) $supplierReturn->total_value,
                            'credit'      => 0.00,
                            'description' => "Debit AP (Reduce liability) - Return {$supplierReturn->return_number}",
                        ],
                        [
                            'account_id'  => $invAssetAccount->id,
                            'debit'       => 0.00,
                            'credit'      => (float) $supplierReturn->total_value,
                            'description' => "Credit Inventory Asset - Return {$supplierReturn->return_number}",
                        ],
                    ],
                    auth()->id()
                );

                $supplierReturn->journal_entry_id = $journalEntry->id;
            }

        } else {
            // FIXED ASSET RETURN
            $supplierReturn->load('assetReturn.fixedAsset');
            $assetReturn = $supplierReturn->assetReturn;
            if (!$assetReturn || !$assetReturn->fixedAsset) {
                throw new Exception("Fixed asset record not found for this return.");
            }

            $asset = $assetReturn->fixedAsset;
            if ($asset->status === 'disposed') {
                throw new Exception("Asset [{$asset->asset_number}] is already disposed.");
            }

            // Use existing AssetService disposal mechanism (preserves depreciation history)
            $disposal = $this->assetService->disposeAsset($asset, [
                'disposal_method'    => 'returned_to_supplier',
                'disposal_date'      => $supplierReturn->return_date->format('Y-m-d'),
                'proceeds'           => 0.00,
                'payment_account_id' => null,
                'notes'              => "Returned to Supplier {$supplierReturn->vendor->name} – Reason: {$supplierReturn->return_reason} (Ref: {$supplierReturn->return_number})",
            ]);

            $assetReturn->update([
                'disposal_id'   => $disposal->id,
                'return_value'  => $disposal->net_book_value,
            ]);

            $supplierReturn->journal_entry_id = $disposal->journal_entry_id;
            $supplierReturn->total_value      = $disposal->net_book_value;
        }

        // Finalize return record
        $supplierReturn->update([
            'status'           => 'completed',
            'completed_by'     => auth()->id(),
            'completed_at'     => now(),
            'journal_entry_id' => $supplierReturn->journal_entry_id,
            'total_value'      => $supplierReturn->total_value,
        ]);

        // Sync vendor balance_due column so ledger views stay consistent.
        // outstanding_balance already subtracts completed returns, so this is
        // the single authoritative update needed.
        $vendor = Vendor::find($supplierReturn->vendor_id);
        if ($vendor) {
            \Illuminate\Support\Facades\DB::table('vendors')
                ->where('id', $vendor->id)
                ->update(['balance_due' => $vendor->outstanding_balance]);
        }
    }

    public function destroy(SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.manage') 
            && !auth()->user()->hasPermission('supplier_returns.delete')
            && !auth()->user()->hasPermission('procurement.manage')
            && !auth()->user()->hasPermission('procurement.delete')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            DB::transaction(function () use ($supplierReturn) {
                $vendorId = $supplierReturn->vendor_id;

                // If completed, safely reverse all effects
                if ($supplierReturn->status === 'completed') {
                    if ($supplierReturn->return_type === 'medicine') {
                        $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
                        $mainWare  = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
                        $defaultWarehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

                        $supplierReturn->loadMissing('items.invItem');

                        // 1. Restore Inventory Stock (put returned quantity back into warehouse)
                        foreach ($supplierReturn->items as $item) {
                            $warehouseId = $item->warehouse_id ?: $defaultWarehouseId;
                            $this->inventoryService->receiveStock(
                                $warehouseId,
                                $item->inv_item_id,
                                (float) $item->quantity_returned,
                                $item->batch_number ?: 'REVERSAL-' . $supplierReturn->return_number,
                                null,
                                (float) $item->unit_cost,
                                get_class($supplierReturn),
                                $supplierReturn->id,
                                "Reversal of Return {$supplierReturn->return_number} upon deletion"
                            );
                        }

                        // 2. Remove all stock movement records linked to this return
                        \App\Models\InvStockMovement::where('reference_type', get_class($supplierReturn))
                            ->where('reference_id', $supplierReturn->id)
                            ->delete();

                    } elseif ($supplierReturn->return_type === 'asset' && $supplierReturn->assetReturn) {
                        // Restore disposed fixed asset
                        $asset = $supplierReturn->assetReturn->fixedAsset;
                        if ($asset && $asset->status === 'disposed') {
                            $asset->update(['status' => 'active', 'disposal_id' => null]);
                            if ($supplierReturn->assetReturn->disposal_id) {
                                \App\Models\FixedAssetDisposal::where('id', $supplierReturn->assetReturn->disposal_id)->delete();
                            }
                        }
                    }

                    // 3. Reverse Accounting Journal Entry
                    if ($supplierReturn->journal_entry_id) {
                        $oldEntry = \App\Models\ErpJournalEntry::find($supplierReturn->journal_entry_id);
                        if ($oldEntry) {
                            $oldEntry->lines()->delete();
                            $oldEntry->delete();
                        }
                    }
                    \App\Models\ErpJournalEntry::where('source_module', 'procurement')
                        ->where('source_id', $supplierReturn->id)
                        ->each(function ($je) {
                            $je->lines()->delete();
                            $je->delete();
                        });
                }

                // 4. Delete line items and return record
                $supplierReturn->items()->delete();
                if ($supplierReturn->assetReturn) {
                    $supplierReturn->assetReturn()->delete();
                }
                $returnNumber = $supplierReturn->return_number;
                $isCompleted = ($supplierReturn->status === 'completed');
                $supplierReturn->delete();

                // 5. Synchronize Vendor Balance
                if ($isCompleted && $vendorId) {
                    $vendor = Vendor::find($vendorId);
                    if ($vendor) {
                        \Illuminate\Support\Facades\DB::table('vendors')
                            ->where('id', $vendor->id)
                            ->update(['balance_due' => $vendor->outstanding_balance]);
                    }
                }
            });

            return redirect()->route('supplier-returns.index')
                ->with('success', "Supplier return {$supplierReturn->return_number} deleted successfully and all effects reversed.");
        } catch (Exception $e) {
            return back()->with('error', 'Failed to delete supplier return: ' . $e->getMessage());
        }
    }

    public function print(SupplierReturn $supplierReturn)
    {
        if (!auth()->user()->hasPermission('supplier_returns.view') && !auth()->user()->hasPermission('procurement.view')) {
            abort(403, 'Unauthorized action.');
        }

        $supplierReturn->load([
            'vendor',
            'purchaseInvoice',
            'grn',
            'items.invItem',
            'items.warehouse',
            'assetReturn.fixedAsset.category',
            'creator',
            'completer',
        ]);

        return view('supplier_returns.print', compact('supplierReturn'));
    }

    /**
     * AJAX endpoint: Fetch items and available returnable quantities for an invoice.
     */
    public function getItemsForInvoice(Request $request)
    {
        $invoiceId = $request->get('purchase_invoice_id');
        if (!$invoiceId) {
            return response()->json(['items' => []]);
        }

        $invoice = PurchaseInvoice::with('items')->find($invoiceId);
        if (!$invoice) {
            return response()->json(['items' => []]);
        }

        $items = [];
        foreach ($invoice->items as $invLine) {
            $invItem = null;
            if ($invLine->medicine_id) {
                $invItem = InvItem::where('medicine_id', $invLine->medicine_id)->first();
            }
            if (!$invItem) {
                $invItem = InvItem::where('name', $invLine->item_name)->first();
            }

            if (!$invItem) continue;

            // Compute already returned quantity for this line
            $alreadyReturned = (float) SupplierReturnItem::where('inv_item_id', $invItem->id)
                ->where('purchase_invoice_id', $invoice->id)
                ->whereHas('supplierReturn', function ($q) {
                    $q->where('status', 'completed');
                })
                ->sum('quantity_returned');

            $purchasedQty = (float) $invLine->quantity;
            $returnableQty = max(0, $purchasedQty - $alreadyReturned);

            // Fetch available batches in warehouse stock
            $stocks = InvWarehouseStock::where('item_id', $invItem->id)
                ->where('quantity', '>', 0)
                ->get(['warehouse_id', 'batch_number', 'quantity', 'unit_cost']);

            // Determine the best default batch and warehouse for auto-selection:
            // Prefer a batch whose batch_number matches the invoice number (set during GRN/invoice approval),
            // then fall back to the batch with the most stock.
            $defaultBatchNumber  = null;
            $defaultWarehouseId  = null;
            $invoiceNumber       = $invoice->invoice_number;

            $invoiceBatch = $stocks->firstWhere('batch_number', $invoiceNumber);
            if ($invoiceBatch) {
                $defaultBatchNumber = $invoiceBatch->batch_number;
                $defaultWarehouseId = $invoiceBatch->warehouse_id;
            } else {
                $largest = $stocks->sortByDesc('quantity')->first();
                if ($largest) {
                    $defaultBatchNumber = $largest->batch_number;
                    $defaultWarehouseId = $largest->warehouse_id;
                }
            }
            $defaultWarehouseId = $defaultWarehouseId ?: $invItem->original_warehouse_id;

            $items[] = [
                'inv_item_id'          => $invItem->id,
                'item_name'            => $invItem->name,
                'medicine_id'          => $invItem->medicine_id,
                'purchased_qty'        => $purchasedQty,
                'already_returned'     => $alreadyReturned,
                'returnable_qty'       => $returnableQty,
                'unit_price'           => (float) $invLine->unit_price,
                'batches'              => $stocks,
                'default_batch_number' => $defaultBatchNumber,
                'default_warehouse_id' => $defaultWarehouseId,
            ];
        }

        return response()->json(['items' => $items]);
    }
}
