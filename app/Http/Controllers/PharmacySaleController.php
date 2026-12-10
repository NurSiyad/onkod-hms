<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\Medicine;
use App\Models\Patient;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Models\TransactionLog;
use App\Services\FinancialBalanceService;
use App\Services\FinancialPostingEngine;
use App\Services\DiscountControlService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PharmacySaleController extends Controller
{
    public function index()
    {
        $sales    = PharmacySale::with(['patient', 'account'])->latest()->get();
        $accounts = Account::selectableActive()->orderBy('name')->get();
        return view('pharmacy_sales.index', compact('sales', 'accounts'));
    }

    public function create()
    {
        $patients   = Patient::get();
        $medicines  = Medicine::with('invItem')->where('status', 1)->where('stock', '>', 0)->get();
        $accounts   = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();
        $nextSerial = PharmacySale::nextSerialNumber();

        // Pass user's discount limit percent for client-side interception.
        $discountService = app(\App\Services\DiscountControlService::class);
        $userLimit = $discountService->getUserLimit(auth()->user());
        $isAdmin = auth()->user()->isRootAdmin() || in_array(auth()->user()->role, ['super_admin', 'system_admin']);
        $userDiscountLimitPercent = $userLimit ? (float)$userLimit->max_discount_percent : ($isAdmin ? null : 0.0);

        return view('pharmacy_sales.create', compact('patients', 'medicines', 'accounts', 'discountAccounts', 'nextSerial', 'userDiscountLimitPercent'));
    }

    public function store(Request $request)
    {
        $discountVal = (float)($request->discount ?? 0);
        $request->validate([
            'serial_number'           => 'nullable|string|max:100|unique:pharmacy_sales,serial_number',
            'patient_id'              => 'required|exists:patients,id',
            'sale_date'               => 'required|date',
            'medicines'               => 'required|array',
            'medicines.*.id'          => 'required|exists:medicines,id',
            'medicines.*.quantity'    => 'required|integer|min:1',
            'medicines.*.price'       => 'required|numeric|min:0',
            'discount'                => 'nullable|numeric|min:0',
            'discount_account_id'     => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'apply_tax'               => 'nullable|boolean',
            'tax_percent'             => 'nullable|numeric|min:0',
            'amount_paid'             => 'required|numeric|min:0',
            'account_id'              => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot accept payments.");
                        }
                    }
                },
            ],
            'prescription_id'         => 'nullable|exists:prescriptions,id',
            'prescription_status'     => 'nullable|string|in:active,dispensed,partially_dispensed,completed,cancelled',
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        if ($request->amount_paid > 0 && !$request->account_id) {
            return back()->withInput()->withErrors(['account_id' => 'A destination account is required when payment is made.']);
        }

        $subtotal  = 0;
        $saleItems = [];

        foreach ($request->medicines as $item) {
            $medicine = Medicine::find($item['id']);
            if ($medicine->stock < $item['quantity']) {
                return back()->withInput()->with('error', "Not enough stock for {$medicine->name}. Available: {$medicine->stock}");
            }
            $cost      = $item['price'] * $item['quantity'];
            $subtotal += $cost;

            $saleItems[] = [
                'medicine_id' => $medicine->id,
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['price'],
                'subtotal'    => $cost,
            ];
        }

        $discount      = $request->discount ?? 0;
        $afterDiscount = max($subtotal - $discount, 0);
        $taxPercent    = ($request->apply_tax && $request->tax_percent) ? $request->tax_percent : 0;
        $tax           = $afterDiscount * ($taxPercent / 100);
        $total         = $afterDiscount + $tax;

        $needsDiscountApproval = false;
        // Discount authorization check (MD-03 / MD-04)
        if ($discount > 0) {
            $discountService = app(DiscountControlService::class);
            if ($discountService->requiresApproval(auth()->user(), $discount, $subtotal)) {
                $needsDiscountApproval = true;
                // Server-side confirmation guard.
                if (!request()->boolean('confirm_discount_approval')) {
                    $discountPct = $subtotal > 0 ? round(($discount / $subtotal) * 100, 2) : 0;
                    $msg = 'The entered discount exceeds your authorization limit and requires manager approval. Please confirm you wish to submit for approval.';

                    if ($request->expectsJson() || $request->ajax()) {
                        return response()->json([
                            'requires_approval_confirmation' => true,
                            'discount_amount'  => $discount,
                            'discount_percent' => $discountPct,
                            'message'          => $msg,
                        ], 422);
                    }

                    return back()->withInput()->with('requires_approval_confirmation', [
                        'discount_amount'  => $discount,
                        'discount_percent' => $discountPct,
                        'message'          => $msg,
                    ]);
                }
            }
        }

        $paidAmount = $needsDiscountApproval ? 0.00 : min($request->amount_paid, $total);
        $status     = $needsDiscountApproval ? 'pending_approval' : ($paidAmount >= $total ? 'completed' : ($paidAmount > 0 ? 'partial' : 'pending'));

        try {
            $sale = DB::transaction(function () use ($request, $total, $tax, $discount, $taxPercent, $paidAmount, $status, $saleItems, $needsDiscountApproval, $subtotal) {
                $sale = PharmacySale::create([
                    'serial_number'   => $request->serial_number ?: null,
                    'patient_id'      => $request->patient_id,
                    'invoice_number'  => PharmacySale::generateInvoiceNumber(),
                    'sale_date'       => $request->sale_date ?? date('Y-m-d'),
                    'total_amount'    => $total,
                    'tax_amount'      => $tax,
                    'discount_amount' => $discount,
                    'paid_amount'     => $paidAmount,
                    'tax_percent'     => $taxPercent,
                    'account_id'      => $paidAmount > 0 ? $request->account_id : null,
                    'discount_account_id' => $discount > 0 ? (int)$request->discount_account_id : null,
                    'sold_by'         => auth()->id(),
                    'status'          => $status,
                ]);

                if ($needsDiscountApproval) {
                    // Save items without deducting stock or posting GL
                    foreach ($saleItems as $saleItem) {
                        $saleItem['pharmacy_sale_id'] = $sale->id;
                        PharmacySaleItem::create($saleItem);
                    }

                    // Submit discount request
                    $discountPercent = ($subtotal > 0) ? round(($discount / $subtotal) * 100, 2) : 0;
                    $discAccId = (int)($request->discount_account_id ?: (\App\Models\Account::where('account_code', '508000')->value('id') ?? \App\Models\Account::where('account_type', 'expense')->value('id') ?? 1));
                    $discountService = app(DiscountControlService::class);
                    $discountService->submitDiscountRequest(
                        auth()->user(),
                        null,
                        $sale,
                        $discount,
                        $discountPercent,
                        $discAccId,
                        $request->notes ?: ('Discount authorization requested during pharmacy sale #' . $sale->invoice_number)
                    );
                } else {
                    $inventoryService = app(\App\Services\InventoryService::class);
                    $pharmWare = \App\Models\Warehouse::where('warehouse_code', 'WH-PHRM')->first();
                    $warehouseId = $pharmWare ? $pharmWare->id : 1;

                    foreach ($saleItems as $saleItem) {
                        $saleItem['pharmacy_sale_id'] = $sale->id;
                        PharmacySaleItem::create($saleItem);

                        $invItem = \App\Models\InvItem::where('medicine_id', $saleItem['medicine_id'])->first();
                        if ($invItem) {
                            // Check if warehouse stock is in sync with medicine master stock
                            $currStock = \App\Models\InvWarehouseStock::where('warehouse_id', $warehouseId)
                                ->where('item_id', $invItem->id)
                                ->sum('quantity');
                            
                            $med = Medicine::find($saleItem['medicine_id']);
                            if ($currStock < $saleItem['quantity'] && $med && $med->stock >= $saleItem['quantity']) {
                                // Sync the difference into warehouse stock
                                $diff = $med->stock - $currStock;
                                if ($diff > 0) {
                                    $inventoryService->receiveStock(
                                        $warehouseId,
                                        $invItem->id,
                                        $diff,
                                        $med->batch_number ?: 'STOCK-SYNC',
                                        $med->expiry_date ? $med->expiry_date->format('Y-m-d') : null,
                                        $med->cost ?? 0,
                                        get_class($med),
                                        $med->id,
                                        "Automatic stock sync before pharmacy sale"
                                    );
                                }
                            }

                            $inventoryService->consumeStock(
                                $warehouseId,
                                $invItem->id,
                                $saleItem['quantity'],
                                null,
                                PharmacySale::class,
                                $sale->id,
                                "Pharmacy Sale: " . $sale->invoice_number
                            );
                        } else {
                            Medicine::find($saleItem['medicine_id'])->decrement('stock', $saleItem['quantity']);
                        }
                    }

                    if ($paidAmount > 0 && $request->account_id) {
                        $account = Account::findOrFail($request->account_id);
                        $account->increment('balance', $paidAmount);

                        AccountTransaction::create([
                            'account_id'     => $request->account_id,
                            'type'           => 'income',
                            'amount'         => $paidAmount,
                            'reference_type' => PharmacySale::class,
                            'reference_id'   => $sale->id,
                            'description'    => 'Payment Received for Pharmacy Sale: ' . $sale->invoice_number,
                            'created_by'     => auth()->id(),
                        ]);
                    }

                    // Update linked prescription status if provided
                    if ($request->filled('prescription_id') && $request->filled('prescription_status')) {
                        $prescription = \App\Models\Prescription::find($request->prescription_id);
                        if ($prescription) {
                            $prescription->update(['status' => $request->prescription_status]);
                        }
                    }

                    // Post Revenue + COGS journal entries to General Ledger
                    $this->postSaleJournalEntries($sale, $saleItems);
                }

                return $sale;
            });

            if ($needsDiscountApproval) {
                return redirect()->route('pharmacy_sales.show', $sale)->with('warning', "Pharmacy Sale #{$sale->invoice_number} has been saved with status Pending Discount Approval. A discount authorization request for $" . number_format($discount, 2) . " has been submitted for manager approval. Stock will be consumed and GL entries posted upon approval.");
            }

            return redirect()->route('pharmacy_sales.index')->with('success', 'Pharmacy sale recorded successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to record pharmacy sale: ' . $e->getMessage());
        }
    }

    public function show(PharmacySale $pharmacySale)
    {
        $pharmacySale->load(['patient', 'items.medicine', 'seller', 'account']);
        $payments = AccountTransaction::where('reference_type', PharmacySale::class)
            ->where('reference_id', $pharmacySale->id)
            ->with('creator', 'account')
            ->latest()
            ->get();
        $accounts = Account::selectableActive()->orderBy('name')->get();
        return view('pharmacy_sales.show', compact('pharmacySale', 'payments', 'accounts'));
    }

    public function edit(PharmacySale $pharmacySale)
    {
        $pharmacySale->load(['items.medicine']);
        $patients  = Patient::get();
        $medicines = Medicine::with('invItem')->where('status', 1)->get();
        $accounts  = Account::selectableActive()->orderBy('name')->get();
        $discountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();
        return view('pharmacy_sales.edit', compact('pharmacySale', 'patients', 'medicines', 'accounts', 'discountAccounts'));
    }

    public function update(Request $request, PharmacySale $pharmacySale)
    {
        if (in_array($pharmacySale->status, ['pending_approval', 'cancelled'])) {
            return back()->withInput()->with('error', "This pharmacy sale is {$pharmacySale->status} and cannot be modified.");
        }

        $discountVal = (float)($request->discount ?? 0);
        $request->validate([
            'patient_id'              => 'required|exists:patients,id',
            'medicines'               => 'required|array',
            'medicines.*.id'          => 'required|exists:medicines,id',
            'medicines.*.quantity'    => 'required|integer|min:1',
            'medicines.*.price'       => 'required|numeric|min:0',
            'discount'                => 'nullable|numeric|min:0',
            'discount_account_id'     => [
                $discountVal > 0 ? 'required' : 'nullable',
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $account = Account::withoutGlobalScope('payment_methods_only')
                            ->where('id', $value)
                            ->first();
                        if (!$account) {
                            $fail('The selected discount account does not exist.');
                        } elseif (!$account->is_coa_only) {
                            $fail('The selected account cannot be a payment method account.');
                        } elseif (!in_array($account->type, ['expense', 'revenue'])) {
                            $fail('The discount account must be an expense or revenue account.');
                        } elseif (!$account->isOperationalActive()) {
                            $fail('The selected discount account is inactive or locked.');
                        }
                    }
                },
            ],
            'apply_tax'               => 'nullable|boolean',
            'tax_percent'             => 'nullable|numeric|min:0',
            'amount_paid'             => 'required|numeric|min:0',
            'account_id'              => [
                'nullable',
                'exists:accounts,id',
                function ($attribute, $value, $fail) use ($pharmacySale) {
                    if (!empty($value) && (int)$value !== (int)$pharmacySale->account_id) {
                        $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                        if ($acc && !$acc->isOperationalActive()) {
                            $fail("The selected payment account is {$acc->status} and cannot accept payments.");
                        }
                    }
                },
            ],
        ], [
            'discount_account_id.required' => 'A valid discount account is required when a discount is applied.',
        ]);

        if ($request->amount_paid > 0 && !$request->account_id) {
            return back()->withInput()->withErrors(['account_id' => 'A destination account is required when payment is made.']);
        }

        $subtotal  = 0;
        $saleItems = [];

        foreach ($request->medicines as $item) {
            $medicine  = Medicine::find($item['id']);
            $cost      = $item['price'] * $item['quantity'];
            $subtotal += $cost;

            $saleItems[] = [
                'medicine_id' => $medicine->id,
                'quantity'    => $item['quantity'],
                'unit_price'  => $item['price'],
                'subtotal'    => $cost,
            ];
        }

        $discount      = $request->discount ?? 0;
        $afterDiscount = max($subtotal - $discount, 0);
        $taxPercent    = ($request->apply_tax && $request->tax_percent) ? $request->tax_percent : 0;
        $tax           = $afterDiscount * ($taxPercent / 100);
        $total         = $afterDiscount + $tax;

        // Discount authorization check (MD-03 / MD-04)
        if ($discount > 0 && $discount != $pharmacySale->discount_amount) {
            $discountService = app(DiscountControlService::class);
            if ($discountService->requiresApproval(auth()->user(), $discount, $subtotal)) {
                return back()->withInput()->withErrors([
                    'discount' => 'This discount amount exceeds your authorized limit and requires manager approval. Please submit a discount request.',
                ]);
            }
        }

        $paidAmount = min($request->amount_paid, $total);
        $status     = $paidAmount >= $total ? 'completed' : ($paidAmount > 0 ? 'partial' : 'pending');

        try {
            DB::transaction(function () use ($request, $pharmacySale, $total, $tax, $discount, $taxPercent, $paidAmount, $status, $saleItems) {
                // Restore old stock
                $inventoryService = app(\App\Services\InventoryService::class);
                $pharmWare = \App\Models\Warehouse::where('warehouse_code', 'WH-PHRM')->first();
                $warehouseId = $pharmWare ? $pharmWare->id : 1;

                foreach ($pharmacySale->items as $oldItem) {
                    $invItem = \App\Models\InvItem::where('medicine_id', $oldItem->medicine_id)->first();
                    if ($invItem) {
                        $inventoryService->receiveStock(
                            $warehouseId,
                            $invItem->id,
                            $oldItem->quantity,
                            null,
                            null,
                            $invItem->average_cost,
                            PharmacySale::class,
                            $pharmacySale->id,
                            "Restored from updated sale: " . $pharmacySale->invoice_number,
                            'return_in'
                        );
                    } else {
                        Medicine::find($oldItem->medicine_id)?->increment('stock', $oldItem->quantity);
                    }
                }

                // Reverse old account transaction
                if ($pharmacySale->paid_amount > 0 && $pharmacySale->account_id) {
                    $oldAccount = Account::find($pharmacySale->account_id);
                    $oldAccount?->decrement('balance', $pharmacySale->paid_amount);
                    AccountTransaction::where('reference_type', PharmacySale::class)
                        ->where('reference_id', $pharmacySale->id)
                        ->delete();
                }

                // Delete old sale items
                $pharmacySale->items()->delete();

                // Update sale record
                $pharmacySale->update([
                    'patient_id'      => $request->patient_id,
                    'total_amount'    => $total,
                    'tax_amount'      => $tax,
                    'discount_amount' => $discount,
                    'paid_amount'     => $paidAmount,
                    'tax_percent'     => $taxPercent,
                    'account_id'      => $paidAmount > 0 ? $request->account_id : null,
                    'discount_account_id' => $discount > 0 ? (int)$request->discount_account_id : null,
                    'status'          => $status,
                ]);

                // Create new sale items and deduct new stock
                foreach ($saleItems as $saleItem) {
                    $medicine = Medicine::find($saleItem['medicine_id']);
                    if ($medicine->stock < $saleItem['quantity']) {
                        throw new \Exception("Not enough stock for {$medicine->name}. Available: {$medicine->stock}");
                    }
                    $saleItem['pharmacy_sale_id'] = $pharmacySale->id;
                    PharmacySaleItem::create($saleItem);

                    $invItem = \App\Models\InvItem::where('medicine_id', $saleItem['medicine_id'])->first();
                    if ($invItem) {
                        $inventoryService->consumeStock(
                            $warehouseId,
                            $invItem->id,
                            $saleItem['quantity'],
                            null,
                            PharmacySale::class,
                            $pharmacySale->id,
                            "Pharmacy Sale (Updated): " . $pharmacySale->invoice_number
                        );
                    } else {
                        $medicine->decrement('stock', $saleItem['quantity']);
                    }
                }

                // Apply new account transaction
                if ($paidAmount > 0 && $request->account_id) {
                    $account = Account::findOrFail($request->account_id);
                    $account->increment('balance', $paidAmount);

                    AccountTransaction::create([
                        'account_id'     => $request->account_id,
                        'type'           => 'income',
                        'amount'         => $paidAmount,
                        'reference_type' => PharmacySale::class,
                        'reference_id'   => $pharmacySale->id,
                        'description'    => 'Payment Updated for Pharmacy Sale: ' . $pharmacySale->invoice_number,
                        'created_by'     => auth()->id(),
                    ]);
                }

                // Reverse old Revenue + COGS journal entries, then post new ones
                $this->reverseSaleJournalEntries($pharmacySale);
                $this->postSaleJournalEntries($pharmacySale, $saleItems);
            });

            return redirect()->route('pharmacy_sales.index')->with('success', 'Pharmacy sale updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update pharmacy sale: ' . $e->getMessage());
        }
    }

    public function destroy(PharmacySale $pharmacySale)
    {
        if ($pharmacySale->returns()->exists()) {
            return redirect()->route('pharmacy_sales.index')->with('error', 'Cannot delete pharmacy sale because it has associated return records.');
        }

        // Guard: if more than one AccountTransaction exists for this sale,
        // the sale has subsequent receipts recorded in different accounts.
        // Deleting now would leave those account balances inconsistent because
        // destroy() reverses only the primary $sale->account_id.
        $paymentTransactionCount = AccountTransaction::where(function ($q) {
            $q->where('reference_type', PharmacySale::class)
              ->orWhere('reference_type', 'PharmacySale');
        })->where('reference_id', $pharmacySale->id)->count();

        if ($paymentTransactionCount > 1) {
            return redirect()->route('pharmacy_sales.index')->with(
                'error',
                'Cannot delete pharmacy sale "' . $pharmacySale->invoice_number . '" because multiple payment receipts have been recorded against it. Please void or reverse individual receipts before deleting the sale.'
            );
        }

        try {
            DB::transaction(function () use ($pharmacySale) {
                // Restore stock for all sale items
                $pharmacySale->load('items');
                $inventoryService = app(\App\Services\InventoryService::class);
                $pharmWare = \App\Models\Warehouse::where('warehouse_code', 'WH-PHRM')->first();
                $warehouseId = $pharmWare ? $pharmWare->id : 1;

                foreach ($pharmacySale->items as $item) {
                    $invItem = \App\Models\InvItem::where('medicine_id', $item->medicine_id)->first();
                    if ($invItem) {
                        $inventoryService->receiveStock(
                            $warehouseId,
                            $invItem->id,
                            $item->quantity,
                            null,
                            null,
                            $invItem->average_cost,
                            PharmacySale::class,
                            $pharmacySale->id,
                            "Stock restored - Deleted sale: " . $pharmacySale->invoice_number,
                            'return_in'
                        );
                        $inventoryService->syncMedicineStock($invItem->id);
                    } else {
                        Medicine::where('id', $item->medicine_id)->increment('stock', $item->quantity);
                    }
                    // Ensure medicine master record is active so it appears in POS sale dropdown
                    Medicine::where('id', $item->medicine_id)->update(['status' => 1]);
                }

                // Reverse account balance effects against the account(s) that actually received each receipt.
                // Inspects actual AccountTransaction records so even if $pharmacySale->account_id was altered,
                // the balance is decremented from the correct account that originally received the funds.
                $transactions = AccountTransaction::where(function ($q) {
                    $q->where('reference_type', PharmacySale::class)
                      ->orWhere('reference_type', 'PharmacySale');
                })->where('reference_id', $pharmacySale->id)->get();

                if ($transactions->isNotEmpty()) {
                    foreach ($transactions as $tx) {
                        if ($tx->account_id && (float)$tx->amount > 0) {
                            $account = Account::find($tx->account_id);
                            $account?->decrement('balance', (float)$tx->amount);
                        }
                        $tx->delete();
                    }
                } elseif ($pharmacySale->paid_amount > 0 && $pharmacySale->account_id) {
                    // Fallback for legacy sales where paid_amount exists without an AccountTransaction row
                    $account = Account::find($pharmacySale->account_id);
                    $account?->decrement('balance', (float)$pharmacySale->paid_amount);
                }

                // Reverse ERP Revenue + COGS + Payment journal entries from GL
                $this->reverseSaleJournalEntries($pharmacySale);

                // Cleanly delete sale items
                $pharmacySale->items()->delete();

                // Physically delete the sale record from database
                $pharmacySale->delete();
            });

            return redirect()->route('pharmacy_sales.index')->with('success', 'Pharmacy sale deleted successfully and stock restored.');
        } catch (\Exception $e) {
            return redirect()->route('pharmacy_sales.index')->with('error', 'Failed to delete pharmacy sale: ' . $e->getMessage());
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Collect Payment for an existing pharmacy sale with outstanding balance
    // ─────────────────────────────────────────────────────────────

    public function collectPayment(Request $request, PharmacySale $pharmacySale)
    {
        // ── 1. Authorization ─────────────────────────────────────────
        // Route is already gated by role:super_admin,admin,pharmacist middleware.
        // Additionally check the granular permission so admins can restrict it.
        if (!auth()->user()->isRootAdmin() && !auth()->user()->hasPermission('pharmacy_sales.collect_payment')) {
            abort(403, 'Unauthorized: you do not have permission to collect payments for pharmacy sales.');
        }

        if (in_array($pharmacySale->status, ['pending_approval', 'cancelled'])) {
            return back()->with('error', "This pharmacy sale is {$pharmacySale->status} and cannot receive payments.");
        }

        // ── 2. Input Validation ───────────────────────────────────────
        $liveOutstanding = max(0, (float)$pharmacySale->total_amount - (float)$pharmacySale->paid_amount);

        $request->validate([
            'rv_number'      => 'required|string|max:100|unique:account_transactions,rv_number',
            'amount'         => 'required|numeric|min:0.01|max:' . $liveOutstanding,
            'account_id'     => 'required|exists:accounts,id',
            'payment_method' => 'required|in:cash,card,insurance,bank_transfer',
            'notes'          => 'nullable|string|max:500',
        ], [
            'rv_number.required' => 'A Receipt Voucher (RV) number is required.',
            'rv_number.unique'   => 'RV Number "' . $request->rv_number . '" is already used by another transaction.',
            'amount.max'         => 'Amount cannot exceed the outstanding balance of $' . number_format($liveOutstanding, 2) . '.',
        ]);

        // ── 3. Account eligibility check ──────────────────────────────
        // Use withoutGlobalScopes so COA-only accounts are visible for the check
        // (the global scope hides them but we need to explicitly reject them).
        $account = Account::withoutGlobalScopes()->where('id', $request->account_id)->firstOrFail();
        if ($account->is_coa_only) {
            return back()->withInput()->withErrors(['account_id' => 'The selected account is a chart-of-accounts-only account and cannot receive payments.']);
        }
        if ($account->is_active !== null && !$account->is_active) {
            return back()->withInput()->withErrors(['account_id' => 'The selected account is inactive.']);
        }

        // ── 4. Validate sale can still accept payment ─────────────────
        if (in_array($pharmacySale->status, ['cancelled'])) {
            return back()->with('error', 'Cannot collect payment on a cancelled sale.');
        }

        try {
            DB::transaction(function () use ($request, $pharmacySale, $account) {
                // ── 5. Pessimistic lock & live outstanding re-check ───
                $lockedSale = PharmacySale::where('id', $pharmacySale->id)->lockForUpdate()->firstOrFail();

                if ($lockedSale->status === 'cancelled') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Cannot collect payment on a cancelled pharmacy sale.',
                    ]);
                }

                $amountPaid = (float) $request->amount;
                $currentOutstanding = max(0, (float)$lockedSale->total_amount - (float)$lockedSale->paid_amount);

                if ($amountPaid > ($currentOutstanding + 0.005)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'Payment amount ($' . number_format($amountPaid, 2) . ') exceeds the current outstanding balance ($' . number_format($currentOutstanding, 2) . '). The sale may have been updated concurrently.',
                    ]);
                }

                if ($currentOutstanding <= 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => 'This sale has no outstanding balance. No payment is required.',
                    ]);
                }

                // ── 6. Compute new paid_amount and status ─────────────
                $newPaidAmount = round((float)$lockedSale->paid_amount + $amountPaid, 2);
                $newStatus = ($newPaidAmount >= (float)$lockedSale->total_amount && (float)$lockedSale->total_amount > 0)
                    ? 'completed'
                    : 'partial';

                // ── 7. Update sale record ─────────────────────────────
                $lockedSale->update([
                    'paid_amount' => $newPaidAmount,
                    'status'      => $newStatus,
                    'account_id'  => $request->account_id,
                ]);

                // ── 8. Increment account running balance ──────────────
                $account->increment('balance', $amountPaid);

                // ── 9. Create AccountTransaction for this receipt ─────
                $description = 'Payment Collected for Pharmacy Sale: ' . $lockedSale->invoice_number
                    . ' via ' . ucfirst(str_replace('_', ' ', $request->payment_method))
                    . ($request->notes ? ' (' . $request->notes . ')' : '');

                AccountTransaction::create([
                    'account_id'     => $request->account_id,
                    'type'           => 'income',
                    'amount'         => $amountPaid,
                    'reference_type' => PharmacySale::class,
                    'reference_id'   => $lockedSale->id,
                    'rv_number'      => trim($request->rv_number),
                    'description'    => $description,
                    'created_by'     => auth()->id(),
                ]);

                // ── 10. Post one balanced GL journal entry ────────────
                $postingEngine = app(FinancialPostingEngine::class);
                $arAccount = Account::withoutGlobalScopes()->where('code', '103000')->first();

                if (!$arAccount) {
                    throw new \RuntimeException('Accounts Receivable account (103000) not found in Chart of Accounts. Cannot post GL journal entry.');
                }

                $saleDate = now()->format('Y-m-d');

                $postingEngine->post(
                    $saleDate,
                    'Pharmacy Sale Receipt — ' . $lockedSale->invoice_number . ' (RV: ' . trim($request->rv_number) . ')',
                    'pharmacy_payment',
                    $lockedSale->id,
                    $lockedSale->invoice_number,
                    [
                        [
                            'account_id'  => $account->id,
                            'debit'       => $amountPaid,
                            'credit'      => 0.00,
                            'description' => 'Cash/Bank receipt for pharmacy sale — ' . $lockedSale->invoice_number,
                        ],
                        [
                            'account_id'  => $arAccount->id,
                            'debit'       => 0.00,
                            'credit'      => $amountPaid,
                            'description' => 'AR reduction from pharmacy sale payment — ' . $lockedSale->invoice_number,
                        ],
                    ],
                    auth()->id()
                );
            });

            return redirect()
                ->route('pharmacy_sales.show', $pharmacySale)
                ->with('success', 'Payment of $' . number_format($request->amount, 2) . ' collected successfully for sale ' . $pharmacySale->invoice_number . '.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to record payment: ' . $e->getMessage());
        }
    }

    /**
     * Show edit form for an individual payment transaction on a pharmacy sale (#3).
     */
    public function editPayment(PharmacySale $pharmacySale, AccountTransaction $transaction)
    {
        if ($transaction->reference_type !== PharmacySale::class || (int)$transaction->reference_id !== (int)$pharmacySale->id) {
            abort(404, 'Payment transaction does not belong to this pharmacy sale.');
        }

        if (!auth()->user()->isRootAdmin()
            && !auth()->user()->hasPermission('pharmacy_sales.collect_payment')
            && !auth()->user()->hasPermission('pharmacy_sales.edit')
        ) {
            abort(403, 'Unauthorized: you do not have permission to edit pharmacy sale payments.');
        }

        // Closed accounting period gate (#3)
        $journalEntry = $this->resolveJournalEntryForPayment($pharmacySale, $transaction);
        if ($journalEntry) {
            $journalEntry->load('period');
            if ($journalEntry->period && $journalEntry->period->status === 'closed') {
                return back()->with('error', 'Cannot edit this payment: the accounting period is closed. Contact your accountant to reopen the period first.');
            }
        }

        $otherPayments = (float) AccountTransaction::where('reference_type', PharmacySale::class)
            ->where('reference_id', $pharmacySale->id)
            ->where('id', '!=', $transaction->id)
            ->sum('amount');

        $maxAllowed = max(0.01, round((float)$pharmacySale->total_amount - $otherPayments, 2));
        $accounts   = Account::orderBy('name')->get();

        // Extract any notes in parentheses from the description
        $notes = '';
        if (preg_match('/\((.+)\)$/', $transaction->description, $matches)) {
            $notes = $matches[1];
        }

        return view('pharmacy_sales.payment_edit', compact('pharmacySale', 'transaction', 'accounts', 'maxAllowed', 'notes'));
    }

    /**
     * Update an individual payment transaction and synchronize accounting (#3).
     */
    public function updatePayment(Request $request, PharmacySale $pharmacySale, AccountTransaction $transaction)
    {
        if ($transaction->reference_type !== PharmacySale::class || (int)$transaction->reference_id !== (int)$pharmacySale->id) {
            abort(404, 'Payment transaction does not belong to this pharmacy sale.');
        }

        if (!auth()->user()->isRootAdmin()
            && !auth()->user()->hasPermission('pharmacy_sales.collect_payment')
            && !auth()->user()->hasPermission('pharmacy_sales.edit')
        ) {
            abort(403, 'Unauthorized: you do not have permission to edit pharmacy sale payments.');
        }

        // Closed accounting period gate (#3)
        $preCheckJournal = $this->resolveJournalEntryForPayment($pharmacySale, $transaction);
        if ($preCheckJournal) {
            $preCheckJournal->load('period');
            if ($preCheckJournal->period && $preCheckJournal->period->status === 'closed') {
                return back()->withInput()->with('error', 'Cannot update this payment: the accounting period is closed. Contact your accountant to reopen the period first.');
            }
        }

        $otherPayments = (float) AccountTransaction::where('reference_type', PharmacySale::class)
            ->where('reference_id', $pharmacySale->id)
            ->where('id', '!=', $transaction->id)
            ->sum('amount');

        $remainingCapacity = round((float)$pharmacySale->total_amount - $otherPayments, 2);

        if ($remainingCapacity <= 0) {
            return back()->withInput()->with('error', 'Cannot update payment: Other recorded payments already fully cover the sale total ($' . number_format($pharmacySale->total_amount, 2) . '). Please delete this transaction instead.');
        }

        $request->validate([
            'rv_number'    => 'required|string|max:100|unique:account_transactions,rv_number,' . $transaction->id,
            'amount'       => 'required|numeric|min:0.01|max:' . $remainingCapacity,
            'account_id'   => 'required|exists:accounts,id',
            'payment_date' => 'required|date',
            'notes'        => 'nullable|string|max:500',
        ], [
            'rv_number.required' => 'RV Number is mandatory.',
            'rv_number.unique'   => 'The RV Number "' . $request->rv_number . '" is already in use by another transaction.',
            'amount.max'         => 'Payment amount cannot exceed the remaining capacity for this sale ($' . number_format($remainingCapacity, 2) . ').',
        ]);

        try {
            DB::transaction(function () use ($request, $pharmacySale, $transaction) {
                // Lock sale and transaction atomically
                $lockedSale = PharmacySale::where('id', $pharmacySale->id)->lockForUpdate()->firstOrFail();
                $lockedTx   = AccountTransaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();

                if ($lockedTx->reference_type !== PharmacySale::class || (int)$lockedTx->reference_id !== (int)$lockedSale->id) {
                    throw new \RuntimeException('Payment transaction ownership mismatch during lock acquisition.');
                }

                $oldTxValue   = $lockedTx->toArray();
                $oldSaleValue = $lockedSale->toArray();

                $oldAmount    = (float) $lockedTx->amount;
                $oldAccountId = (int) $lockedTx->account_id;
                $newAmount    = (float) $request->amount;
                $newAccountId = (int) $request->account_id;

                $otherPayments = (float) AccountTransaction::where('reference_type', PharmacySale::class)
                    ->where('reference_id', $lockedSale->id)
                    ->where('id', '!=', $lockedTx->id)
                    ->sum('amount');

                $authoritativeMax = round((float)$lockedSale->total_amount - $otherPayments, 2);

                if ($authoritativeMax <= 0 || $newAmount > ($authoritativeMax + 0.005)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'amount' => $authoritativeMax <= 0
                            ? "Cannot update payment: Other recorded payments already fully cover the sale total ($" . number_format($lockedSale->total_amount, 2) . ")."
                            : "Payment amount (\$" . number_format($newAmount, 2) . ") exceeds the maximum allowable payment for this sale (\$" . number_format($authoritativeMax, 2) . ").",
                    ]);
                }

                // Balance check if reducing or switching accounts
                if ($oldAccountId === $newAccountId) {
                    $diff = $newAmount - $oldAmount;
                    if ($diff < 0) {
                        FinancialBalanceService::assertSufficientFunds($newAccountId, abs($diff));
                    }
                } else {
                    FinancialBalanceService::assertSufficientFunds($oldAccountId, $oldAmount);
                }

                // 1. Synchronize account balances
                if ($oldAccountId === $newAccountId) {
                    $diff = $newAmount - $oldAmount;
                    if ($diff != 0) {
                        $acc = Account::find($newAccountId);
                        if ($acc) {
                            $acc->increment('balance', $diff);
                        }
                    }
                } else {
                    $oldAcc = Account::find($oldAccountId);
                    if ($oldAcc) {
                        $oldAcc->decrement('balance', $oldAmount);
                    }
                    $newAcc = Account::find($newAccountId);
                    if ($newAcc) {
                        $newAcc->increment('balance', $newAmount);
                    }
                }

                // 2. Resolve and synchronize GL Journal Entry if one exists
                $journalEntry = $this->resolveJournalEntryForPayment($lockedSale, $lockedTx);
                if ($journalEntry) {
                    $arAccount = Account::withoutGlobalScopes()->where('code', '103000')->first();
                    $journalEntry->update([
                        'date'        => \Carbon\Carbon::parse($request->payment_date)->format('Y-m-d'),
                        'description' => 'Pharmacy Sale Receipt — ' . $lockedSale->invoice_number . ' (RV: ' . trim($request->rv_number) . ')',
                    ]);
                    $journalEntry->lines()->delete();
                    $journalEntry->lines()->create([
                        'account_id'  => $newAccountId,
                        'debit'       => $newAmount,
                        'credit'      => 0.00,
                        'description' => 'Cash/Bank receipt for pharmacy sale — ' . $lockedSale->invoice_number,
                    ]);
                    if ($arAccount) {
                        $journalEntry->lines()->create([
                            'account_id'  => $arAccount->id,
                            'debit'       => 0.00,
                            'credit'      => $newAmount,
                            'description' => 'AR reduction from pharmacy sale payment — ' . $lockedSale->invoice_number,
                        ]);
                    }
                }

                // 3. Update AccountTransaction record
                $paymentDate = \Carbon\Carbon::parse($request->payment_date);
                if ($lockedTx->created_at) {
                    $paymentDate->setTime($lockedTx->created_at->hour, $lockedTx->created_at->minute, $lockedTx->created_at->second);
                }

                $lockedTx->account_id  = $newAccountId;
                $lockedTx->amount      = $newAmount;
                $lockedTx->rv_number   = trim($request->rv_number);
                $lockedTx->description = 'Payment Collected for Pharmacy Sale: ' . $lockedSale->invoice_number . ($request->notes ? ' (' . $request->notes . ')' : '');
                $lockedTx->created_at  = $paymentDate;
                if ($journalEntry && Schema::hasColumn('account_transactions', 'journal_entry_id')) {
                    $lockedTx->journal_entry_id = $journalEntry->id;
                }
                $lockedTx->save();

                // 4. Recalculate sale paid_amount and status
                $newSalePaid = (float) AccountTransaction::where('reference_type', PharmacySale::class)
                    ->where('reference_id', $lockedSale->id)
                    ->sum('amount');

                $newStatus = ($newSalePaid >= (float)$lockedSale->total_amount && (float)$lockedSale->total_amount > 0)
                    ? 'completed'
                    : ($newSalePaid > 0 ? 'partial' : 'pending');

                $lockedSale->update([
                    'paid_amount' => $newSalePaid,
                    'status'      => $newStatus,
                    'account_id'  => $newAccountId,
                ]);

                // 5. Audit Log
                TransactionLog::create([
                    'model_type' => AccountTransaction::class,
                    'model_id'   => $lockedTx->id,
                    'old_value'  => $oldTxValue,
                    'new_value'  => $lockedTx->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);

                TransactionLog::create([
                    'model_type' => PharmacySale::class,
                    'model_id'   => $lockedSale->id,
                    'old_value'  => $oldSaleValue,
                    'new_value'  => $lockedSale->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $ve) {
            throw $ve;
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('pharmacy_sales.show', $pharmacySale)->with('success', 'Pharmacy payment transaction updated successfully.');
    }

    /**
     * Delete an individual payment transaction and safely reverse accounting (#3).
     */
    public function destroyPayment(PharmacySale $pharmacySale, AccountTransaction $transaction)
    {
        if ($transaction->reference_type !== PharmacySale::class || (int)$transaction->reference_id !== (int)$pharmacySale->id) {
            abort(404, 'Payment transaction does not belong to this pharmacy sale.');
        }

        if (!auth()->user()->isRootAdmin()
            && !auth()->user()->hasPermission('pharmacy_sales.collect_payment')
            && !auth()->user()->hasPermission('pharmacy_sales.delete')
        ) {
            abort(403, 'Unauthorized: you do not have permission to delete pharmacy sale payments.');
        }

        // Closed accounting period gate (#3)
        $preCheckJournal = $this->resolveJournalEntryForPayment($pharmacySale, $transaction);
        if ($preCheckJournal) {
            $preCheckJournal->load('period');
            if ($preCheckJournal->period && $preCheckJournal->period->status === 'closed') {
                return back()->with('error', 'Cannot delete this payment: the accounting period is closed. Contact your accountant to reopen the period first.');
            }
        }

        try {
            DB::transaction(function () use ($pharmacySale, $transaction) {
                // Lock sale first
                $lockedSale = PharmacySale::where('id', $pharmacySale->id)->lockForUpdate()->firstOrFail();

                // Lock transaction
                $lockedTx = AccountTransaction::where('id', $transaction->id)->lockForUpdate()->firstOrFail();
                if ($lockedTx->reference_type !== PharmacySale::class || (int)$lockedTx->reference_id !== (int)$lockedSale->id) {
                    throw new \RuntimeException('Payment transaction ownership mismatch during lock acquisition.');
                }

                // Check that reversing receipt does not overdraft account
                FinancialBalanceService::assertSufficientFunds((int)$lockedTx->account_id, (float)$lockedTx->amount);

                // Lock physical account
                $account = Account::where('id', $lockedTx->account_id)->lockForUpdate()->firstOrFail();

                // 1. Resolve and delete matching GL journal entry
                $journalEntry = $this->resolveJournalEntryForPayment($lockedSale, $lockedTx);
                $deletedJournalId = null;

                if ($journalEntry) {
                    $deletedJournalId = $journalEntry->id;
                    $journalEntry->lines()->delete();
                    $journalEntry->delete();
                }

                $oldTxValue   = $lockedTx->toArray();
                $oldSaleValue = $lockedSale->toArray();
                $deletedTxId  = $lockedTx->id;
                $deletedRv    = $lockedTx->rv_number;
                $deletedAmt   = (float)$lockedTx->amount;

                // 2. Decrement physical treasury balance
                $account->decrement('balance', $deletedAmt);

                // 3. Delete the transaction row
                $lockedTx->delete();

                // 4. Recalculate sale paid amount and status
                $newSalePaid = (float) AccountTransaction::where('reference_type', PharmacySale::class)
                    ->where('reference_id', $lockedSale->id)
                    ->sum('amount');

                $newStatus = ($newSalePaid >= (float)$lockedSale->total_amount && (float)$lockedSale->total_amount > 0)
                    ? 'completed'
                    : ($newSalePaid > 0 ? 'partial' : 'pending');

                $lastRemainingTx = AccountTransaction::where('reference_type', PharmacySale::class)
                    ->where('reference_id', $lockedSale->id)
                    ->latest()
                    ->first();

                $lockedSale->paid_amount = $newSalePaid;
                $lockedSale->status      = $newStatus;
                $lockedSale->account_id  = $lastRemainingTx ? $lastRemainingTx->account_id : null;
                $lockedSale->save();

                // 5. Audit Log
                TransactionLog::create([
                    'model_type' => AccountTransaction::class,
                    'model_id'   => $deletedTxId,
                    'old_value'  => array_merge($oldTxValue, [
                        'deleted_journal_entry_id' => $deletedJournalId,
                        'rv_number'                => $deletedRv,
                        'amount'                   => $deletedAmt,
                        'pharmacy_sale_id'         => $lockedSale->id,
                        'invoice_number'           => $lockedSale->invoice_number,
                    ]),
                    'new_value'  => null,
                    'edited_by'  => auth()->id(),
                ]);

                TransactionLog::create([
                    'model_type' => PharmacySale::class,
                    'model_id'   => $lockedSale->id,
                    'old_value'  => $oldSaleValue,
                    'new_value'  => $lockedSale->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('pharmacy_sales.show', $pharmacySale)->with('success', 'Payment transaction deleted and balances updated successfully.');
    }

    /**
     * Resolves the exact ErpJournalEntry for a pharmacy payment transaction (#3).
     */
    private function resolveJournalEntryForPayment(PharmacySale $sale, AccountTransaction $transaction): ?ErpJournalEntry
    {
        // Path 1: Direct modern foreign key association
        if (!empty($transaction->journal_entry_id)) {
            $entry = ErpJournalEntry::where('id', $transaction->journal_entry_id)->lockForUpdate()->first();
            if ($entry) {
                return $entry;
            }
            return null;
        }

        // Path 2: Match by source_module 'pharmacy_payment' and source_id
        $allSaleJournals = ErpJournalEntry::where('source_module', 'pharmacy_payment')
            ->where('source_id', $sale->id)
            ->with('lines')
            ->lockForUpdate()
            ->get();

        if ($allSaleJournals->isEmpty()) {
            return null;
        }

        $claimedJournalIds = AccountTransaction::where('reference_type', PharmacySale::class)
            ->where('reference_id', $sale->id)
            ->where('id', '!=', $transaction->id)
            ->whereNotNull('journal_entry_id')
            ->pluck('journal_entry_id')
            ->filter()
            ->all();

        $availableJournals = $allSaleJournals->reject(function ($j) use ($claimedJournalIds) {
            return in_array($j->id, $claimedJournalIds);
        });

        // Match by exact amount and debit account
        $matchingCandidates = $availableJournals->filter(function ($j) use ($transaction) {
            $hasMatchingDebit = false;
            foreach ($j->lines as $line) {
                if ((int)$line->account_id === (int)$transaction->account_id
                    && abs((float)$line->debit - (float)$transaction->amount) < 0.005) {
                    $hasMatchingDebit = true;
                    break;
                }
            }
            return $hasMatchingDebit;
        });

        if ($matchingCandidates->count() === 1) {
            return $matchingCandidates->first();
        }

        // Also check if description matches RV number
        if ($transaction->rv_number) {
            $rvMatch = $availableJournals->filter(function ($j) use ($transaction) {
                return str_contains($j->description, $transaction->rv_number);
            });
            if ($rvMatch->count() === 1) {
                return $rvMatch->first();
            }
        }

        return $matchingCandidates->first();
    }

    // ─────────────────────────────────────────────────────────────
    // Private helpers for ERP Journal Entries
    // ─────────────────────────────────────────────────────────────

    /**
     * Post Revenue and COGS double-entry journal entries for a pharmacy sale.
     *
     * Revenue entry  : Debit AR (103000), Debit Discount Account (user-selected, if any),
     *                  Credit Pharmacy Revenue (403000), Credit Tax Payable (203000, if any)
     * COGS entry     : Debit Pharmacy COGS (502000), Credit Inventory-Pharmacy (104000)
     */
    private function postSaleJournalEntries(PharmacySale $sale, array $saleItems): void
    {
        try {
            // First ensure any previous entries for this sale are cleared to prevent duplicates
            $this->reverseSaleJournalEntries($sale);

            $postingEngine = app(FinancialPostingEngine::class);

            // Fetch required accounts
            $arAccount      = Account::withoutGlobalScopes()->where('code', '103000')->first(); // AR / Cash
            $revenueAccount = Account::withoutGlobalScopes()->where('code', '403000')->first(); // Pharmacy Revenue
            $taxAccount     = Account::withoutGlobalScopes()->where('code', '203000')->first(); // Tax Payable
            $cogsAccount    = Account::withoutGlobalScopes()->where('code', '502000')->first(); // Pharmacy COGS
            $invAccount     = Account::withoutGlobalScopes()->where('code', '104000')->first(); // Inventory - Pharmacy

            $saleDate = $sale->sale_date instanceof \Carbon\Carbon
                ? $sale->sale_date->format('Y-m-d')
                : now()->format('Y-m-d');

            // ── 1. Revenue Entry ──────────────────────────────────
            $total        = (float) $sale->total_amount;
            $tax          = (float) $sale->tax_amount;
            $discount     = (float) $sale->discount_amount;
            $grossRevenue = max($total + $discount - $tax, 0);

            if ($total > 0) {
                if (!$arAccount) {
                    throw new \RuntimeException("Accounts Receivable account (103000) not found in Chart of Accounts.");
                }
                if (!$revenueAccount) {
                    throw new \RuntimeException("Pharmacy Revenue account (403000) not found in Chart of Accounts.");
                }

                $revenueLines = [];

                // Debit AR (net receivable)
                $revenueLines[] = [
                    'account_id'  => $arAccount->id,
                    'debit'       => $total,
                    'credit'      => 0.00,
                    'description' => "Pharmacy sale receivable - {$sale->invoice_number}",
                ];

                // Debit Discount Account (if any discount applied)
                if ($discount > 0) {
                    $discountAccount = null;
                    if ($sale->discount_account_id) {
                        $discountAccount = Account::withoutGlobalScopes()->find($sale->discount_account_id);
                    }
                    if (!$discountAccount) {
                        throw new \InvalidArgumentException("Cannot post pharmacy sale journal entry: A valid discount account is required for sale {$sale->invoice_number} when a discount of {$discount} is applied.");
                    }
                    $revenueLines[] = [
                        'account_id'  => $discountAccount->id,
                        'debit'       => $discount,
                        'credit'      => 0.00,
                        'description' => "Discount allowed - {$sale->invoice_number}",
                    ];
                }

                // Credit Revenue (gross pre-tax & pre-discount)
                if ($grossRevenue > 0) {
                    $revenueLines[] = [
                        'account_id'  => $revenueAccount->id,
                        'debit'       => 0.00,
                        'credit'      => $grossRevenue,
                        'description' => "Pharmacy sales revenue - {$sale->invoice_number}",
                    ];
                }

                // Credit Tax Payable (if any tax applied)
                if ($tax > 0) {
                    if (!$taxAccount) {
                        throw new \InvalidArgumentException("Cannot post pharmacy sale journal entry: Tax Payable account (203000) not found for sale {$sale->invoice_number}.");
                    }
                    $revenueLines[] = [
                        'account_id'  => $taxAccount->id,
                        'debit'       => 0.00,
                        'credit'      => $tax,
                        'description' => "Pharmacy sales tax - {$sale->invoice_number}",
                    ];
                }

                $postingEngine->post(
                    $saleDate,
                    "Pharmacy Sale Revenue - {$sale->invoice_number}",
                    'pharmacy',
                    $sale->id,
                    $sale->invoice_number,
                    $revenueLines,
                    auth()->id()
                );
            }

            // ── 2. COGS Entry ─────────────────────────────────────
            $totalCogs = 0;

            foreach ($saleItems as $saleItem) {
                $medicine  = Medicine::find($saleItem['medicine_id']);
                $invItem   = $medicine
                    ? \App\Models\InvItem::where('medicine_id', $medicine->id)->first()
                    : null;

                // Average cost: prefer InvItem, fall back to medicine, then unit_price
                $avgCost = $invItem?->average_cost
                        ?? $medicine?->average_cost
                        ?? $saleItem['unit_price'];

                $totalCogs += $avgCost * $saleItem['quantity'];
            }

            if ($totalCogs > 0) {
                if (!$cogsAccount) {
                    throw new \RuntimeException("Pharmacy COGS account (502000) not found in Chart of Accounts.");
                }
                if (!$invAccount) {
                    throw new \RuntimeException("Pharmacy Inventory account (104000) not found in Chart of Accounts.");
                }

                $postingEngine->post(
                    $saleDate,
                    "Pharmacy Sale COGS - {$sale->invoice_number}",
                    'pharmacy_cogs',
                    $sale->id,
                    $sale->invoice_number,
                    [
                        [
                            'account_id'  => $cogsAccount->id,
                            'debit'       => $totalCogs,
                            'credit'      => 0.00,
                            'description' => "Cost of medicines sold - {$sale->invoice_number}",
                        ],
                        [
                            'account_id'  => $invAccount->id,
                            'debit'       => 0.00,
                            'credit'      => $totalCogs,
                            'description' => "Inventory reduction from sale - {$sale->invoice_number}",
                        ],
                    ],
                    auth()->id()
                );
            }

            // ── 3. Payment Entry (Partial or Full) ────────────────
            if ($sale->paid_amount > 0 && $sale->account_id) {
                $paymentAccount = Account::withoutGlobalScopes()->find($sale->account_id);
                if (!$paymentAccount) {
                    throw new \RuntimeException("Payment destination account ID {$sale->account_id} not found in Chart of Accounts.");
                }
                if (!$arAccount) {
                    throw new \RuntimeException("Accounts Receivable account (103000) not found in Chart of Accounts.");
                }

                $postingEngine->post(
                    $saleDate,
                    "Pharmacy Sale Payment - {$sale->invoice_number}",
                    'pharmacy_payment',
                    $sale->id,
                    $sale->invoice_number,
                    [
                        [
                            'account_id'  => $paymentAccount->id,
                            'debit'       => $sale->paid_amount,
                            'credit'      => 0.00,
                            'description' => "Payment received for pharmacy sale - {$sale->invoice_number}",
                        ],
                        [
                            'account_id'  => $arAccount->id,
                            'debit'       => 0.00,
                            'credit'      => $sale->paid_amount,
                            'description' => "AR reduction from pharmacy sale payment - {$sale->invoice_number}",
                        ],
                    ],
                    auth()->id()
                );
            }
        } catch (\Exception $e) {
            \Log::error("Pharmacy sale journal entry failed for sale #{$sale->id}: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Reverse (delete) ERP journal entries previously posted for a pharmacy sale.
     * Called on sale update or deletion.
     */
    private function reverseSaleJournalEntries(PharmacySale $sale): void
    {
        try {
            \App\Models\ErpJournalEntry::whereIn('source_module', ['pharmacy', 'pharmacy_payment', 'pharmacy_cogs'])
                ->where('source_id', $sale->id)
                ->each(function ($entry) {
                    $entry->lines()->delete();
                    $entry->delete();
                });
        } catch (\Exception $e) {
            \Log::warning("Failed to reverse journal entries for pharmacy sale #{$sale->id}: " . $e->getMessage());
        }
    }
}
