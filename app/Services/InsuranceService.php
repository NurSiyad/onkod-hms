<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Patient;
use App\Models\PatientInsurance;
use App\Models\InsuranceProvider;
use App\Models\InsurancePlan;
use App\Models\InsuranceClaim;
use App\Models\InsuranceClaimRemittance;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ErpJournalEntry;
use App\Services\FinancialPostingEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InsuranceService
{
    protected FinancialPostingEngine $postingEngine;

    public function __construct()
    {
        $this->postingEngine = new FinancialPostingEngine();
    }

    /**
     * Calculate patient copay and insurer share based on policy coverage agreement.
     * Supports:
     * - Full coverage (100% insurer, 0% patient)
     * - Partial coverage (custom % insurer / % patient, plus fixed copay)
     * - Zero coverage (0% insurer, 100% patient)
     */
    public function calculateCoverage(PatientInsurance $policy, float $grossAmount): array
    {
        if (!$policy->isValidNow()) {
            return [
                'is_covered'           => false,
                'coverage_percent'     => 0.00,
                'patient_copay_amount' => $grossAmount,
                'insurer_claim_amount' => 0.00,
                'reason'               => 'Insurance policy is expired or inactive.',
            ];
        }

        $plan = $policy->plan;
        $coverageType = $plan->coverage_type ?? 'partial';

        if ($coverageType === 'zero') {
            return [
                'is_covered'           => false,
                'coverage_percent'     => 0.00,
                'patient_copay_amount' => $grossAmount,
                'insurer_claim_amount' => 0.00,
                'reason'               => 'Plan coverage type is zero-coverage.',
            ];
        }

        if ($coverageType === 'full') {
            $insurerShare = $grossAmount;
            $patientCopay = 0.00;
            $coveragePercent = 100.00;
        } else {
            // Partial coverage
            $coveragePercent = (float)($plan->default_coverage_percent ?? 80.00);
            $fixedCopay = (float)($plan->default_copay_amount ?? 0.00);

            $calculatedInsurer = round($grossAmount * ($coveragePercent / 100.00), 2);
            $insurerShare = max(0.00, $calculatedInsurer - $fixedCopay);
            $patientCopay = round($grossAmount - $insurerShare, 2);
        }

        // Check annual limit
        $remainingBenefit = $policy->remainingBenefit();
        if ($insurerShare > $remainingBenefit) {
            $excess = $insurerShare - $remainingBenefit;
            $insurerShare = $remainingBenefit;
            $patientCopay += $excess;
        }

        return [
            'is_covered'           => true,
            'coverage_percent'     => $coveragePercent,
            'patient_copay_amount' => round($patientCopay, 2),
            'insurer_claim_amount' => round($insurerShare, 2),
            'reason'               => 'Eligible for insurance coverage.',
        ];
    }

    /**
     * Submit an insurance claim for a bill.
     */
    public function submitClaim(Bill $bill, PatientInsurance $policy, float $insurerShare, float $patientCopay, ?string $notes = null): InsuranceClaim
    {
        return DB::transaction(function () use ($bill, $policy, $insurerShare, $patientCopay, $notes) {
            $claim = InsuranceClaim::create([
                'claim_number'          => InsuranceClaim::generateClaimNumber(),
                'bill_id'               => $bill->id,
                'pharmacy_sale_id'      => null,
                'insurance_provider_id' => $policy->insurance_provider_id,
                'patient_insurance_id'  => $policy->id,
                'total_bill_amount'     => (float)$bill->total,
                'patient_copay_amount'  => $patientCopay,
                'claim_amount'          => $insurerShare,
                'status'                => 'submitted',
                'submission_date'       => now()->toDateString(),
                'notes'                 => $notes,
                'created_by'            => auth()->id() ?? 1,
            ]);

            // Track utilized amount on policy
            $policy->increment('utilized_amount', $insurerShare);

            // Update bill with insurance references
            $bill->update([
                'is_insured'           => true,
                'patient_insurance_id' => $policy->id,
                'patient_copay'        => $patientCopay,
                'insurer_share'        => $insurerShare,
            ]);

            return $claim;
        });
    }

    /**
     * Adjudicate a submitted claim (Explanation of Benefits - EOB).
     * Distinguishes approved amount vs disallowed / disputed amounts.
     */
    public function adjudicateClaim(
        InsuranceClaim $claim,
        float $approvedAmount,
        float $disallowedAmount,
        bool $disputeDisallowed = false,
        ?string $notes = null
    ): void {
        DB::transaction(function () use ($claim, $approvedAmount, $disallowedAmount, $disputeDisallowed, $notes) {
            $lockedClaim = InsuranceClaim::where('id', $claim->id)->lockForUpdate()->firstOrFail();

            $totalAdjudicated = round($approvedAmount + $disallowedAmount, 2);
            if ($totalAdjudicated > (float)$lockedClaim->claim_amount) {
                throw ValidationException::withMessages([
                    'approved_amount' => "Total adjudicated sum (\$" . number_format($totalAdjudicated, 2) . ") cannot exceed original claim amount (\$" . number_format($lockedClaim->claim_amount, 2) . ").",
                ]);
            }

            $disputedAmount = $disputeDisallowed ? $disallowedAmount : 0.00;
            $finalDisallowed = $disputeDisallowed ? 0.00 : $disallowedAmount;

            $status = 'adjudicated';
            if ($disputeDisallowed && $disputedAmount > 0) {
                $status = 'disputed';
            } elseif ($approvedAmount < (float)$lockedClaim->claim_amount && $totalAdjudicated < (float)$lockedClaim->claim_amount) {
                $status = 'partially_adjudicated';
            }

            $lockedClaim->update([
                'adjudicated_amount' => $approvedAmount,
                'disallowed_amount'  => $finalDisallowed,
                'disputed_amount'    => $disputedAmount,
                'status'             => $status,
                'adjudication_date'  => now()->toDateString(),
                'notes'              => $notes ? ($lockedClaim->notes . "\nAdjudication Note: " . $notes) : $lockedClaim->notes,
            ]);
        });
    }

    /**
     * Resolve a disputed claim.
     */
    public function resolveDispute(
        InsuranceClaim $claim,
        float $recoveredAmount,
        float $transferToPatientAmount,
        float $writeOffAmount,
        ?string $notes = null
    ): void {
        DB::transaction(function () use ($claim, $recoveredAmount, $transferToPatientAmount, $writeOffAmount, $notes) {
            $lockedClaim = InsuranceClaim::where('id', $claim->id)->lockForUpdate()->firstOrFail();

            $totalResolution = round($recoveredAmount + $transferToPatientAmount + $writeOffAmount, 2);
            $disputedHeld = (float)$lockedClaim->disputed_amount;

            if ($totalResolution > $disputedHeld) {
                throw ValidationException::withMessages([
                    'recovered_amount' => "Resolution total (\$" . number_format($totalResolution, 2) . ") cannot exceed disputed amount (\$" . number_format($disputedHeld, 2) . ").",
                ]);
            }

            // 1. If transferred to patient, increase bill's patient share
            if ($transferToPatientAmount > 0 && $lockedClaim->bill_id) {
                $bill = $lockedClaim->bill;
                $bill->increment('patient_copay', $transferToPatientAmount);
                $bill->decrement('insurer_share', $transferToPatientAmount);
            }

            // 2. If written off, post bad debt journal entry (AMD-01)
            if ($writeOffAmount > 0) {
                $badDebtAccount = Account::withoutGlobalScope('payment_methods_only')
                    ->where('code', '512000')
                    ->value('id') ?? 40;
                $arAccount = Account::withoutGlobalScope('payment_methods_only')
                    ->where('code', '103000')
                    ->value('id') ?? 5;

                $this->postingEngine->post(
                    date: now()->format('Y-m-d'),
                    description: "Insurance Claim Bad Debt Write-Off – Claim {$lockedClaim->claim_number}",
                    sourceModule: 'insurance_bad_debt_writeoff',
                    sourceId: $lockedClaim->bill_id ?? $lockedClaim->id,
                    referenceNumber: "WRITEOFF-{$lockedClaim->claim_number}",
                    lines: [
                        [
                            'account_id'  => $badDebtAccount,
                            'debit'       => $writeOffAmount,
                            'credit'      => 0.00,
                            'description' => "Bad Debt Expense – Claim {$lockedClaim->claim_number}",
                        ],
                        [
                            'account_id'  => $arAccount,
                            'debit'       => 0.00,
                            'credit'      => $writeOffAmount,
                            'description' => "AR Reduction (Insurance Write-off) – Claim {$lockedClaim->claim_number}",
                        ],
                    ],
                    createdBy: auth()->id() ?? 1
                );
            }

            $lockedClaim->update([
                'adjudicated_amount'         => round((float)$lockedClaim->adjudicated_amount + $recoveredAmount, 2),
                'patient_transferred_amount' => round((float)$lockedClaim->patient_transferred_amount + $transferToPatientAmount, 2),
                'written_off_amount'         => round((float)$lockedClaim->written_off_amount + $writeOffAmount, 2),
                'disputed_amount'            => round($disputedHeld - $totalResolution, 2),
                'status'                     => ($disputedHeld - $totalResolution <= 0.00) ? 'adjudicated' : 'disputed',
                'notes'                      => $notes ? ($lockedClaim->notes . "\nDispute Resolution: " . $notes) : $lockedClaim->notes,
            ]);

            // Synchronize linked bill settlement status
            if ($lockedClaim->bill) {
                $lockedClaim->bill->recalculateSettlementStatus();
            }
        });
    }

    /**
     * Record actual insurance cash remittance received into bank account.
     * Posts double-entry: Dr Bank Account / Cr 103000 (Accounts Receivable).
     * Maintains strict separation between Patient Receivable and Insurer Receivable!
     */
    public function recordRemittance(
        InsuranceClaim $claim,
        float $remittedAmount,
        int $bankAccountId,
        string $referenceNumber,
        string $remittanceDate,
        ?string $notes = null
    ): InsuranceClaimRemittance {
        return DB::transaction(function () use ($claim, $remittedAmount, $bankAccountId, $referenceNumber, $remittanceDate, $notes) {
            $lockedClaim = InsuranceClaim::where('id', $claim->id)->lockForUpdate()->firstOrFail();

            $bankAccount = Account::withoutGlobalScope('payment_methods_only')
                ->where('id', $bankAccountId)
                ->lockForUpdate()
                ->first();

            if (!$bankAccount) {
                throw ValidationException::withMessages([
                    'bank_account_id' => 'The selected destination account does not exist.',
                ]);
            }

            if ($bankAccount->is_coa_only) {
                throw ValidationException::withMessages([
                    'bank_account_id' => "The selected account ({$bankAccount->name}) is a COA-only account and cannot accept remittance deposits.",
                ]);
            }

            if (!$bankAccount->isOperationalActive()) {
                $statusLabel = $bankAccount->status ?? ($bankAccount->is_active === false ? 'inactive' : 'unavailable');
                throw ValidationException::withMessages([
                    'bank_account_id' => "The selected destination account ({$bankAccount->name}) is {$statusLabel} and cannot accept remittance transactions.",
                ]);
            }

            // Verify remitted amount does not exceed outstanding insurer receivable
            $outstanding = $lockedClaim->outstanding_insurer_receivable;
            if ($remittedAmount > ($outstanding + 0.01)) {
                throw ValidationException::withMessages([
                    'remitted_amount' => "Remittance amount (\$" . number_format($remittedAmount, 2) . ") exceeds outstanding insurer receivable (\$" . number_format($outstanding, 2) . ").",
                ]);
            }

            // 1. Create remittance record
            $remittance = InsuranceClaimRemittance::create([
                'insurance_claim_id'   => $lockedClaim->id,
                'remittance_reference' => $referenceNumber,
                'remittance_date'      => $remittanceDate,
                'remitted_amount'      => $remittedAmount,
                'bank_account_id'      => $bankAccountId,
                'notes'                => $notes,
                'created_by'           => auth()->id() ?? 1,
            ]);

            // 2. Increment bank balance and record AccountTransaction
            $bankAccount->increment('balance', $remittedAmount);

            AccountTransaction::create([
                'account_id'     => $bankAccountId,
                'type'           => 'income',
                'amount'         => $remittedAmount,
                'reference_type' => InsuranceClaim::class,
                'reference_id'   => $lockedClaim->id,
                'description'    => "Insurance Remittance: Claim #{$lockedClaim->claim_number} ({$referenceNumber})",
                'created_by'     => auth()->id() ?? 1,
            ]);

            // 3. Post double-entry journal entry:
            // Dr Bank Account / Cr 103000 Accounts Receivable (Insurer subledger reduction)
            $arAccount = Account::withoutGlobalScope('payment_methods_only')
                ->where('code', '103000')
                ->value('id') ?? 5;

            $journalEntry = $this->postingEngine->post(
                date: $remittanceDate,
                description: "Insurance Cash Remittance – Claim {$lockedClaim->claim_number} (Ref: {$referenceNumber})",
                sourceModule: 'insurance_remittance',
                sourceId: $remittance->id,
                referenceNumber: $referenceNumber,
                lines: [
                    [
                        'account_id'  => $bankAccountId,
                        'debit'       => $remittedAmount,
                        'credit'      => 0.00,
                        'description' => "Cash Inflow from Insurer {$lockedClaim->provider->name}",
                    ],
                    [
                        'account_id'  => $arAccount,
                        'debit'       => 0.00,
                        'credit'      => $remittedAmount,
                        'description' => "Insurer AR Settlement – Claim {$lockedClaim->claim_number}",
                    ],
                ],
                createdBy: auth()->id() ?? 1
            );

            $remittance->update(['journal_entry_id' => $journalEntry->id]);

            // 4. Update claim totals and status
            $newRemitted = round((float)$lockedClaim->remitted_amount + $remittedAmount, 2);
            $newOutstanding = round((float)$lockedClaim->claim_amount - $newRemitted - (float)$lockedClaim->patient_transferred_amount - (float)$lockedClaim->written_off_amount, 2);

            $newStatus = ($newOutstanding <= 0.00) ? 'settled' : 'partially_remitted';

            $lockedClaim->update([
                'remitted_amount' => $newRemitted,
                'status'          => $newStatus,
            ]);

            // Synchronize linked bill settlement status (FIX 2)
            if ($lockedClaim->bill) {
                $lockedClaim->bill->recalculateSettlementStatus();
            }

            return $remittance;
        });
    }
}
