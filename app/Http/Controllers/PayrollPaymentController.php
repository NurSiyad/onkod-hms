<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Payroll;
use App\Models\PayrollPayment;
use App\Models\Account;
use App\Http\Controllers\PayrollController;
use App\Services\FinancialBalanceService;
use Illuminate\Support\Facades\DB;

class PayrollPaymentController extends Controller
{
    public function edit(PayrollPayment $payment)
    {
        $payment->load(['payroll.staff', 'account', 'expenseAccount']);
        $payroll = $payment->payroll;

        // 1. Source Accounts (Cash / Bank / Payment Methods)
        $accounts = Account::where(function ($q) {
            $q->where('is_active', true)->orWhereNull('is_active');
        })->orderBy('name')->get();

        // Fallback: If no payment-methods-scoped accounts found, load cash/bank/mobile_money/asset accounts bypassing the scope
        if ($accounts->isEmpty()) {
            $accounts = Account::withoutGlobalScope('payment_methods_only')
                ->where(function ($q) {
                    $q->whereIn('account_type', ['cash', 'bank', 'mobile_money', 'asset'])
                      ->orWhereIn('type', ['cash', 'bank', 'mobile_money', 'asset']);
                })
                ->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                })
                ->orderBy('name')
                ->get();
        }

        // Fallback 2: If still empty, load all active accounts
        if ($accounts->isEmpty()) {
            $accounts = Account::withoutGlobalScope('payment_methods_only')
                ->where(function ($q) {
                    $q->where('is_active', true)->orWhereNull('is_active');
                })
                ->orderBy('name')
                ->get();
        }

        // 2. Expense Accounts: bypass payment_methods_only global scope so COA expense accounts (is_coa_only = true) are included
        $expenseAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where(function ($q) {
                $q->where('account_type', 'expense')
                  ->orWhere('type', 'expense');
            })
            ->where(function ($q) {
                $q->where('is_active', true)->orWhereNull('is_active');
            })
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        // Calculate max allowed amount for edit: (payroll net salary - sum of OTHER payments for this payroll)
        $otherPaymentsSum = (float) PayrollPayment::where('payroll_id', $payroll->id)
            ->where('id', '!=', $payment->id)
            ->sum('payment_amount');

        $maxAllowed = max(0.01, (float)$payroll->net_salary - $otherPaymentsSum);

        return view('hrm.payroll.payment_edit', compact('payment', 'payroll', 'accounts', 'expenseAccounts', 'maxAllowed'));
    }

    public function update(Request $request, PayrollPayment $payment)
    {
        $payroll = $payment->payroll;

        $otherPaymentsSum = (float) PayrollPayment::where('payroll_id', $payroll->id)
            ->where('id', '!=', $payment->id)
            ->sum('payment_amount');

        $maxAllowed = max(0.01, (float)$payroll->net_salary - $otherPaymentsSum);

        $request->validate([
            'payment_date'       => 'required|date',
            'payment_method'     => 'required|string',
            'account_id'         => 'required|exists:accounts,id',
            'expense_account_id' => 'required|exists:accounts,id',
            'payment_amount'     => ['required', 'numeric', 'min:0.01', 'max:' . $maxAllowed],
            'pv_serial_number'   => 'nullable|string|max:100|unique:payroll_payments,pv_serial_number,' . $payment->id,
            'notes'              => 'nullable|string',
        ]);

        $newAmount = (float) $request->payment_amount;

        try {
            DB::transaction(function () use ($request, $payment, $payroll, $newAmount, $otherPaymentsSum) {
                // Item 21: Validate sufficient funds with pessimistic row lock, accounting for old payment
                FinancialBalanceService::assertSufficientFundsForEdit(
                    newAccountId: (int)$request->account_id,
                    requiredAmount: $newAmount,
                    oldAccountId: (int)$payment->account_id,
                    oldAmount: (float)$payment->payment_amount
                );

                $newRemaining = max(0, (float)$payroll->net_salary - ($otherPaymentsSum + $newAmount));
                $pvSerialNumber = !empty(trim($request->pv_serial_number ?? '')) ? trim($request->pv_serial_number) : null;

                $payment->update([
                    'payment_date'       => $request->payment_date,
                    'payment_method'     => $request->payment_method,
                    'account_id'         => $request->account_id,
                    'expense_account_id' => $request->expense_account_id,
                    'payment_amount'     => $newAmount,
                    'remaining_balance'  => $newRemaining,
                    'notes'              => $request->notes,
                    'pv_serial_number'   => $pvSerialNumber,
                ]);

                // Re-sync payroll totals & accounting
                PayrollController::reSyncPayrollPaymentState($payroll);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('payroll.show', $payroll)
            ->with('success', 'Payment transaction updated and accounting records synchronized successfully.');
    }

    public function destroy(PayrollPayment $payment)
    {
        $payroll = $payment->payroll;

        try {
            DB::transaction(function () use ($payment, $payroll) {
                $payment->delete();

                // Re-sync payroll totals & accounting after deletion
                PayrollController::reSyncPayrollPaymentState($payroll);
            });
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete payroll payment transaction: ' . $e->getMessage());
        }

        return redirect()->route('payroll.show', $payroll)
            ->with('success', 'Payment transaction safely deleted and accounting records reversed.');
    }
}
