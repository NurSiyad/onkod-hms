<?php

namespace App\Services;

use App\Models\FixedAsset;
use App\Models\FixedAssetDepreciation;
use App\Models\FixedAssetDisposal;
use App\Models\FixedAssetAssignment;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpAccountingPeriod;
use Illuminate\Support\Facades\DB;
use Exception;

class AssetService
{
    protected FinancialPostingEngine $postingEngine;

    public function __construct(FinancialPostingEngine $postingEngine)
    {
        $this->postingEngine = $postingEngine;
    }

    /**
     * Calculate straight-line depreciation amounts for an asset.
     */
    public function calculateDepreciation(FixedAsset $asset): array
    {
        if (isset($asset->is_depreciable) && !$asset->is_depreciable) {
            return [
                'depreciable_amount'   => 0.0,
                'annual_depreciation'  => 0.0,
                'monthly_depreciation' => 0.0,
                'accumulated'          => 0.0,
                'book_value'           => (float) $asset->purchase_cost,
                'years_elapsed'        => 0,
            ];
        }

        $depreciableAmount = max(0, $asset->purchase_cost - $asset->salvage_value);
        $annualAmount   = $asset->useful_life > 0 ? round($depreciableAmount / $asset->useful_life, 2) : 0.0;
        $monthlyAmount  = round($annualAmount / 12, 2);
        $accumulated    = $asset->accumulated_depreciation;
        $bookValue      = max(0, $asset->purchase_cost - $accumulated);
        $yearsElapsed   = $asset->purchase_date ? $asset->purchase_date->diffInYears(now()) : 0;

        return [
            'depreciable_amount'  => $depreciableAmount,
            'annual_depreciation' => $annualAmount,
            'monthly_depreciation'=> $monthlyAmount,
            'accumulated'         => $accumulated,
            'book_value'          => $bookValue,
            'years_elapsed'       => $yearsElapsed,
        ];
    }

    /**
     * Post monthly depreciation for a single asset to the General Ledger.
     * Checks if depreciation has already been posted for this period.
     */
    public function postMonthlyDepreciation(FixedAsset $asset, string $date): FixedAssetDepreciation
    {
        if (isset($asset->is_depreciable) && !$asset->is_depreciable) {
            throw new Exception("Asset [{$asset->asset_number}] is configured as non-depreciable.");
        }

        // Check if asset is disposed or already fully deprecated
        if (in_array($asset->status, ['disposed', 'retired'])) {
            throw new Exception("Cannot post depreciation for a {$asset->status} asset.");
        }

        // Determine period
        $period = ErpAccountingPeriod::where('start_date', '<=', $date)
            ->where('end_date', '>=', $date)
            ->first();

        if (!$period) {
            throw new Exception("No open accounting period found for date: {$date}");
        }

        // Check duplicate posting for same period
        $existing = FixedAssetDepreciation::where('fixed_asset_id', $asset->id)
            ->where('period_id', $period->id)
            ->first();

        if ($existing) {
            throw new Exception("Depreciation for asset [{$asset->asset_number}] has already been posted for this period.");
        }

        // Calculate monthly amount
        $info = $this->calculateDepreciation($asset);
        $amount = $info['monthly_depreciation'];

        // Check: don't over-depreciate
        $remainingBookValue = $info['book_value'];
        if ($remainingBookValue <= 0 || $amount <= 0) {
            throw new Exception("Asset [{$asset->asset_number}] is fully deprecated. No depreciation to post.");
        }

        $amount = min($amount, $remainingBookValue);

        // Load category accounts
        $category = $asset->category;
        if (!$category) {
            throw new Exception("Asset category not found. Cannot determine accounting accounts.");
        }

        return DB::transaction(function () use ($asset, $category, $period, $date, $amount) {
            // Post to GL via FinancialPostingEngine
            $journalEntry = $this->postingEngine->post(
                date: $date,
                description: "Monthly Depreciation - {$asset->name} ({$asset->asset_number})",
                sourceModule: 'fixed_assets',
                sourceId: $asset->id,
                referenceNumber: $asset->asset_number,
                lines: [
                    [
                        'account_id'  => $category->depreciation_expense_account_id,
                        'debit'       => $amount,
                        'credit'      => 0,
                        'description' => "Depreciation Expense – {$asset->name}",
                    ],
                    [
                        'account_id'  => $category->accum_depreciation_account_id,
                        'debit'       => 0,
                        'credit'      => $amount,
                        'description' => "Accumulated Depreciation – {$asset->name}",
                    ],
                ],
                createdBy: auth()->id(),
            );

            // Log depreciation run
            $depreciation = FixedAssetDepreciation::create([
                'fixed_asset_id'    => $asset->id,
                'period_id'         => $period->id,
                'depreciation_date' => $date,
                'amount'            => $amount,
                'journal_entry_id'  => $journalEntry->id,
                'created_by'        => auth()->id(),
            ]);

            // Update asset current_value
            $asset->update(['current_value' => $asset->book_value - $amount]);

            // Refresh Current Balances across all affected COA accounts
            Account::recalculateAllBalances();

            return $depreciation;
        });
    }

    /**
     * Dispose an asset (sale, scrap, donation, write_off) and post GL entries.
     */
    public function disposeAsset(FixedAsset $asset, array $data): FixedAssetDisposal
    {
        if (in_array($asset->status, ['disposed'])) {
            throw new Exception("Asset is already disposed.");
        }

        $category = $asset->category;
        if (!$category) {
            throw new Exception("Asset category not found. Cannot determine accounting accounts.");
        }

        // Retrieve gain/loss account
        $gainLossAccount = Account::withoutGlobalScopes()->where('code', '507000')->first();
        if (!$gainLossAccount) {
            throw new Exception("Gain/Loss on Disposal account (507000) not found. Please check your Chart of Accounts.");
        }

        $proceeds       = (float) ($data['proceeds'] ?? 0);
        $accumulated    = $asset->accumulated_depreciation;
        $purchaseCost   = (float) $asset->purchase_cost;
        $nbv            = max(0, $purchaseCost - $accumulated);
        $gainLoss       = $proceeds - $nbv;

        $date           = $data['disposal_date'];

        return DB::transaction(function () use ($asset, $category, $data, $proceeds, $accumulated, $purchaseCost, $nbv, $gainLoss, $gainLossAccount, $date) {

            // Build journal lines
            $lines = [];

            // 1. Remove accumulated depreciation (debit contra-asset)
            if ($accumulated > 0) {
                $lines[] = [
                    'account_id'  => $category->accum_depreciation_account_id,
                    'debit'       => $accumulated,
                    'credit'      => 0,
                    'description' => "Clear Accumulated Depreciation – {$asset->name}",
                ];
            }

            // 2. If sale, debit cash/bank proceeds
            if ($proceeds > 0) {
                $paymentAccountId = $data['payment_account_id'] ?? null;
                if (!$paymentAccountId) {
                    throw new Exception("A payment account must be selected for sale proceeds.");
                }
                $lines[] = [
                    'account_id'  => $paymentAccountId,
                    'debit'       => $proceeds,
                    'credit'      => 0,
                    'description' => "Sale Proceeds – {$asset->name}",
                ];
            }

            // 3. Record gain/loss
            if (abs($gainLoss) > 0.001) {
                if ($gainLoss < 0) {
                    // Loss → debit the P&L account
                    $lines[] = [
                        'account_id'  => $gainLossAccount->id,
                        'debit'       => abs($gainLoss),
                        'credit'      => 0,
                        'description' => "Loss on Disposal – {$asset->name}",
                    ];
                } else {
                    // Gain → credit the P&L account
                    $lines[] = [
                        'account_id'  => $gainLossAccount->id,
                        'debit'       => 0,
                        'credit'      => $gainLoss,
                        'description' => "Gain on Disposal – {$asset->name}",
                    ];
                }
            }

            // 4. Credit the asset cost account (remove asset from books)
            $lines[] = [
                'account_id'  => $category->asset_account_id,
                'debit'       => 0,
                'credit'      => $purchaseCost,
                'description' => "Remove Asset – {$asset->name}",
            ];

            // Post to GL
            $journalEntry = $this->postingEngine->post(
                date: $date,
                description: "Asset Disposal ({$data['disposal_method']}) – {$asset->name} ({$asset->asset_number})",
                sourceModule: 'fixed_assets_disposal',
                sourceId: $asset->id,
                referenceNumber: $asset->asset_number,
                lines: $lines,
                createdBy: auth()->id(),
            );

            // Create disposal record
            $disposal = FixedAssetDisposal::create([
                'fixed_asset_id'    => $asset->id,
                'disposal_method'   => $data['disposal_method'],
                'disposal_date'     => $date,
                'proceeds'          => $proceeds,
                'net_book_value'    => $nbv,
                'gain_loss'         => $gainLoss,
                'payment_account_id'=> $data['payment_account_id'] ?? null,
                'journal_entry_id'  => $journalEntry->id,
                'notes'             => $data['notes'] ?? null,
                'approved_by'       => auth()->id(),
            ]);

            // Synchronize Financial Account transaction when proceeds > 0
            if ($proceeds > 0 && !empty($data['payment_account_id'])) {
                $paymentAcc = Account::withoutGlobalScopes()->find($data['payment_account_id']);
                if ($paymentAcc) {
                    AccountTransaction::create([
                        'account_id'     => $paymentAcc->id,
                        'type'           => 'income',
                        'amount'         => $proceeds,
                        'category'       => 'deposit',
                        'description'    => "Sale Proceeds – {$asset->name} ({$asset->asset_number})",
                        'reference_type' => FixedAssetDisposal::class,
                        'reference_id'   => $disposal->id,
                        'created_by'     => auth()->id() ?? \App\Models\User::first()?->id,
                    ]);
                }
            }

            // Mark asset as disposed
            $asset->update([
                'status'        => 'disposed',
                'current_value' => 0,
            ]);

            // Refresh Current Balances across all affected COA accounts
            Account::recalculateAllBalances();

            return $disposal;
        });
    }

    /**
     * Assign an asset to a target entity and update the asset's current assignment.
     */
    public function assignAsset(FixedAsset $asset, array $data): FixedAssetAssignment
    {
        return DB::transaction(function () use ($asset, $data) {
            // Close any existing open assignment
            FixedAssetAssignment::where('fixed_asset_id', $asset->id)
                ->whereNull('returned_date')
                ->update(['returned_date' => $data['assigned_date']]);

            $assignment = FixedAssetAssignment::create([
                'fixed_asset_id'    => $asset->id,
                'assigned_to'       => $data['assigned_to'],
                'assigned_id'       => $data['assigned_id'] ?? null,
                'assigned_location' => $data['assigned_location'] ?? null,
                'assigned_date'     => $data['assigned_date'],
                'assigned_by'       => auth()->id(),
                'notes'             => $data['notes'] ?? null,
            ]);

            // Update the asset's current assignment snapshot
            $asset->update([
                'assigned_to'       => $data['assigned_to'],
                'assigned_id'       => $data['assigned_id'] ?? null,
                'assigned_location' => $data['assigned_location'] ?? null,
                'status'            => 'in_use',
            ]);

            return $assignment;
        });
    }
}
