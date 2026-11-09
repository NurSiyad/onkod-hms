<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PharmacyReturn;
use App\Models\PharmacyReturnItem;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\Medicine;
use App\Models\InvItem;
use App\Models\InvWarehouseStock;
use App\Models\InvStockMovement;
use App\Models\Warehouse;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Services\InventoryService;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Exception;

class PharmacyReturnController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected FinancialPostingEngine $postingEngine
    ) {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = PharmacyReturn::with(['sale', 'patient', 'creator', 'refundAccount'])
            ->orderBy('id', 'desc');

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('return_number', 'like', "%{$s}%")
                  ->orWhere('return_reason', 'like', "%{$s}%")
                  ->orWhereHas('sale', function ($sq) use ($s) {
                      $sq->where('invoice_number', 'like', "%{$s}%");
                  })
                  ->orWhereHas('patient', function ($pq) use ($s) {
                      $pq->where('first_name', 'like', "%{$s}%")
                         ->orWhere('last_name', 'like', "%{$s}%");
                  });
            });
        }

        $returns = $query->paginate(20)->withQueryString();

        $stats = [
            'total_returns'     => PharmacyReturn::count(),
            'completed_returns' => PharmacyReturn::where('status', 'completed')->count(),
            'total_value'       => (float) PharmacyReturn::where('status', 'completed')->sum('total_amount'),
            'total_refunded'    => (float) PharmacyReturn::where('status', 'completed')->sum('refund_amount'),
        ];

        return view('pharmacy_returns.index', compact('returns', 'stats'));
    }

    public function create(Request $request)
    {
        $selectedSale = null;
        if ($request->filled('sale_id')) {
            $selectedSale = PharmacySale::with(['patient', 'items.medicine', 'account', 'discountAccount', 'returns.items'])
                ->find($request->sale_id);
        }

        // Recent eligible sales (not cancelled)
        $recentSales = PharmacySale::with(['patient'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'cancelled');
            })
            ->orderBy('id', 'desc')
            ->limit(100)
            ->get();

        // Payment accounts eligible for cash/bank refund
        $accounts = Account::orderBy('name')->get();

        $nextSerial = PharmacyReturn::nextSerialNumber();

        return view('pharmacy_returns.create', compact('selectedSale', 'recentSales', 'accounts', 'nextSerial'));
    }

    public function getItemsForSale(Request $request)
    {
        $saleId = $request->input('sale_id');
        $sale = PharmacySale::with(['items.medicine.invItem', 'account'])->find($saleId);

        if (!$sale) {
            return response()->json(['error' => 'Sale not found'], 404);
        }

        $items = [];
        foreach ($sale->items as $item) {
            $alreadyReturned = (float) PharmacyReturnItem::where('pharmacy_sale_item_id', $item->id)
                ->whereHas('pharmacyReturn', function ($q) {
                    $q->where('status', 'completed');
                })
                ->sum('quantity');

            $returnableQty = max(0.00, (float) $item->quantity - $alreadyReturned);

            // Fetch available batches in warehouse for this medicine
            $invItem = InvItem::where('medicine_id', $item->medicine_id)->first();
            $batches = [];
            if ($invItem) {
                $stocks = InvWarehouseStock::where('item_id', $invItem->id)
                    ->whereNotNull('batch_number')
                    ->where('batch_number', '!=', '')
                    ->select('batch_number', 'expiry_date')
                    ->distinct()
                    ->get();
                foreach ($stocks as $st) {
                    $batches[] = [
                        'batch_number' => $st->batch_number,
                        'expiry_date'  => $st->expiry_date ? $st->expiry_date->format('Y-m-d') : null,
                    ];
                }
            }

            if (empty($batches) && $item->medicine && $item->medicine->batch_number) {
                $batches[] = [
                    'batch_number' => $item->medicine->batch_number,
                    'expiry_date'  => $item->medicine->expiry_date ? $item->medicine->expiry_date->format('Y-m-d') : null,
                ];
            }

            $items[] = [
                'sale_item_id'     => $item->id,
                'medicine_id'      => $item->medicine_id,
                'medicine_name'    => $item->medicine?->name ?? 'Unknown',
                'sold_quantity'    => (float) $item->quantity,
                'already_returned' => $alreadyReturned,
                'returnable_qty'   => $returnableQty,
                'unit_price'       => (float) $item->unit_price,
                'batches'          => $batches,
                'default_batch'    => $batches[0]['batch_number'] ?? ($item->medicine?->batch_number ?: 'STOCK-SYNC'),
                'default_expiry'   => $batches[0]['expiry_date'] ?? ($item->medicine?->expiry_date ? $item->medicine->expiry_date->format('Y-m-d') : null),
            ];
        }

        // Return summary metrics for financial calculation
        $prevReturnsTotal = (float) PharmacyReturn::where('pharmacy_sale_id', $sale->id)
            ->where('status', 'completed')
            ->sum('total_amount');

        $prevRefundsTotal = (float) PharmacyReturn::where('pharmacy_sale_id', $sale->id)
            ->where('status', 'completed')
            ->sum('refund_amount');

        return response()->json([
            'sale' => [
                'id'                  => $sale->id,
                'invoice_number'      => $sale->invoice_number,
                'total_amount'        => (float) $sale->total_amount,
                'paid_amount'         => (float) $sale->paid_amount,
                'discount_amount'     => (float) $sale->discount_amount,
                'tax_amount'          => (float) $sale->tax_amount,
                'tax_percent'         => (float) $sale->tax_percent,
                'prev_returns_total'  => $prevReturnsTotal,
                'prev_refunds_total'  => $prevRefundsTotal,
                'net_paid'            => max(0.00, (float) $sale->paid_amount - $prevRefundsTotal),
                'remaining_returnable_val' => max(0.00, (float) $sale->total_amount - $prevReturnsTotal),
                'account_id'          => $sale->account_id,
                'account_name'        => $sale->account?->name ?? null,
            ],
            'items' => $items,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'pharmacy_sale_id'     => 'required|exists:pharmacy_sales,id',
            'return_date'          => 'required|date',
            'return_reason'        => 'nullable|string|max:1000',
            'notes'                => 'nullable|string|max:1000',
            'refund_type'          => 'required|in:none,cash,bank',
            'refund_amount'        => 'nullable|numeric|min:0',
            'refund_account_id'    => 'required_if:refund_type,cash,bank|nullable|exists:accounts,id',
            'items'                => 'required|array|min:1',
            'items.*.sale_item_id' => 'required|exists:pharmacy_sale_items,id',
            'items.*.quantity'     => 'required|numeric|min:0',
            'items.*.condition'    => 'required|in:sellable,damaged,expired',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.expiry_date'  => 'nullable|date',
            'items.*.reason'       => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($request) {
            // Lock sale record to prevent concurrent modifications
            $sale = PharmacySale::where('id', $request->pharmacy_sale_id)->lockForUpdate()->firstOrFail();

            if ($sale->status === 'cancelled') {
                throw new Exception("Cannot process returns on a cancelled pharmacy sale.");
            }

            // 1. Validate Item Returnable Quantities & Calculate Subtotal
            $totalReturnSubtotal = 0.00;
            $validatedItems = [];

            foreach ($request->items as $itemInput) {
                $qtyReturning = (float) ($itemInput['quantity'] ?? 0);
                if ($qtyReturning <= 0) continue;

                $saleItem = PharmacySaleItem::where('id', $itemInput['sale_item_id'])
                    ->where('pharmacy_sale_id', $sale->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $alreadyReturned = (float) PharmacyReturnItem::where('pharmacy_sale_item_id', $saleItem->id)
                    ->whereHas('pharmacyReturn', function ($q) {
                        $q->where('status', 'completed');
                    })
                    ->lockForUpdate()
                    ->sum('quantity');

                $maxReturnable = max(0.00, (float) $saleItem->quantity - $alreadyReturned);

                if ($qtyReturning > $maxReturnable) {
                    $medName = $saleItem->medicine?->name ?? "Item #{$saleItem->id}";
                    throw new Exception("Cannot return {$qtyReturning} of {$medName}. Sold: {$saleItem->quantity}, already returned: {$alreadyReturned}. Maximum returnable remaining: {$maxReturnable}.");
                }

                $itemSubtotal = round($qtyReturning * (float) $saleItem->unit_price, 2);
                $totalReturnSubtotal += $itemSubtotal;

                $validatedItems[] = [
                    'sale_item'    => $saleItem,
                    'quantity'     => $qtyReturning,
                    'unit_price'   => (float) $saleItem->unit_price,
                    'subtotal'     => $itemSubtotal,
                    'condition'    => $itemInput['condition'] ?? 'sellable',
                    'batch_number' => $itemInput['batch_number'] ?? null,
                    'expiry_date'  => $itemInput['expiry_date'] ?? null,
                    'reason'       => $itemInput['reason'] ?? null,
                ];
            }

            if (empty($validatedItems) || $totalReturnSubtotal <= 0) {
                throw new Exception("At least one item must have a returned quantity greater than zero.");
            }

            // 2. Proportional Discount & Tax Calculations
            $saleSubtotal = (float) $sale->items()->sum('subtotal');
            $discountRatio = $saleSubtotal > 0 ? ((float) $sale->discount_amount / $saleSubtotal) : 0;
            $returnDiscount = round($totalReturnSubtotal * $discountRatio, 2);
            $returnNet = max(0.00, $totalReturnSubtotal - $returnDiscount);
            $returnTax = round($returnNet * ((float) $sale->tax_percent / 100), 2);
            $returnTotal = $returnNet + $returnTax;

            // 3. Refund Amount Validation & Capping
            $prevReturnsTotal = (float) PharmacyReturn::where('pharmacy_sale_id', $sale->id)
                ->where('status', 'completed')
                ->sum('total_amount');

            $prevRefundsTotal = (float) PharmacyReturn::where('pharmacy_sale_id', $sale->id)
                ->where('status', 'completed')
                ->sum('refund_amount');

            $netPaid = max(0.00, (float) $sale->paid_amount - $prevRefundsTotal);
            $newReducedSaleTotal = max(0.00, (float) $sale->total_amount - ($prevReturnsTotal + $returnTotal));
            $excessCashPaid = max(0.00, $netPaid - $newReducedSaleTotal);
            $maxRefundable = min($returnTotal, $excessCashPaid);

            $refundAmount = 0.00;
            $refundAccount = null;

            if ($request->refund_type !== 'none') {
                $requestedRefund = (float) ($request->refund_amount ?? 0);
                if ($requestedRefund > $maxRefundable) {
                    throw new Exception("Requested refund of \${$requestedRefund} exceeds maximum refundable amount of \${$maxRefundable} for this sale.");
                }

                $refundAmount = $requestedRefund;

                if ($refundAmount > 0) {
                    if (!$request->refund_account_id) {
                        throw new Exception("A payment destination account is required when disbursing a refund.");
                    }

                    $refundAccount = Account::where('id', $request->refund_account_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ((float) $refundAccount->balance < $refundAmount) {
                        throw new Exception("Insufficient balance in account {$refundAccount->name}. Available: \${$refundAccount->balance}, required refund: \${$refundAmount}.");
                    }
                }
            }

            // 4. Create Pharmacy Return Record
            $pharmacyReturn = PharmacyReturn::create([
                'serial_number'     => PharmacyReturn::nextSerialNumber(),
                'return_number'     => PharmacyReturn::generateReturnNumber(),
                'pharmacy_sale_id'  => $sale->id,
                'patient_id'        => $sale->patient_id,
                'return_date'       => $request->return_date,
                'return_reason'     => $request->return_reason,
                'notes'             => $request->notes,
                'status'            => 'completed',
                'subtotal'          => $totalReturnSubtotal,
                'discount_amount'   => $returnDiscount,
                'tax_amount'        => $returnTax,
                'total_amount'      => $returnTotal,
                'refund_amount'     => $refundAmount,
                'refund_account_id' => $refundAmount > 0 ? $refundAccount->id : null,
                'refund_type'       => $refundAmount > 0 ? $request->refund_type : 'none',
                'created_by'        => auth()->id(),
            ]);

            // 5. Process Return Items & Inventory
            $pharmWare = Warehouse::where('warehouse_code', 'WH-PHRM')->first();
            $mainWare  = Warehouse::where('warehouse_code', 'WH-MAIN')->first();
            $warehouseId = $pharmWare ? $pharmWare->id : ($mainWare ? $mainWare->id : 1);

            $totalSellableCogs = 0.00;
            $totalDamagedCost  = 0.00;

            foreach ($validatedItems as $vItem) {
                $saleItem = $vItem['sale_item'];
                $med      = $saleItem->medicine;
                $invItem  = InvItem::where('medicine_id', $med->id)->first();
                $invItemId = $invItem ? $invItem->id : null;

                $unitCost = (float) ($invItem?->average_cost ?? $med?->average_cost ?? $med?->cost ?? 0);
                $batchNum = !empty($vItem['batch_number']) ? $vItem['batch_number'] : ($med->batch_number ?: 'STOCK-SYNC');
                $expiry   = !empty($vItem['expiry_date']) ? $vItem['expiry_date'] : ($med->expiry_date ? $med->expiry_date->format('Y-m-d') : null);

                PharmacyReturnItem::create([
                    'pharmacy_return_id'    => $pharmacyReturn->id,
                    'pharmacy_sale_item_id' => $saleItem->id,
                    'medicine_id'           => $med->id,
                    'inv_item_id'           => $invItemId,
                    'quantity'              => $vItem['quantity'],
                    'unit_price'            => $vItem['unit_price'],
                    'subtotal'              => $vItem['subtotal'],
                    'unit_cost'             => $unitCost,
                    'condition'             => $vItem['condition'],
                    'batch_number'          => $batchNum,
                    'expiry_date'           => $expiry,
                    'reason'                => $vItem['reason'],
                ]);

                if ($vItem['condition'] === 'sellable') {
                    $totalSellableCogs += ($unitCost * $vItem['quantity']);

                    if ($invItemId) {
                        $this->inventoryService->receiveStock(
                            $warehouseId,
                            $invItemId,
                            $vItem['quantity'],
                            $batchNum,
                            $expiry,
                            $unitCost,
                            PharmacyReturn::class,
                            $pharmacyReturn->id,
                            "Pharmacy Return {$pharmacyReturn->return_number} (Sale: {$sale->invoice_number})",
                            'return_in'
                        );
                    } else {
                        $med->increment('stock', (int) $vItem['quantity']);
                    }
                } else {
                    // Accumulate damaged / expired return cost for loss reclassification
                    $totalDamagedCost += ($unitCost * $vItem['quantity']);

                    // Damaged / Expired stock: Record movement, DO NOT increment sellable warehouse stock!
                    if ($invItemId) {
                        $currentStock = (float) InvWarehouseStock::where('warehouse_id', $warehouseId)
                            ->where('item_id', $invItemId)
                            ->sum('quantity');

                        InvStockMovement::create([
                            'movement_number' => InvStockMovement::generateMovementNumber(),
                            'warehouse_id'    => $warehouseId,
                            'item_id'         => $invItemId,
                            'batch_number'    => $batchNum,
                            'movement_type'   => $vItem['condition'] === 'expired' ? 'expired' : 'damaged',
                            'quantity'        => 0, // Does not add to sellable inventory
                            'before_quantity' => $currentStock,
                            'after_quantity'  => $currentStock,
                            'unit_cost'       => $unitCost,
                            'total_value'     => $vItem['quantity'] * $unitCost,
                            'reference_type'  => PharmacyReturn::class,
                            'reference_id'    => $pharmacyReturn->id,
                            'notes'           => "Pharmacy Return {$pharmacyReturn->return_number} - Condition: {$vItem['condition']} ({$vItem['quantity']} units quarantined)",
                            'created_by'      => auth()->id(),
                            'created_at'      => now(),
                        ]);
                    }
                }
            }

            // 6. Record Outgoing Refund Transaction in Account Ledger
            if ($refundAmount > 0 && $refundAccount) {
                $refundAccount->decrement('balance', $refundAmount);

                $paymentTx = AccountTransaction::create([
                    'account_id'     => $refundAccount->id,
                    'type'           => 'expense',
                    'category'       => 'pharmacy_refund',
                    'amount'         => $refundAmount,
                    'reference_type' => PharmacyReturn::class,
                    'reference_id'   => $pharmacyReturn->id,
                    'description'    => "Refund for Pharmacy Return {$pharmacyReturn->return_number} (Sale: {$sale->invoice_number})",
                    'created_by'     => auth()->id(),
                ]);

                $pharmacyReturn->update(['payment_transaction_id' => $paymentTx->id]);
            }

            // 7. Post Balanced General Ledger Journal Entries
            $this->postReturnJournalEntries($pharmacyReturn, $sale, $totalSellableCogs, $totalDamagedCost, $refundAccount);

            return redirect()->route('pharmacy_returns.show', $pharmacyReturn)
                ->with('success', "Pharmacy return {$pharmacyReturn->return_number} processed successfully.");
        });
    }

    public function show(PharmacyReturn $pharmacyReturn)
    {
        $pharmacyReturn->load([
            'sale.items.medicine',
            'patient',
            'items.medicine',
            'refundAccount',
            'journalEntry.lines.account',
            'paymentTransaction.account',
            'creator'
        ]);

        return view('pharmacy_returns.show', compact('pharmacyReturn'));
    }

    public function print(PharmacyReturn $pharmacyReturn)
    {
        $pharmacyReturn->load([
            'sale',
            'patient',
            'items.medicine',
            'refundAccount',
            'creator'
        ]);

        return view('pharmacy_returns.print', compact('pharmacyReturn'));
    }

    /**
     * Post double-entry General Ledger journals for an approved pharmacy return.
     */
    protected function postReturnJournalEntries(
        PharmacyReturn $return,
        PharmacySale $sale,
        float $totalSellableCogs,
        float $totalDamagedCost,
        ?Account $refundAccount
    ): void {
        $returnDateStr = $return->return_date->format('Y-m-d');

        $arAccount   = Account::withoutGlobalScopes()->where('code', '103000')->first(); // AR
        $revAccount  = Account::withoutGlobalScopes()->where('code', '403000')->first(); // Pharmacy Revenue
        $taxAccount  = Account::withoutGlobalScopes()->where('code', '203000')->first(); // Tax Payable
        $cogsAccount = Account::withoutGlobalScopes()->where('code', '502000')->first(); // Pharmacy COGS
        $invAccount  = Account::withoutGlobalScopes()->where('code', '104000')->first(); // Inventory - Pharmacy

        if (!$arAccount || !$revAccount) {
            throw new Exception("Chart of Accounts missing required Accounts Receivable (103000) or Pharmacy Revenue (403000) account.");
        }

        // 1. Revenue Reversal Journal Entry
        // Debit Revenue, Debit Tax, Credit Discount, Credit AR
        $revLines = [
            [
                'account_id'  => $revAccount->id,
                'debit'       => (float) $return->subtotal,
                'credit'      => 0.00,
                'description' => "Pharmacy sales return - {$return->return_number} (Sale: {$sale->invoice_number})",
            ],
        ];

        if ((float) $return->tax_amount > 0 && $taxAccount) {
            $revLines[] = [
                'account_id'  => $taxAccount->id,
                'debit'       => (float) $return->tax_amount,
                'credit'      => 0.00,
                'description' => "Sales tax reversal - {$return->return_number}",
            ];
        }

        if ((float) $return->discount_amount > 0) {
            $discountAccount = $sale->discount_account_id 
                ? Account::withoutGlobalScopes()->find($sale->discount_account_id) 
                : null;
            $creditDiscountAcc = $discountAccount ?? $revAccount;

            $revLines[] = [
                'account_id'  => $creditDiscountAcc->id,
                'debit'       => 0.00,
                'credit'      => (float) $return->discount_amount,
                'description' => "Discount allowed reversal - {$return->return_number}",
            ];
        }

        $revLines[] = [
            'account_id'  => $arAccount->id,
            'debit'       => 0.00,
            'credit'      => (float) $return->total_amount,
            'description' => "Accounts receivable credit for return - {$return->return_number}",
        ];

        $journalEntry = $this->postingEngine->post(
            $returnDateStr,
            "Pharmacy Sales Return - {$return->return_number} (Sale: {$sale->invoice_number})",
            'pharmacy_return',
            $return->id,
            $return->return_number,
            $revLines,
            auth()->id()
        );

        $return->update(['journal_entry_id' => $journalEntry->id]);

        // 2. Refund Disbursed Journal Entry (if cash/bank refunded)
        if ((float) $return->refund_amount > 0 && $refundAccount) {
            $this->postingEngine->post(
                $returnDateStr,
                "Pharmacy Cash Refund - {$return->return_number} (Sale: {$sale->invoice_number})",
                'pharmacy_return_payment',
                $return->id,
                $return->return_number,
                [
                    [
                        'account_id'  => $arAccount->id,
                        'debit'       => (float) $return->refund_amount,
                        'credit'      => 0.00,
                        'description' => "AR reduction from pharmacy refund - {$return->return_number}",
                    ],
                    [
                        'account_id'  => $refundAccount->id,
                        'debit'       => 0.00,
                        'credit'      => (float) $return->refund_amount,
                        'description' => "Refund disbursed from {$refundAccount->name} - {$return->return_number}",
                    ],
                ],
                auth()->id()
            );
        }

        // 3. COGS & Inventory Reversal (for sellable returned goods)
        if ($totalSellableCogs > 0 && $invAccount && $cogsAccount) {
            $this->postingEngine->post(
                $returnDateStr,
                "Pharmacy Return Inventory Restored - {$return->return_number}",
                'pharmacy_return_cogs',
                $return->id,
                $return->return_number,
                [
                    [
                        'account_id'  => $invAccount->id,
                        'debit'       => round($totalSellableCogs, 2),
                        'credit'      => 0.00,
                        'description' => "Inventory restoration from return - {$return->return_number}",
                    ],
                    [
                        'account_id'  => $cogsAccount->id,
                        'debit'       => 0.00,
                        'credit'      => round($totalSellableCogs, 2),
                        'description' => "COGS reversal from pharmacy return - {$return->return_number}",
                    ],
                ],
                auth()->id()
            );
        }

        // 4. Damaged / Expired Inventory Loss Reclassification (Dr 502500 / Cr 502000)
        $roundedDamagedCost = round($totalDamagedCost, 2);
        if ($roundedDamagedCost > 0) {
            $alreadyPostedDamaged = \App\Models\ErpJournalEntry::where('source_module', 'pharmacy_return_damaged_cogs')
                ->where('source_id', $return->id)
                ->exists();

            if (!$alreadyPostedDamaged) {
                $lossAccount = Account::withoutGlobalScopes()->where('code', '502500')->first();
                if (!$lossAccount) {
                    throw new Exception("Chart of Accounts missing required Damaged & Expired Medicine Loss account (502500).");
                }
                if (!$cogsAccount) {
                    throw new Exception("Chart of Accounts missing required Pharmacy COGS account (502000).");
                }

                $this->postingEngine->post(
                    $returnDateStr,
                    "Pharmacy Return Damaged Inventory Loss - {$return->return_number}",
                    'pharmacy_return_damaged_cogs',
                    $return->id,
                    $return->return_number,
                    [
                        [
                            'account_id'  => $lossAccount->id,
                            'debit'       => $roundedDamagedCost,
                            'credit'      => 0.00,
                            'description' => "Damaged/expired stock loss - {$return->return_number}",
                        ],
                        [
                            'account_id'  => $cogsAccount->id,
                            'debit'       => 0.00,
                            'credit'      => $roundedDamagedCost,
                            'description' => "COGS reclassification to loss - {$return->return_number}",
                        ],
                    ],
                    auth()->id()
                );
            }
        }
    }
}
