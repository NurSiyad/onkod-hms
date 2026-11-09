<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\TransactionLog;

class AccountController extends Controller
{
    public function index()
    {
        $accounts = Account::latest()->get();
        return view('accounts.index', compact('accounts'));
    }

    public function create()
    {
        return view('accounts.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:255',
            'type'    => 'required|in:asset,asset_cash,asset_bank',
            'balance' => 'required|numeric',
        ]);

        $openingVal = (float) $request->balance;

        // Resolve submitted type to DB type and account_type
        $submittedType = $request->type;
        $resolvedType  = $submittedType;
        $resolvedAccountType = null;

        if ($submittedType === 'asset_cash') {
            $resolvedType        = 'asset';
            $resolvedAccountType = 'cash';
        } elseif ($submittedType === 'asset_bank') {
            $resolvedType        = 'asset';
            $resolvedAccountType = 'bank';
        }

        $account = new Account();
        $account->name         = $request->name;
        $account->type         = $resolvedType;
        $account->account_type = $resolvedAccountType;
        $account->balance      = $openingVal;
        $account->opening_balance = $openingVal;
        $account->is_coa_only  = false;
        $account->is_active    = true;
        $account->status       = 'active';

        // Auto generate code prefix
        $prefix = match($resolvedType) {
            'asset'   => '101',
            'income'  => '401',
            'expense' => '501',
            default   => '999'
        };
        $lastAccount = Account::withoutGlobalScope('payment_methods_only')
            ->where('code', 'like', $prefix . '%')
            ->orderBy('code', 'desc')
            ->first();
        $nextCode = $prefix . '001';
        if ($lastAccount) {
            $lastNum  = (int) substr($lastAccount->code, strlen($prefix));
            $nextCode = $prefix . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);
        }
        $account->code = $nextCode;

        \DB::transaction(function() use ($account, $openingVal) {
            $account->save();

            // Create Transaction Log for audit trail
            TransactionLog::create([
                'model_type' => get_class($account),
                'model_id' => $account->id,
                'old_value' => null,
                'new_value' => $account->only(['name', 'type', 'balance']),
                'edited_by' => auth()->id(),
            ]);

            if ($openingVal > 0) {
                // 1. Create AccountTransaction
                $account->transactions()->create([
                    'type' => 'income',
                    'amount' => $openingVal,
                    'balance_after' => $openingVal,
                    'category' => 'deposit',
                    'description' => 'Opening Balance',
                    'created_by' => auth()->id(),
                ]);

                // 2. Create Journal Entry using FinancialPostingEngine
                $postingEngine = new \App\Services\FinancialPostingEngine();

                // Get offset account: Open Balances (303000) — dedicated opening balance equity account
                $offsetAccount = Account::withoutGlobalScope('payment_methods_only')
                    ->where('code', '303000')
                    ->first();
                // Fallback: try Retained Earnings if Open Balances not yet seeded
                if (!$offsetAccount) {
                    $offsetAccount = Account::withoutGlobalScope('payment_methods_only')
                        ->where('code', '302000')
                        ->first();
                }
                $offsetId = $offsetAccount ? $offsetAccount->id : 12;

                $lines = [
                    [
                        'account_id' => $account->id, // Debit Cash/Bank
                        'debit' => $openingVal,
                        'credit' => 0.00,
                        'description' => "Opening Balance – {$account->name}"
                    ],
                    [
                        'account_id' => $offsetId, // Credit Open Balances
                        'debit' => 0.00,
                        'credit' => $openingVal,
                        'description' => "Opening Balance Offset – {$account->name}"
                    ]
                ];

                $postingEngine->post(
                    date: now()->format('Y-m-d'),
                    description: "Opening Balance – {$account->name}",
                    sourceModule: 'opening_balance',
                    sourceId: $account->id,
                    referenceNumber: "OPB-{$account->id}",
                    lines: $lines,
                    createdBy: auth()->id() ?? 1
                );
            }
        });

        return redirect()->route('accounts.index')->with('success', 'Financial account created successfully.');
    }

    public function edit(Account $account)
    {
        return view('accounts.edit', compact('account'));
    }

    public function update(Request $request, Account $account)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $account->update($request->only('name'));

        return redirect()->route('accounts.index')->with('success', 'Financial account updated successfully.');
    }

    public function show(Account $account)
    {
        // Use DB balance directly as the single source of truth
        $computedBalance = (float) $account->balance;

        $totalIncome = $account->transactions()->where('type', 'income')->sum('amount');
        $totalExpense = $account->transactions()->where('type', 'expense')->sum('amount');

        // Retrieve all transactions oldest first to calculate running balance sequentially
        $allTransactions = $account->transactions()->with('creator')->oldest()->get();
        
        $hasOpeningTx = $allTransactions->contains(function ($tx) {
            return strtolower($tx->description) === 'opening balance' || strtolower($tx->category) === 'opening_balance' || (strtolower($tx->category) === 'deposit' && strtolower($tx->description) === 'opening balance');
        });

        $running = $hasOpeningTx ? 0.00 : (float) $account->opening_balance;

        foreach ($allTransactions as $tx) {
            if ($tx->type === 'income') {
                $running += (float) $tx->amount;
            } else {
                $running -= (float) $tx->amount;
            }
            $tx->running_balance = $running;
        }

        // Reverse to show latest first
        $transactions = $allTransactions->reverse();

        // Manual Pagination
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;
        $currentPageItems = $transactions->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $paginatedTransactions = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentPageItems,
            $transactions->count(),
            $perPage,
            $currentPage,
            ['path' => \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPath()]
        );

        return view('accounts.show', [
            'account' => $account,
            'transactions' => $paginatedTransactions,
            'totalIncome' => $totalIncome,
            'totalExpense' => $totalExpense,
            'computedBalance' => $computedBalance
        ]);
    }

    public function destroy(Account $account)
    {
        // Check if has sub-accounts
        $hasChildren = Account::withoutGlobalScope('payment_methods_only')
            ->where('parent_id', $account->id)
            ->exists();

        if ($hasChildren) {
            return back()->with('error', 'Cannot delete account with sub-accounts.');
        }

        if ($account->transactions()->exists() || \DB::table('account_transactions')->where('account_id', $account->id)->orWhere('transfer_to_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because related transactions exist.');
        }

        if (\App\Models\ErpJournalLine::where('account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because it is referenced in ERP journal entries.');
        }

        if (\DB::table('bills')->where('account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because patient billing records reference it.');
        }

        if (\DB::table('expenses')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because expense records reference it.');
        }

        if (\DB::table('pharmacy_sales')->where('account_id', $account->id)->orWhere('discount_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because pharmacy sales reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_returns') && \DB::table('pharmacy_returns')->where('refund_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because pharmacy returns reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('purchase_invoices') && \DB::table('purchase_invoices')->where('account_id', $account->id)->orWhere('discount_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because purchase invoices reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_payments') && \DB::table('vendor_payments')->where('account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because vendor payments reference it.');
        }

        if (\DB::table('payrolls')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists()
            || (\Illuminate\Support\Facades\Schema::hasTable('payroll_payments') && \DB::table('payroll_payments')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists())) {
            return back()->with('error', 'Cannot delete account because payroll payment records reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('salary_advances') && \DB::table('salary_advances')->where('account_id', $account->id)->orWhere('advance_account_id', $account->id)->exists()) {
            return back()->with('error', 'Cannot delete account because salary advance records reference it.');
        }

        if ((\Illuminate\Support\Facades\Schema::hasTable('fixed_assets') && \DB::table('fixed_assets')->where('payment_account_id', $account->id)->exists())
            || (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_categories') && \DB::table('fixed_asset_categories')->where('asset_account_id', $account->id)
                ->orWhere('accum_depreciation_account_id', $account->id)
                ->orWhere('depreciation_expense_account_id', $account->id)
                ->orWhere('payment_account_id', $account->id)->exists())) {
            return back()->with('error', 'Cannot delete account because it is configured as a control account in asset categories or fixed assets.');
        }

        \DB::transaction(function () use ($account) {
            $account->delete();
        });

        return redirect()->route('accounts.index')->with('success', 'Account deleted successfully.');
    }

    // ─── Account Transaction CRUD ─────────────────────────────────────────────

    public function showTransaction(Account $account, AccountTransaction $transaction)
    {
        return view('accounts.transaction_show', compact('account', 'transaction'));
    }

    public function editTransaction(Account $account, AccountTransaction $transaction)
    {
        if (!is_null($transaction->reference_type)) {
            return redirect()->route('accounts.show', $account)
                ->with('error', 'System-generated transactions cannot be edited here. Edit them from the originating module.');
        }

        $coaAccounts = Account::withoutGlobalScope('payment_methods_only')->orderBy('code')->get();

        $isOpeningBalance = strtolower($transaction->description) === 'opening balance'
            || strtolower($transaction->category ?? '') === 'opening_balance'
            || (strtolower($transaction->category ?? '') === 'deposit' && strtolower($transaction->description) === 'opening balance');

        $currentCreditAccountId = null;
        if ($transaction->type === 'income' && !$isOpeningBalance) {
            $journalEntry = \App\Models\ErpJournalEntry::where('source_module', 'financial_account_deposit')
                ->where('source_id', $transaction->id)
                ->first();
            if ($journalEntry) {
                $creditLine = $journalEntry->lines()->where('credit', '>', 0)->first();
                if ($creditLine) {
                    $currentCreditAccountId = $creditLine->account_id;
                }
            }
        }

        return view('accounts.transaction_edit', compact('account', 'transaction', 'coaAccounts', 'currentCreditAccountId', 'isOpeningBalance'));
    }

    public function updateTransaction(Request $request, Account $account, AccountTransaction $transaction)
    {
        if (!is_null($transaction->reference_type)) {
            return redirect()->route('accounts.show', $account)
                ->with('error', 'System-generated transactions cannot be edited here. Edit them from the originating module.');
        }

        $isOpeningBalance = strtolower($transaction->description) === 'opening balance'
            || strtolower($transaction->category ?? '') === 'opening_balance'
            || (strtolower($transaction->category ?? '') === 'deposit' && strtolower($transaction->description) === 'opening balance');

        $rules = [
            'description' => 'required|string|max:255',
            'amount'      => 'required|numeric|min:0.01',
        ];
        if ($transaction->type === 'income' && !$isOpeningBalance) {
            $rules['credit_account_id'] = 'required|exists:accounts,id';
        }
        $request->validate($rules);

        \DB::transaction(function () use ($transaction, $account, $request, $isOpeningBalance) {
            $oldState = $account->only(['name', 'type', 'balance']);

            // Capture the original amount of the transaction for the legacy lookup fallback
            $originalAmount = (float) $transaction->amount;

            $transaction->description = $request->description;
            $transaction->amount      = $request->amount;
            $transaction->save();

            // Opening Balance sync: only opening_balance field needs saving; the displayed balance
            // is derived live from the transaction ledger via Account->getBalanceAttribute().
            if ($isOpeningBalance) {
                $account->opening_balance = (float) $request->amount;
                $account->save();
            }

            // ── Transfer synchronization ──────────────────────────────────────
            // If this is one side of a fund transfer, sync the partner side too.
            if ($transaction->category === 'transfer') {
                $partnerTx = null;
                if ($transaction->linked_transfer_tx_id) {
                    $partnerTx = AccountTransaction::find($transaction->linked_transfer_tx_id);
                } else {
                    $txCreatedAt = $transaction->created_at;
                    if (is_string($txCreatedAt)) {
                        $txCreatedAt = \Carbon\Carbon::parse($txCreatedAt);
                    }
                    $partnerTx = AccountTransaction::where('category', 'transfer')
                        ->where('account_id', $transaction->transfer_to_account_id)
                        ->where('transfer_to_account_id', $transaction->account_id)
                        ->where('amount', $originalAmount)
                        ->where('created_at', '>=', $txCreatedAt->copy()->subSeconds(60))
                        ->where('created_at', '<=', $txCreatedAt->copy()->addSeconds(60))
                        ->first();
                }

                if ($partnerTx) {
                    $partnerTx->amount = (float) $request->amount;
                    $partnerTx->save();
                    // Partner account balance is derived live — no stored balance write needed.
                }
            }
            // ─────────────────────────────────────────────────────────────────

            // Update corresponding journal lines if they exist
            $sourceModule = $transaction->type === 'income' ? 'financial_account_deposit' : 'financial_account_withdrawal';
            $sourceId = $transaction->id;

            if ($isOpeningBalance) {
                $sourceModule = 'opening_balance';
                $sourceId = $account->id;
            } elseif ($transaction->category === 'transfer') {
                $sourceModule = 'financial_account_transfer';
                $sourceId = $transaction->type === 'income' ? $transaction->linked_transfer_tx_id : $transaction->id;
            }

            $journalEntry = \App\Models\ErpJournalEntry::where('source_module', $sourceModule)
                ->where('source_id', $sourceId)
                ->first();

            if ($journalEntry) {
                $journalEntry->description = $request->description;
                $journalEntry->save();

                foreach ($journalEntry->lines as $line) {
                    $line->description = $request->description;
                    if ($line->debit > 0) {
                        $line->debit = $transaction->amount;
                        $line->save();
                    } else {
                        $line->credit = $transaction->amount;
                        if ($transaction->type === 'income' && !$isOpeningBalance && $request->has('credit_account_id')) {
                            $oldAccountId = $line->account_id;
                            $newAccountId = $request->credit_account_id;
                            if ($oldAccountId != $newAccountId) {
                                $line->account_id = $newAccountId;
                                $line->save();
                                // Old account balance is derived live — no stored balance write needed.
                                continue;
                            }
                        }
                        $line->save();
                    }
                }
            }

            TransactionLog::create([
                'model_type' => get_class($transaction),
                'model_id'   => $transaction->id,
                'old_value'  => $oldState,
                'new_value'  => $account->only(['name', 'type', 'balance']),
                'edited_by'  => auth()->id(),
            ]);
        });

        return redirect()->route('accounts.show', $account)->with('success', 'Transaction updated successfully.');
    }

    public function destroyTransaction(Account $account, AccountTransaction $transaction)
    {
        if (!is_null($transaction->reference_type)) {
            return redirect()->route('accounts.show', $account)
                ->with('error', 'System-generated transactions cannot be deleted here. Delete them from the originating module.');
        }

        \DB::transaction(function () use ($account, $transaction) {
            $oldState = $account->only(['name', 'type', 'balance']);

            // If this is an Opening Balance transaction, reset account->opening_balance to 0
            $isOpeningBalance = strtolower($transaction->description) === 'opening balance'
                || strtolower($transaction->category ?? '') === 'opening_balance'
                || (strtolower($transaction->category ?? '') === 'deposit' && strtolower($transaction->description) === 'opening balance');
            if ($isOpeningBalance) {
                $account->opening_balance = 0.00;
                $account->save();
            }

            $sourceModule = $transaction->type === 'income' ? 'financial_account_deposit' : 'financial_account_withdrawal';
            $sourceId = $transaction->id;

            if ($isOpeningBalance) {
                $sourceModule = 'opening_balance';
                $sourceId = $account->id;
            } elseif ($transaction->category === 'transfer') {
                $sourceModule = 'financial_account_transfer';
                $sourceId = $transaction->type === 'income' ? $transaction->linked_transfer_tx_id : $transaction->id;
            }

            $journalEntry = \App\Models\ErpJournalEntry::where('source_module', $sourceModule)
                ->where('source_id', $sourceId)
                ->first();

            // Handle Transfer partner deletion and recalculation
            if ($transaction->category === 'transfer') {
                $partnerTx = null;
                if ($transaction->linked_transfer_tx_id) {
                    $partnerTx = \App\Models\AccountTransaction::find($transaction->linked_transfer_tx_id);
                } else {
                    $txCreatedAt = $transaction->created_at;
                    if (is_string($txCreatedAt)) {
                        $txCreatedAt = \Carbon\Carbon::parse($txCreatedAt);
                    }
                    $partnerTx = \App\Models\AccountTransaction::where('category', 'transfer')
                        ->where('account_id', $transaction->transfer_to_account_id)
                        ->where('transfer_to_account_id', $transaction->account_id)
                        ->where('amount', $transaction->amount)
                        ->where('created_at', '>=', $txCreatedAt->copy()->subSeconds(60))
                        ->where('created_at', '<=', $txCreatedAt->copy()->addSeconds(60))
                        ->first();
                }

                if ($partnerTx) {
                    $partnerAccount = Account::find($partnerTx->account_id);
                    $partnerTx->delete();
                    // Partner account balance is derived live — no stored balance write needed.
                }
            }

            $transaction->delete();

            if ($journalEntry) {
                foreach ($journalEntry->lines as $line) {
                    $line->delete();
                }
                $journalEntry->delete();
            }

            // Account balance is derived live — no stored balance write needed after delete.

            TransactionLog::create([
                'model_type' => get_class($transaction),
                'model_id'   => $transaction->id,
                'old_value'  => $oldState,
                'new_value'  => $account->only(['name', 'type', 'balance']),
                'edited_by'  => auth()->id(),
            ]);
        });

        return redirect()->route('accounts.show', $account)->with('success', 'Transaction deleted successfully.');
    }

    public function financialLogs()
    {
        $logs = TransactionLog::with('editor')->latest()->get();
        return view('accounts.logs', compact('logs'));
    }

    public function statement(Account $account, Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to   = $request->get('to', now()->endOfMonth()->toDateString());

        // Get all transactions up to $to, oldest first, to compute chronological running balance
        $allTransactions = $account->transactions()
            ->where('created_at', '<=', $to . ' 23:59:59')
            ->oldest()
            ->get();

        $hasOpeningTx = $allTransactions->contains(function ($tx) {
            return strtolower($tx->description) === 'opening balance' 
                || strtolower($tx->category) === 'opening_balance' 
                || (strtolower($tx->category) === 'deposit' && strtolower($tx->description) === 'opening balance');
        });

        $running = $hasOpeningTx ? 0.00 : (float) $account->opening_balance;

        foreach ($allTransactions as $tx) {
            if ($tx->type === 'income') {
                $running += (float) $tx->amount;
            } else {
                $running -= (float) $tx->amount;
            }
            $tx->running_balance = $running;
        }

        // Filter to only include transactions from $from date, and reverse to show latest first
        $filteredTransactions = $allTransactions->filter(function ($tx) use ($from) {
            return $tx->created_at >= $from . ' 00:00:00';
        })->reverse();

        return view('accounts.statement', [
            'account' => $account,
            'transactions' => $filteredTransactions,
            'from' => $from,
            'to' => $to
        ]);
    }

    public function showDeposit(Account $account)
    {
        $coaAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('code')
            ->get();
        return view('accounts.deposit', compact('account', 'coaAccounts'));
    }

    public function processDeposit(Account $account, Request $request)
    {
        $request->validate([
            'amount'            => 'required|numeric|min:0.01',
            'description'       => 'nullable|string',
            'category'          => 'nullable|string',
            'credit_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('is_coa_only', true),
            ],
        ], [
            'credit_account_id.exists' => 'The selected credit account is invalid or is not a Chart of Accounts (COA-only) account.',
        ]);

        $amount = $request->amount;

        \DB::transaction(function() use ($account, $amount, $request) {
            $oldState = $account->only(['name', 'type']);
            $tx = $account->transactions()->create([
                'type' => 'income',
                'amount' => $amount,
                'balance_after' => 0, // balance_after is a legacy snapshot; balance is derived live
                'category' => $request->category ?: 'deposit',
                'description' => $request->description ?: 'Deposit of $' . number_format($amount, 2),
                'created_by' => auth()->id(),
            ]);

            TransactionLog::create([
                'model_type' => get_class($account),
                'model_id' => $account->id,
                'old_value' => $oldState,
                'new_value' => $account->only(['name', 'type']),
                'edited_by' => auth()->id(),
            ]);

            // Post double-entry journal: Dr Cash/Bank, Cr credit_account_id
            $postingEngine = new \App\Services\FinancialPostingEngine();
            $incomeId = $request->credit_account_id;
            
            $lines = [
                [
                    'account_id' => $account->id,
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => $tx->description
                ],
                [
                    'account_id' => $incomeId,
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => $tx->description
                ]
            ];

            $postingEngine->post(
                date: now()->format('Y-m-d'),
                description: $tx->description,
                sourceModule: 'financial_account_deposit',
                sourceId: $tx->id,
                referenceNumber: "DEP-{$tx->id}",
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );
        });

        return redirect()->route('accounts.show', $account)->with('success', 'Amount deposited successfully.');
    }

    public function showWithdraw(Account $account)
    {
        $coaAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('code')
            ->get();
        return view('accounts.withdraw', compact('account', 'coaAccounts'));
    }

    public function processWithdraw(Account $account, Request $request)
    {
        $request->validate([
            'amount'           => 'required|numeric|min:0.01',
            'description'      => 'nullable|string',
            'category'         => 'nullable|string',
            'debit_account_id' => [
                'required',
                Rule::exists('accounts', 'id')->where('is_coa_only', true),
            ],
        ], [
            'debit_account_id.exists' => 'The selected debit account is invalid or is not a Chart of Accounts (COA-only) account.',
        ]);

        $amount = $request->amount;
        if ($account->balance < $amount) {
            return back()->withErrors(['amount' => 'Insufficient funds in this account.'])->withInput();
        }

        \DB::transaction(function() use ($account, $amount, $request) {
            $oldState = $account->only(['name', 'type']);
            $tx = $account->transactions()->create([
                'type' => 'expense',
                'amount' => $amount,
                'balance_after' => 0, // balance_after is a legacy snapshot; balance is derived live
                'category' => $request->category ?: 'withdrawal',
                'description' => $request->description ?: 'Withdrawal of $' . number_format($amount, 2),
                'created_by' => auth()->id(),
            ]);

            TransactionLog::create([
                'model_type' => get_class($account),
                'model_id' => $account->id,
                'old_value' => $oldState,
                'new_value' => $account->only(['name', 'type']),
                'edited_by' => auth()->id(),
            ]);

            // Post double-entry journal: Dr debit_account_id, Cr Cash/Bank
            $postingEngine = new \App\Services\FinancialPostingEngine();
            $expenseId = $request->debit_account_id;
            
            $lines = [
                [
                    'account_id' => $expenseId,
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => $tx->description
                ],
                [
                    'account_id' => $account->id,
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => $tx->description
                ]
            ];

            $postingEngine->post(
                date: now()->format('Y-m-d'),
                description: $tx->description,
                sourceModule: 'financial_account_withdrawal',
                sourceId: $tx->id,
                referenceNumber: "WTH-{$tx->id}",
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );
        });

        return redirect()->route('accounts.show', $account)->with('success', 'Amount withdrawn successfully.');
    }

    public function showTransfer()
    {
        $accounts = Account::where('is_active', true)->orWhereNull('is_active')->get();
        return view('accounts.transfer', compact('accounts'));
    }

    public function processTransfer(Request $request)
    {
        $request->validate([
            'from_account_id' => 'required|exists:accounts,id',
            'to_account_id'   => 'required|exists:accounts,id|different:from_account_id',
            'amount'          => 'required|numeric|min:0.01',
            'description'     => 'nullable|string',
        ]);

        $fromAcc = Account::findOrFail($request->from_account_id);
        $toAcc   = Account::findOrFail($request->to_account_id);
        $amount  = $request->amount;

        if ($fromAcc->balance < $amount) {
            return back()->withErrors(['amount' => 'Insufficient funds in the source account.'])->withInput();
        }

        \DB::transaction(function() use ($fromAcc, $toAcc, $amount, $request) {
            $desc = $request->description ?: 'Fund transfer';

            $oldFromState = $fromAcc->only(['name', 'type', 'balance']);
            $oldToState   = $toAcc->only(['name', 'type', 'balance']);

            // Outflow transaction
            $txFrom = $fromAcc->transactions()->create([
                'type' => 'expense',
                'amount' => $amount,
                'balance_after' => 0, // balance_after is a legacy snapshot; balance is derived live
                'transfer_to_account_id' => $toAcc->id,
                'category' => 'transfer',
                'description' => $desc . ' to ' . $toAcc->name,
                'created_by' => auth()->id(),
            ]);

            // Inflow transaction
            $txTo = $toAcc->transactions()->create([
                'type' => 'income',
                'amount' => $amount,
                'balance_after' => 0, // balance_after is a legacy snapshot; balance is derived live
                'transfer_to_account_id' => $fromAcc->id,
                'category' => 'transfer',
                'description' => $desc . ' from ' . $fromAcc->name,
                'created_by' => auth()->id(),
            ]);

            // Cross-link so each side can always find its partner
            $txFrom->update(['linked_transfer_tx_id' => $txTo->id]);
            $txTo->update(['linked_transfer_tx_id' => $txFrom->id]);

            $newFromState = [
                'name'    => $fromAcc->name,
                'type'    => $fromAcc->type,
                'balance' => $fromAcc->recalculateBalance(),
            ];
            $newToState = [
                'name'    => $toAcc->name,
                'type'    => $toAcc->type,
                'balance' => $toAcc->recalculateBalance(),
            ];

            TransactionLog::create([
                'model_type' => get_class($fromAcc),
                'model_id' => $fromAcc->id,
                'old_value' => $oldFromState,
                'new_value' => $newFromState,
                'edited_by' => auth()->id(),
            ]);

            TransactionLog::create([
                'model_type' => get_class($toAcc),
                'model_id' => $toAcc->id,
                'old_value' => $oldToState,
                'new_value' => $newToState,
                'edited_by' => auth()->id(),
            ]);

            // Post double-entry journal: Dr Destination Account, Cr Source Account
            $postingEngine = new \App\Services\FinancialPostingEngine();
            $lines = [
                [
                    'account_id' => $toAcc->id, // Debit Destination
                    'debit' => $amount,
                    'credit' => 0.00,
                    'description' => "Fund transfer: " . $txTo->description
                ],
                [
                    'account_id' => $fromAcc->id, // Credit Source
                    'debit' => 0.00,
                    'credit' => $amount,
                    'description' => "Fund transfer: " . $txFrom->description
                ]
            ];

            $postingEngine->post(
                date: now()->format('Y-m-d'),
                description: "Fund transfer from {$fromAcc->name} to {$toAcc->name}",
                sourceModule: 'financial_account_transfer',
                sourceId: $txFrom->id, // link to the source transaction
                referenceNumber: "TRF-{$txFrom->id}",
                lines: $lines,
                createdBy: auth()->id() ?? 1
            );
        });

        return redirect()->route('accounts.index')->with('success', 'Funds transferred successfully.');
    }
}
