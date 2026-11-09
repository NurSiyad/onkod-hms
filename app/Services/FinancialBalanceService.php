<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\Bill;
use App\Models\Vendor;
use App\Models\Patient;
use App\Models\Expense;
use App\Models\PharmacySale;
use App\Models\Account;
use App\Exceptions\InsufficientFundsException;
use Illuminate\Support\Facades\DB;

/**
 * FinancialBalanceService
 *
 * Centralized service to calculate and retrieve common financial balances.
 * Acts as the single source of truth across all modules and dashboards.
 */
class FinancialBalanceService
{
    /**
     * Get Total Accounts Payable (AP) / Outstanding Liability.
     */
    public function getAccountsPayable(): float
    {
        return (float) PurchaseInvoice::getOutstandingPayables();
    }

    /**
     * Get Total Accounts Receivable (AR) / Outstanding Patient Balances.
     */
    public function getAccountsReceivable(): float
    {
        $pending = (float) Bill::where('payment_status', 'pending')->sum('total');
        $partial = (float) Bill::where('payment_status', 'partial')
            ->selectRaw('SUM(total - paid_amount) as bal')
            ->value('bal');
        return $pending + $partial;
    }

    /**
     * Get Outstanding Balance for a specific Vendor (or all vendors).
     */
    public function getVendorOutstandingBalance(?int $vendorId = null): float
    {
        if (is_null($vendorId)) {
            return $this->getAccountsPayable();
        }

        $outstanding = DB::table('purchase_invoices')
            ->where('vendor_id', $vendorId)
            ->where('status', 'approved')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as outstanding')
            ->value('outstanding');

        return (float) $outstanding;
    }

    /**
     * Get Outstanding Balance for a specific Customer/Patient.
     */
    public function getCustomerOutstandingBalance(?int $patientId = null): float
    {
        if (is_null($patientId)) {
            return $this->getAccountsReceivable();
        }

        $outstanding = DB::table('bills')
            ->where('patient_id', $patientId)
            ->whereIn('payment_status', ['pending', 'partial'])
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) as outstanding')
            ->value('outstanding');

        return (float) $outstanding;
    }

    /**
     * Get Bill/OPD/IPD Income.
     */
    public function getBillIncome(?string $from = null, ?string $to = null): float
    {
        $query = Bill::whereIn('payment_status', ['paid', 'partial']);

        if ($from && $to) {
            $query->whereBetween('updated_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
        }

        return (float) $query->sum('paid_amount');
    }

    /**
     * Get Pharmacy Sale Income.
     */
    public function getPharmacyIncome(?string $from = null, ?string $to = null): float
    {
        $query = PharmacySale::query();

        if ($from && $to) {
            $query->whereBetween('created_at', [$from . ' 00:00:00', $to . ' 23:59:59']);
        }

        return (float) $query->sum('total_amount');
    }

    /**
     * Get Total Income (Bill Income + Pharmacy Income).
     */
    public function getTotalIncome(?string $from = null, ?string $to = null): float
    {
        return $this->getBillIncome($from, $to) + $this->getPharmacyIncome($from, $to);
    }

    /**
     * Get Total Expenses.
     */
    public function getTotalExpenses(?string $from = null, ?string $to = null): float
    {
        $query = Expense::query();

        if ($from && $to) {
            $query->whereBetween('expense_date', [$from, $to]);
        }

        return (float) $query->sum('amount');
    }

    /**
     * Get Net Profit.
     */
    public function getNetProfit(?string $from = null, ?string $to = null): float
    {
        return $this->getTotalIncome($from, $to) - $this->getTotalExpenses($from, $to);
    }

    /**
     * Get Cash Balance.
     */
    public function getCashBalance(): float
    {
        return (float) Account::where('is_coa_only', false)
            ->where('type', 'asset')
            ->whereIn('account_type', ['cash', 'mobile_money'])
            ->sum('balance');
    }

    /**
     * Get Bank Balance.
     */
    public function getBankBalance(): float
    {
        return (float) Account::where('is_coa_only', false)
            ->where('type', 'asset')
            ->where('account_type', 'bank')
            ->sum('balance');
    }

    /**
     * Item 21: Assert that an account has sufficient available funds for a withdrawal.
     * Must be called within a database transaction.
     * Acquires a pessimistic row lock (FOR UPDATE) to serialize concurrent withdrawals.
     *
     * @param int $accountId
     * @param float $requiredAmount
     * @param float $allowanceAmount Any amount being simultaneously reversed/recredited
     * @return Account
     * @throws InsufficientFundsException
     */
    public static function assertSufficientFunds(int $accountId, float $requiredAmount, float $allowanceAmount = 0.0): Account
    {
        if ($requiredAmount <= 0) {
            $account = Account::withoutGlobalScopes()->find($accountId);
            if (!$account) {
                throw new \InvalidArgumentException("Account ID {$accountId} not found.");
            }
            return $account;
        }

        if (DB::transactionLevel() === 0) {
            throw new \RuntimeException("Balance validation must be executed within an active database transaction.");
        }

        // Acquire exclusive pessimistic row lock on the account
        $account = Account::withoutGlobalScopes()
            ->where('id', $accountId)
            ->lockForUpdate()
            ->first();

        if (!$account) {
            throw new \InvalidArgumentException("Account ID {$accountId} not found.");
        }

        // Authoritative live balance
        $currentBalance = (float) $account->recalculateBalance();
        $effectiveAvailable = $currentBalance + $allowanceAmount;

        // Tolerance for minor floating-point rounding (0.005)
        if (($effectiveAvailable + 0.005) < $requiredAmount) {
            $formattedAvailable = number_format($currentBalance, 2);
            $formattedRequired  = number_format($requiredAmount, 2);
            throw new InsufficientFundsException(
                "Insufficient balance in account '{$account->name}'. Available: \${$formattedAvailable}, Required: \${$formattedRequired}.",
                $accountId,
                $account->name,
                $currentBalance,
                $requiredAmount
            );
        }

        return $account;
    }

    /**
     * Item 21: Assert sufficient funds when editing an existing transaction that may change amount or account.
     * Acquires locks in ascending order to prevent deadlocks when two accounts are involved.
     *
     * @param int $newAccountId
     * @param float $newAmount
     * @param int|null $oldAccountId
     * @param float $oldAmount
     * @return Account
     * @throws InsufficientFundsException
     */
    public static function assertSufficientFundsForEdit(
        int $newAccountId,
        float $newAmount = 0.0,
        ?int $oldAccountId = null,
        float $oldAmount = 0.0,
        ?float $requiredAmount = null
    ): Account {
        if ($requiredAmount !== null) {
            $newAmount = $requiredAmount;
        }

        if (DB::transactionLevel() === 0) {
            throw new \RuntimeException("Balance validation must be executed within an active database transaction.");
        }

        // If same account: allowance is the old transaction amount being reversed
        if ($oldAccountId === $newAccountId && $oldAccountId !== null) {
            return self::assertSufficientFunds($newAccountId, $newAmount, $oldAmount);
        }

        // If accounts differ: lock both in ascending order to guarantee deadlock-free execution
        if ($oldAccountId !== null && $oldAccountId !== $newAccountId) {
            $accountIds = [$oldAccountId, $newAccountId];
            sort($accountIds, SORT_NUMERIC);
            foreach ($accountIds as $id) {
                Account::withoutGlobalScopes()->where('id', $id)->lockForUpdate()->first();
            }
            // For the new account, no allowance from old account applies
            return self::assertSufficientFunds($newAccountId, $newAmount, 0.0);
        }

        return self::assertSufficientFunds($newAccountId, $newAmount, 0.0);
    }
}
