<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Expense;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\TransactionLog;
use Carbon\Carbon;
use App\Services\FinancialBalanceService;
use Illuminate\Support\Facades\DB;

class ExpenseController extends Controller
{
    public function index()
    {
        $expenses = Expense::with(['user', 'account'])->latest('expense_date')->get();
        
        $stats = [
            'total_all' => Expense::sum('amount'),
            'this_month' => Expense::whereMonth('expense_date', Carbon::now()->month)
                                   ->whereYear('expense_date', Carbon::now()->year)
                                   ->sum('amount'),
            'today' => Expense::whereDate('expense_date', Carbon::today())->sum('amount'),
        ];

        return view('expenses.index', compact('expenses', 'stats'));
    }

    public function create()
    {
        $accounts = Account::selectableActive()->orderBy('name')->get();
        $coaAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->orderBy('code')
            ->get();
        return view('expenses.create', compact('accounts', 'coaAccounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'              => 'required|string|max:255',
            'amount'             => 'required|numeric|min:0',
            'expense_date'       => 'required|date',
            'account_id'         => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'expense_account_id' => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected expense account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'description'        => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request) {
                // Item 21: Validate sufficient funds on payment account with pessimistic row lock
                FinancialBalanceService::assertSufficientFunds((int)$request->account_id, (float)$request->amount);

                // Create expense
                $expense = Expense::create([
                    'title'              => $request->title,
                    'amount'             => $request->amount,
                    'expense_date'       => $request->expense_date,
                    'description'        => $request->description,
                    'account_id'         => $request->account_id,
                    'expense_account_id' => $request->expense_account_id,
                    'added_by'           => auth()->id(),
                ]);

                // Deduct from account balance
                $account = Account::findOrFail($request->account_id);
                $account->decrement('balance', $request->amount);

                // Create account transaction
                AccountTransaction::create([
                    'account_id'     => $request->account_id,
                    'type'           => 'expense',
                    'amount'         => $request->amount,
                    'reference_type' => Expense::class,
                    'reference_id'   => $expense->id,
                    'description'    => 'Expense: ' . $request->title,
                    'created_by'     => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to record expense: ' . $e->getMessage());
        }

        return redirect()->route('expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function edit(Expense $expense)
    {
        $accounts = Account::selectableActive()->orderBy('name')->get();
        $coaAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->selectableActive()
            ->orderBy('code')
            ->get();
        return view('expenses.edit', compact('expense', 'accounts', 'coaAccounts'));
    }

    public function update(Request $request, Expense $expense)
    {
        $request->validate([
            'title'              => 'required|string|max:255',
            'amount'             => 'required|numeric|min:0',
            'expense_date'       => 'required|date',
            'account_id'         => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected payment account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'expense_account_id' => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $acc = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if ($acc && !$acc->isOperationalActive()) {
                        $fail("The selected expense account is {$acc->status} and cannot be used.");
                    }
                },
            ],
            'description'        => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($request, $expense) {
                // Item 21: Validate sufficient funds on edit, accounting for reversal of old expense
                FinancialBalanceService::assertSufficientFundsForEdit(
                    newAccountId: (int)$request->account_id,
                    requiredAmount: (float)$request->amount,
                    oldAccountId: (int)$expense->account_id,
                    oldAmount: (float)$expense->amount
                );

                $oldValue = $expense->toArray();

                // Reverse old transaction balance change
                if ($expense->account_id) {
                    $oldAccount = Account::find($expense->account_id);
                    if ($oldAccount) {
                        $oldAccount->increment('balance', $expense->amount);
                    }
                }

                // Update expense attributes
                $expense->update([
                    'title'              => $request->title,
                    'amount'             => $request->amount,
                    'expense_date'       => $request->expense_date,
                    'description'        => $request->description,
                    'account_id'         => $request->account_id,
                    'expense_account_id' => $request->expense_account_id,
                ]);

                // Apply new transaction balance change
                $newAccount = Account::findOrFail($request->account_id);
                $newAccount->decrement('balance', $request->amount);

                // Update or create corresponding account transaction
                $transaction = AccountTransaction::where('reference_type', Expense::class)
                    ->where('reference_id', $expense->id)
                    ->first();

                if ($transaction) {
                    $transaction->update([
                        'account_id' => $request->account_id,
                        'amount'     => $request->amount,
                        'description'=> 'Expense: ' . $request->title,
                    ]);
                } else {
                    AccountTransaction::create([
                        'account_id'     => $request->account_id,
                        'type'           => 'expense',
                        'amount'         => $request->amount,
                        'reference_type' => Expense::class,
                        'reference_id'   => $expense->id,
                        'description'    => 'Expense: ' . $request->title,
                        'created_by'     => auth()->id(),
                    ]);
                }

                // Record edit in transaction_logs
                TransactionLog::create([
                    'model_type' => Expense::class,
                    'model_id'   => $expense->id,
                    'old_value'  => $oldValue,
                    'new_value'  => $expense->fresh()->toArray(),
                    'edited_by'  => auth()->id(),
                ]);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update expense: ' . $e->getMessage());
        }

        return redirect()->route('expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        DB::transaction(function () use ($expense) {
            // Reverse account balance change
            if ($expense->account_id) {
                $account = Account::find($expense->account_id);
                if ($account) {
                    $account->increment('balance', $expense->amount);
                }
            }

            // Delete associated account transactions
            AccountTransaction::where('reference_type', Expense::class)
                ->where('reference_id', $expense->id)
                ->delete();

            // Delete expense
            $expense->delete();
        });

        return redirect()->route('expenses.index')->with('success', 'Expense deleted successfully.');
    }

    public function show(Expense $expense)
    {
        return redirect()->route('expenses.edit', $expense);
    }
}
