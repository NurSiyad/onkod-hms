<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpAccountGroup;
use App\Models\ErpJournalEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpCoaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        // Fetch accounts bypassing the global scope to retrieve the full Chart of Accounts
        $accounts = Account::withoutGlobalScope('payment_methods_only')
            ->with(['parent', 'group'])
            ->orderBy('code')
            ->get();

        return view('erp.coa.index', compact('accounts'));
    }

    public function create()
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $groups = ErpAccountGroup::orderBy('name')->get();
        $parentAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->orderBy('code')
            ->get();

        return view('erp.coa.create', compact('groups', 'parentAccounts'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'code'            => 'required|string|unique:accounts,code',
            'name'            => 'required|string|max:255',
            'group_id'        => 'required|exists:erp_account_groups,id',
            'parent_id'       => 'nullable|exists:accounts,id',
            'account_type'    => 'nullable|string|in:cash,bank,mobile_money,income,expense,receivable,payable,inventory,fixed_asset,accum_depreciation,equity,revenue,prepaid',
            'opening_balance' => 'required|numeric|min:0',
            'status'          => 'required|in:active,inactive,locked',
            'is_coa_only'     => 'required|boolean',
            'description'     => 'nullable|string'
        ]);

        $group      = ErpAccountGroup::findOrFail($request->group_id);
        $openingVal = (float) $request->opening_balance;
        $isCOAOnly  = (bool) $request->is_coa_only;

        $account          = new Account($request->all());
        $account->type    = $group->type;
        $account->balance = $openingVal;

        // Resolve account_type ensuring a valid non-null DB enum value
        $account->account_type = $this->resolveAccountType($group, null, $request->input('account_type'));

        DB::transaction(function () use ($account, $openingVal, $isCOAOnly) {
            $account->save();

            if ($openingVal > 0) {
                // Always post the double-entry opening balance journal entry
                $this->syncOpeningBalanceJournal($account, $openingVal);

                // For non-COA-only (legacy financial) accounts, also create
                // the AccountTransaction ledger entry that the accounts module
                // uses to display the transaction history and calculate balance.
                if (!$isCOAOnly) {
                    $account->transactions()->create([
                        'type'         => 'income',
                        'amount'       => $openingVal,
                        'balance_after' => $openingVal,
                        'category'     => 'deposit',
                        'description'  => 'Opening Balance',
                        'created_by'   => auth()->id() ?? 1,
                    ]);


                }
            }
        });

        return redirect()->route('erp.coa.index')->with('success', 'Chart of Accounts entry created successfully.');
    }

    public function edit($id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $account = Account::withoutGlobalScope('payment_methods_only')->findOrFail($id);
        $groups = ErpAccountGroup::orderBy('name')->get();
        
        $parentAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('id', '!=', $id)
            ->orderBy('code')
            ->get();

        return view('erp.coa.edit', compact('account', 'groups', 'parentAccounts'));
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $account = Account::withoutGlobalScope('payment_methods_only')->findOrFail($id);

        $request->validate([
            'code'            => 'required|string|unique:accounts,code,' . $id,
            'name'            => 'required|string|max:255',
            'group_id'        => 'required|exists:erp_account_groups,id',
            'parent_id'       => 'nullable|exists:accounts,id|different:id',
            'account_type'    => 'nullable|string|in:cash,bank,mobile_money,income,expense,receivable,payable,inventory,fixed_asset,accum_depreciation,equity,revenue,prepaid',
            'opening_balance' => 'required|numeric|min:0',
            'status'          => 'required|in:active,inactive,locked',
            'is_coa_only'     => 'required|boolean',
            'description'     => 'nullable|string'
        ]);

        $group      = ErpAccountGroup::findOrFail($request->group_id);
        $oldOpening = (float) $account->opening_balance;
        $newOpening = (float) $request->opening_balance;
        $isCOAOnly  = (bool) $request->is_coa_only;

        // Capture existing account_type BEFORE fill() which may overwrite it with null
        $existingAccountType = $account->account_type;

        $account->fill($request->all());
        $account->type = $group->type;

        // Resolve account_type ensuring it is never null (DB enum is NOT NULL):
        // Priority: 1) explicit form submission, 2) existing DB value, 3) group-inferred default
        $submittedType = $request->input('account_type');
        if (!empty($submittedType)) {
            $account->account_type = $submittedType;
        } elseif (!empty($existingAccountType)) {
            $account->account_type = $existingAccountType;
        } else {
            $account->account_type = $this->resolveAccountType($group, null, null);
        }

        DB::transaction(function () use ($account, $oldOpening, $newOpening, $isCOAOnly) {
            // Sync double-entry journal entry when opening balance changes
            if ($oldOpening !== $newOpening) {
                $this->syncOpeningBalanceJournal($account, $newOpening);
            }

            // For non-COA-only accounts, sync the AccountTransaction ledger record
            if (!$isCOAOnly) {
                $obTx = $account->transactions()
                    ->where(function ($q) {
                        $q->where('description', 'Opening Balance')
                          ->orWhere('category', 'opening_balance')
                          ->orWhere(function ($sub) {
                              $sub->where('category', 'deposit')
                                  ->where('description', 'Opening Balance');
                          });
                    })
                    ->first();

                if ($newOpening > 0) {
                    if ($obTx) {
                        // Update existing opening balance transaction
                        $obTx->amount       = $newOpening;
                        $obTx->balance_after = $newOpening;
                        $obTx->save();
                    } else {
                        // Create a new opening balance transaction
                        $account->transactions()->create([
                            'type'         => 'income',
                            'amount'       => $newOpening,
                            'balance_after' => $newOpening,
                            'category'     => 'deposit',
                            'description'  => 'Opening Balance',
                            'created_by'   => auth()->id() ?? 1,
                        ]);
                    }
                } else {
                    // Opening balance removed: delete the transaction
                    if ($obTx) {
                        $obTx->delete();
                    }
                }

            }


        });

        return redirect()->route('erp.coa.index')->with('success', 'Account details updated successfully.');
    }

    public function show($id)
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $account = Account::withoutGlobalScope('payment_methods_only')
            ->with(['parent', 'group'])
            ->findOrFail($id);

        $journalLines = \App\Models\ErpJournalLine::where('account_id', $account->id)
            ->with('entry')
            ->get()
            ->sortBy(function($line) {
                $dateStr = $line->entry && $line->entry->entry_date ? $line->entry->entry_date->toDateString() : '';
                return $dateStr . ' ' . $line->created_at;
            });

        return view('erp.coa.show', compact('account', 'journalLines'));
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('erp.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $account = Account::withoutGlobalScope('payment_methods_only')->findOrFail($id);

        // Check if has children (sub-accounts)
        $hasChildren = Account::withoutGlobalScope('payment_methods_only')
            ->where('parent_id', $account->id)
            ->exists();

        if ($hasChildren) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account with sub-accounts.');
        }

        // Comprehensive financial dependency checks — transactions must NEVER be deleted to permit deletion
        if ($account->transactions()->exists() || \Illuminate\Support\Facades\DB::table('account_transactions')->where('account_id', $account->id)->orWhere('transfer_to_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because related transactions exist.');
        }

        if (\App\Models\ErpJournalLine::where('account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because it is referenced in ERP journal entries.');
        }

        if (\Illuminate\Support\Facades\DB::table('bills')->where('account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because patient billing records reference it.');
        }

        if (\Illuminate\Support\Facades\DB::table('expenses')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because expense records reference it.');
        }

        if (\Illuminate\Support\Facades\DB::table('pharmacy_sales')->where('account_id', $account->id)->orWhere('discount_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because pharmacy sales reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('pharmacy_returns') && \Illuminate\Support\Facades\DB::table('pharmacy_returns')->where('refund_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because pharmacy returns reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('purchase_invoices') && \Illuminate\Support\Facades\DB::table('purchase_invoices')->where('account_id', $account->id)->orWhere('discount_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because purchase invoices reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('vendor_payments') && \Illuminate\Support\Facades\DB::table('vendor_payments')->where('account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because vendor payments reference it.');
        }

        if (\Illuminate\Support\Facades\DB::table('payrolls')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists()
            || (\Illuminate\Support\Facades\Schema::hasTable('payroll_payments') && \Illuminate\Support\Facades\DB::table('payroll_payments')->where('account_id', $account->id)->orWhere('expense_account_id', $account->id)->exists())) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because payroll payment records reference it.');
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('salary_advances') && \Illuminate\Support\Facades\DB::table('salary_advances')->where('account_id', $account->id)->orWhere('advance_account_id', $account->id)->exists()) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because salary advance records reference it.');
        }

        if ((\Illuminate\Support\Facades\Schema::hasTable('fixed_assets') && \Illuminate\Support\Facades\DB::table('fixed_assets')->where('payment_account_id', $account->id)->exists())
            || (\Illuminate\Support\Facades\Schema::hasTable('fixed_asset_categories') && \Illuminate\Support\Facades\DB::table('fixed_asset_categories')->where('asset_account_id', $account->id)
                ->orWhere('accum_depreciation_account_id', $account->id)
                ->orWhere('depreciation_expense_account_id', $account->id)
                ->orWhere('payment_account_id', $account->id)->exists())) {
            return redirect()->route('erp.coa.index')->with('error', 'Cannot delete account because it is configured as a control account in asset categories or fixed assets.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($account) {
            $account->delete();
        });

        return redirect()->route('erp.coa.index')->with('success', 'Account deleted successfully.');
    }

    /**
     * Resolve account_type based on explicit input, existing account value, or account group.
     * Guaranteed to return a valid non-null enum string matching the accounts DB schema.
     */
    private function resolveAccountType(ErpAccountGroup $group, ?Account $account = null, ?string $submittedAccountType = null): string
    {
        // 1. If explicit submitted account_type is provided and valid, use it
        if (!empty($submittedAccountType)) {
            return $submittedAccountType;
        }

        // 2. If editing an existing account that already has an account_type set, preserve it
        if ($account && !empty($account->account_type)) {
            return $account->account_type;
        }

        // 3. Otherwise infer from group name / group type to ensure a valid non-null enum value
        $groupName = strtolower($group->name);
        $groupType = strtolower($group->type);

        if (str_contains($groupName, 'cash') || $group->id === 1) {
            return 'cash';
        }
        if (str_contains($groupName, 'bank') || $group->id === 2) {
            return 'bank';
        }
        if (str_contains($groupName, 'receivable')) {
            return 'receivable';
        }
        if (str_contains($groupName, 'payable')) {
            return 'payable';
        }
        if (str_contains($groupName, 'inventory')) {
            return 'inventory';
        }

        return match ($groupType) {
            'expense'           => 'expense',
            'income', 'revenue' => 'income',
            'liability'         => 'payable',
            'equity'            => 'equity',
            'asset'             => 'fixed_asset',
            default             => 'expense',
        };
    }

    /**
     * Delete any opening balance journal entries for the given account.
     */
    private function deleteOpeningBalanceJournal(int $accountId): void
    {
        ErpJournalEntry::deleteSourceEntries('opening_balance', $accountId);
    }

    /**
     * Sync the opening balance journal entry after an opening_balance change.
     * Deletes the old entry and re-posts a fresh one if newOpening > 0.
     */
    private function syncOpeningBalanceJournal(Account $account, float $newOpening): void
    {
        // 1. Remove the old opening balance journal entry
        $this->deleteOpeningBalanceJournal($account->id);

        // 2. Re-post if the new opening balance is positive
        if ($newOpening > 0) {
            $offsetAccount = Account::withoutGlobalScope('payment_methods_only')
                ->where('code', '302000')
                ->first();
            $offsetId = $offsetAccount ? $offsetAccount->id : null;

            if (!$offsetId) {
                // Cannot post without a valid offset account; skip silently
                return;
            }

            $isDebitIncrease = in_array(strtolower($account->type), ['asset', 'expense']);

            $lines = [
                [
                    'account_id'  => $account->id,
                    'debit'       => $isDebitIncrease ? $newOpening : 0.00,
                    'credit'      => $isDebitIncrease ? 0.00 : $newOpening,
                    'description' => "Opening Balance – {$account->name}",
                ],
                [
                    'account_id'  => $offsetId,
                    'debit'       => $isDebitIncrease ? 0.00 : $newOpening,
                    'credit'      => $isDebitIncrease ? $newOpening : 0.00,
                    'description' => "Opening Balance Offset – {$account->name}",
                ],
            ];

            $postingEngine = new \App\Services\FinancialPostingEngine();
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
    }
}
