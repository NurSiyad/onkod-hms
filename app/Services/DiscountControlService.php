<?php

namespace App\Services;

use App\Models\User;
use App\Models\Role;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\DiscountRoleLimit;
use App\Models\DiscountRequest;
use App\Models\Account;
use App\Models\ErpJournalEntry;
use App\Models\AccountTransaction;
use App\Services\FinancialPostingEngine;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DiscountControlService
{
    protected FinancialPostingEngine $postingEngine;

    public function __construct()
    {
        $this->postingEngine = new FinancialPostingEngine();
    }

    /**
     * Determine if a requested discount requires manager/admin approval.
     */
    public function requiresApproval(User $user, float $discountAmount, float $totalBeforeDiscount): bool
    {
        // 1. Root admin and super admin have high authority, but strict four-eyes applies:
        // They still operate within system limits if configured, or can approve subordinate requests.
        $limit = $this->getUserLimit($user);

        if (!$limit) {
            // If no limit configured for this user or role:
            // High roles (root_admin, super_admin) default to self-contained authority up to system cap
            if ($user->isRootAdmin() || $user->role === 'super_admin') {
                return false;
            }
            // Standard staff with no limit configured cannot grant discounts without approval
            return true;
        }

        $percent = $totalBeforeDiscount > 0 ? round(($discountAmount / $totalBeforeDiscount) * 100, 2) : 0;

        // Check percentage limit — percentage is the sole authorization ceiling (MD-03 / MD-04 / Requirement 3)
        if ($limit->max_discount_percent !== null && $percent > (float)$limit->max_discount_percent) {
            return true;
        }

        return false;
    }

    /**
     * Get effective limit for a user (individual user limit overrides role limit).
     */
    public function getUserLimit(User $user): ?DiscountRoleLimit
    {
        // 1. Check user-specific limit
        $userLimit = DiscountRoleLimit::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        if ($userLimit) {
            return $userLimit;
        }

        // 2. Check role limit
        $role = Role::where('slug', $user->role)->first();
        if ($role) {
            $roleLimit = DiscountRoleLimit::where('role_id', $role->id)
                ->where('is_active', true)
                ->first();
            if ($roleLimit) {
                return $roleLimit;
            }
        }

        return null;
    }

    /**
     * Submit a standalone discount request triggered from the dedicated Discount Requests endpoint.
     * Enforces configurable Level 1 + Level 2 permission (`discounts.create_request`) without
     * breaking trusted internal workflows (`AppointmentController`, `BillController`, `PharmacySaleController`).
     */
    public function submitStandaloneDiscountRequest(
        User $requester,
        ?Bill $bill,
        ?PharmacySale $sale,
        float $discountAmount,
        ?float $discountPercent,
        int $discountAccountId,
        string $reason
    ): DiscountRequest {
        if (!$requester->hasPermission('discounts.create_request')) {
            throw new AuthorizationException(
                'Unauthorized: You do not have permission to create standalone discount requests.'
            );
        }

        return $this->submitDiscountRequest(
            requester: $requester,
            bill: $bill,
            sale: $sale,
            discountAmount: $discountAmount,
            discountPercent: $discountPercent,
            discountAccountId: $discountAccountId,
            reason: $reason
        );
    }

    /**
     * Submit a discount request for approval.
     * Called internally by trusted billing/appointment/pharmacy workflows
     * (`AppointmentController`, `BillController`, `PharmacySaleController`) and `submitStandaloneDiscountRequest()`.
     */
    public function submitDiscountRequest(
        User $requester,
        ?Bill $bill,
        ?PharmacySale $sale,
        float $discountAmount,
        ?float $discountPercent,
        int $discountAccountId,
        string $reason
    ): DiscountRequest {
        return DiscountRequest::create([
            'request_number'      => DiscountRequest::generateRequestNumber(),
            'bill_id'             => $bill?->id,
            'pharmacy_sale_id'    => $sale?->id,
            'requested_by'        => $requester->id,
            'approved_by'         => null,
            'discount_amount'     => $discountAmount,
            'discount_percent'    => $discountPercent,
            'discount_account_id' => $discountAccountId,
            'reason'              => $reason,
            'status'              => 'pending',
        ]);
    }

    /**
     * Approve a discount request enforcing strict Four-Eyes principles.
     */
    public function approveDiscountRequest(DiscountRequest $request, User $approver, ?string $approvalReason = null): bool
    {
        if (!$approver->hasPermission('discounts.approve_request')) {
            throw new AuthorizationException(
                'Unauthorized: You do not have permission to approve discount requests.'
            );
        }

        if ($request->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => "Discount request #{$request->request_number} is already {$request->status}.",
            ]);
        }

        // STRICT FOUR-EYES ENFORCEMENT: Requester cannot approve their own request (including Root Admin).
        if ((int)$request->requested_by === (int)$approver->id) {
            throw ValidationException::withMessages([
                'approved_by' => "Four-Eyes Principle Violation: You cannot approve your own discount request.",
            ]);
        }

        return DB::transaction(function () use ($request, $approver, $approvalReason) {
            // Canonical lock order: Bill first (if linked), then DiscountRequest.
            $lockedBill = null;
            if ($request->bill_id) {
                $lockedBill = Bill::where('id', $request->bill_id)->lockForUpdate()->first();
            }

            $lockedRequest = DiscountRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $lockedRequest->update([
                'approved_by'     => $approver->id,
                'status'          => 'approved',
                'approval_reason' => $approvalReason,
                'applied_at'      => now(),
            ]);

            // Apply to linked bill if applicable
            if ($lockedRequest->bill_id && $lockedBill) {
                $this->applyDiscountToBill($lockedBill, (float)$lockedRequest->discount_amount, (int)$lockedRequest->discount_account_id);
            } elseif ($lockedRequest->bill_id && $lockedRequest->bill) {
                $this->applyDiscountToBill($lockedRequest->bill, (float)$lockedRequest->discount_amount, (int)$lockedRequest->discount_account_id);
            }

            // Apply to linked pharmacy sale if applicable
            if ($lockedRequest->pharmacy_sale_id && $lockedRequest->pharmacySale) {
                $this->applyDiscountToPharmacySale($lockedRequest->pharmacySale, (float)$lockedRequest->discount_amount, (int)$lockedRequest->discount_account_id);
            }

            return true;
        });
    }

    /**
     * Reject a discount request.
     */
    public function rejectDiscountRequest(DiscountRequest $request, User $approver, string $rejectionReason): bool
    {
        if (!$approver->hasPermission('discounts.reject_request')) {
            throw new AuthorizationException(
                'Unauthorized: You do not have permission to reject discount requests.'
            );
        }

        if ($request->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => "Discount request #{$request->request_number} is already {$request->status}.",
            ]);
        }

        if ((int)$request->requested_by === (int)$approver->id) {
            throw ValidationException::withMessages([
                'approved_by' => "You cannot reject your own request; use cancellation instead.",
            ]);
        }

        return DB::transaction(function () use ($request, $approver, $rejectionReason) {
            // Canonical lock order: Bill first (if linked), then DiscountRequest.
            $lockedBill = null;
            if ($request->bill_id) {
                $lockedBill = Bill::where('id', $request->bill_id)->lockForUpdate()->first();
            }

            $lockedRequest = DiscountRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();
            if ($lockedRequest->status !== 'pending') {
                return false;
            }

            $lockedRequest->update([
                'approved_by'      => $approver->id,
                'status'           => 'rejected',
                'rejection_reason' => $rejectionReason,
            ]);

            // If the underlying transaction was saved as Pending Approval, update to rejected status.
            // Under Option A: When a discount approval is rejected, the entire bill becomes Rejected.
            // It is not an outstanding patient debt and cannot be collected. Prior paid_amount is preserved.
            if ($lockedBill && $lockedBill->payment_status === 'pending_approval') {
                $undiscountedTotal = round((float)$lockedBill->amount + (float)$lockedBill->tax, 2);

                $lockedBill->update([
                    'payment_status' => 'rejected',
                    'discount'       => 0.00,
                    'total'          => $undiscountedTotal,
                ]);
            }

            if ($lockedRequest->pharmacy_sale_id) {
                $sale = PharmacySale::where('id', $lockedRequest->pharmacy_sale_id)->lockForUpdate()->first();
                if ($sale && $sale->status === 'pending_approval') {
                    $sale->update([
                        'status' => 'cancelled',
                    ]);
                }
            }

            return true;
        });
    }

    /**
     * Apply approved discount to a pharmacy sale that was pending approval.
     */
    public function applyDiscountToPharmacySale(PharmacySale $sale, float $discountAmount, ?int $discountAccountId): void
    {
        DB::transaction(function () use ($sale, $discountAmount, $discountAccountId) {
            $lockedSale = PharmacySale::with('items')->where('id', $sale->id)->lockForUpdate()->firstOrFail();

            if ($lockedSale->status !== 'pending_approval') {
                return;
            }

            $subtotal = 0;
            foreach ($lockedSale->items as $item) {
                $subtotal += (float)$item->total_price;
            }
            $afterDiscount = max($subtotal - $discountAmount, 0);
            $taxPercent = (float)$lockedSale->tax_percent;
            $tax = $afterDiscount * ($taxPercent / 100);
            $total = $afterDiscount + $tax;

            // Deduct stock now that discount is approved
            $inventoryService = app(\App\Services\InventoryService::class);
            $pharmWare = \App\Models\Warehouse::where('warehouse_code', 'WH-PHRM')->first();
            $warehouseId = $pharmWare ? $pharmWare->id : 1;

            foreach ($lockedSale->items as $saleItem) {
                $invItem = \App\Models\InvItem::where('medicine_id', $saleItem->medicine_id)->first();
                if ($invItem) {
                    $inventoryService->consumeStock(
                        $warehouseId,
                        $invItem->id,
                        $saleItem->quantity,
                        null,
                        PharmacySale::class,
                        $lockedSale->id,
                        "Pharmacy Sale: " . $lockedSale->invoice_number
                    );
                } else {
                    \App\Models\Medicine::where('id', $saleItem->medicine_id)->decrement('stock', $saleItem->quantity);
                }
            }

            $lockedSale->update([
                'discount_amount'     => $discountAmount,
                'discount_account_id' => $discountAccountId ?? $lockedSale->discount_account_id,
                'total_amount'        => $total,
                'tax_amount'          => $tax,
                'status'              => 'completed',
            ]);

            // Post GL entries for pharmacy sale
            app(\App\Observers\AccountingObserver::class)->pharmacySaleCreated($lockedSale);
        });
    }

    /**
     * Apply discount to an existing bill adhering strictly to MD-05 Option B:
     * Discount applies ONLY to the remaining unpaid balance!
     * Historical payment records remain 100% UNCHANGED.
     */
    public function applyDiscountToBill(Bill $bill, float $discountAmount, ?int $discountAccountId): void
    {
        DB::transaction(function () use ($bill, $discountAmount, $discountAccountId) {
            $lockedBill = Bill::where('id', $bill->id)->lockForUpdate()->firstOrFail();

            $paid = (float)$lockedBill->paid_amount;
            $currentTotal = (float)$lockedBill->total;

            if ($lockedBill->payment_status === 'pending_approval') {
                $newDiscount = round($discountAmount, 2);
                $newTotal = round(((float)$lockedBill->amount - $newDiscount) + (float)$lockedBill->tax, 2);
            } else {
                $unpaidBalance = round(max(0.00, $currentTotal - $paid), 2);

                // MD-05 Option B: Discount can NEVER exceed the unpaid balance
                if ($discountAmount > $unpaidBalance) {
                    throw ValidationException::withMessages([
                        'discount' => "MD-05 Violation: Discount amount (\$" . number_format($discountAmount, 2) . ") cannot exceed the remaining unpaid balance (\$" . number_format($unpaidBalance, 2) . "). Prior payments must not be mutated or refunded via discount.",
                    ]);
                }

                $oldDiscount = (float)$lockedBill->discount;
                $newDiscount = round($oldDiscount + $discountAmount, 2);
                $newTotal = round(((float)$lockedBill->amount - $newDiscount) + (float)$lockedBill->tax, 2);
            }

            // Re-verify that new total is not less than already collected payment
            if ($newTotal < $paid) {
                throw ValidationException::withMessages([
                    'discount' => "The new total (\$" . number_format($newTotal, 2) . ") cannot be less than the already collected payment (\$" . number_format($paid, 2) . ").",
                ]);
            }

            $existingClaim = \App\Models\InsuranceClaim::where('bill_id', $lockedBill->id)->lockForUpdate()->first();
            $claimHasActivity = $existingClaim && (
                (float)$existingClaim->remitted_amount > 0
                || (float)$existingClaim->adjudicated_amount > 0
                || (float)$existingClaim->disallowed_amount > 0
                || (float)$existingClaim->disputed_amount > 0
                || (float)$existingClaim->written_off_amount > 0
                || (float)$existingClaim->patient_transferred_amount > 0
                || in_array($existingClaim->status, ['adjudicated', 'partially_adjudicated', 'disputed', 'partially_remitted', 'settled'], true)
            );

            $newPatientCopay = (float)$lockedBill->patient_copay;
            $newInsurerShare = (float)$lockedBill->insurer_share;

            if ($lockedBill->is_insured && $lockedBill->patient_insurance_id) {
                if ($claimHasActivity) {
                    throw ValidationException::withMessages([
                        'discount' => "Cannot apply discount to Bill #{$lockedBill->bill_number}: the linked insurance claim (#{$existingClaim->claim_number}) already has adjudication, dispute, or remittance activity.",
                    ]);
                }

                $policy = \App\Models\PatientInsurance::find($lockedBill->patient_insurance_id);
                if ($policy) {
                    $oldInsurerShare = (float)$lockedBill->insurer_share;
                    $cov = app(\App\Services\InsuranceService::class)->calculateCoverage($policy, (float)$newTotal);
                    $newPatientCopay = (float)$cov['patient_copay_amount'];
                    $newInsurerShare = (float)$cov['insurer_claim_amount'];

                    if ($paid > ($newPatientCopay + 0.005)) {
                        throw ValidationException::withMessages([
                            'discount' => "The recalculated patient responsibility (\$" . number_format($newPatientCopay, 2) . ") cannot be less than already collected patient payment (\$" . number_format($paid, 2) . ").",
                        ]);
                    }

                    if ($existingClaim) {
                        $existingClaim->update([
                            'total_bill_amount'    => $newTotal,
                            'patient_copay_amount' => $newPatientCopay,
                            'claim_amount'         => $newInsurerShare,
                        ]);
                        $delta = round($newInsurerShare - $oldInsurerShare, 2);
                        if ($delta != 0) {
                            $policy->increment('utilized_amount', $delta);
                        }
                    }
                }
            }

            $insurerSettled = $lockedBill->is_insured ? (float)$lockedBill->insurer_settled_amount : 0.00;
            $newStatus = $lockedBill->resolveSettlementStatus(
                $paid,
                $insurerSettled,
                $newTotal,
                (bool)$lockedBill->is_insured,
                $newPatientCopay,
                $newInsurerShare
            );

            // Update bill record
            $notesPayload = json_decode($lockedBill->notes, true) ?? ['raw_notes' => $lockedBill->notes];
            if ($discountAccountId) {
                $notesPayload['discount_account_id'] = $discountAccountId;
            }

            // Note: Updating the bill triggers AccountingObserver::billUpdated(), which automatically
            // deletes the prior billing invoice journal and re-posts the authoritative journal:
            // DR Accounts Receivable: net bill amount ($newTotal)
            // DR Discount Account 508000: total discount ($newDiscount)
            // CR Revenue: original gross amount ($amount)
            // CR Tax: tax ($tax)
            // Total DR = Total CR. No secondary adjustment journal is needed (MD-01 / MD-05).
            $lockedBill->update([
                'discount'            => $newDiscount,
                'discount_account_id' => $discountAccountId ?? $lockedBill->discount_account_id,
                'total'               => $newTotal,
                'patient_copay'       => $newPatientCopay,
                'insurer_share'       => $newInsurerShare,
                'payment_status'      => $newStatus,
                'notes'               => json_encode($notesPayload),
            ]);

            // Insurance claim generation on approval (idempotent: only if bill is insured,
            // insurer share > 0, and no prior claim exists for this bill).
            if (
                $lockedBill->is_insured &&
                $lockedBill->patient_insurance_id &&
                $newInsurerShare > 0 &&
                !$existingClaim
            ) {
                $policy = \App\Models\PatientInsurance::find($lockedBill->patient_insurance_id);
                if ($policy) {
                    app(\App\Services\InsuranceService::class)->submitClaim(
                        $lockedBill,
                        $policy,
                        $newInsurerShare,
                        $newPatientCopay,
                        'Auto-generated on discount approval (ID: ' . $lockedBill->id . ')'
                    );
                }
            }
        });
    }
}
