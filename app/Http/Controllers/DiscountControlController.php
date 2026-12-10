<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DiscountRequest;
use App\Models\DiscountRoleLimit;
use App\Models\Role;
use App\Models\User;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\Account;
use App\Services\DiscountControlService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class DiscountControlController extends Controller
{
    protected DiscountControlService $discountService;

    public function __construct(DiscountControlService $discountService)
    {
        $this->discountService = $discountService;
    }

    /**
     * Authorize the authenticated user against a specific Level 1 + Level 2 Discount Control permission.
     */
    private function authorizeDiscountPermission(Request $request, string $permissionSlug, string $message): User
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission($permissionSlug)) {
            if ($request->expectsJson() || $request->ajax()) {
                abort(response()->json([
                    'hms_authorization_error' => true,
                    'success'                 => false,
                    'message'                 => $message,
                ], 403));
            }
            abort(403, $message);
        }

        return $user;
    }

    /**
     * List all discount requests with date filtering and data-table analytics.
     */
    public function index(Request $request)
    {
        $this->authorizeDiscountPermission(
            $request,
            'discounts.view_requests',
            'Unauthorized: You do not have permission to view discount requests.'
        );

        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        $query = DiscountRequest::with([
            'bill.patient',
            'pharmacySale.patient',
            'requester',
            'approver',
            'discountAccount'
        ]);

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $allRequests = $query->latest('created_at')->get();

        $stats = [
            'pending_count'         => $allRequests->where('status', 'pending')->count(),
            'approved_count'        => $allRequests->where('status', 'approved')->count(),
            'rejected_count'        => $allRequests->where('status', 'rejected')->count(),
            'total_count'           => $allRequests->count(),
            'approved_discount_sum' => (float)$allRequests->where('status', 'approved')->sum('discount_amount'),
            'pending_discount_sum'  => (float)$allRequests->where('status', 'pending')->sum('discount_amount'),
        ];

        $eligibleDiscountAccounts = Account::withoutGlobalScope('payment_methods_only')
            ->where('is_coa_only', true)
            ->whereIn('type', ['expense', 'revenue'])
            ->orderBy('code')
            ->get();

        return view('discounts.requests_index', compact('allRequests', 'stats', 'dateFrom', 'dateTo', 'eligibleDiscountAccounts'));
    }

    /**
     * Submit a discount request for approval.
     */
    public function storeRequest(Request $request)
    {
        $user = $this->authorizeDiscountPermission(
            $request,
            'discounts.create_request',
            'Unauthorized: You do not have permission to create discount requests.'
        );

        $request->validate([
            'bill_id'             => 'required|exists:bills,id',
            'discount_amount'     => 'required|numeric|min:0.01',
            'discount_account_id' => 'required|exists:accounts,id',
            'reason'              => 'required|string|max:1000',
        ]);

        $bill = Bill::findOrFail($request->bill_id);

        $discountAmount = (float)$request->discount_amount;
        $unpaidBalance = round(max(0.00, (float)$bill->total - (float)$bill->paid_amount), 2);

        if ($discountAmount > $unpaidBalance) {
            return back()->withInput()->with('error', "Discount amount (\$" . number_format($discountAmount, 2) . ") cannot exceed the remaining unpaid balance (\$" . number_format($unpaidBalance, 2) . ").");
        }

        $discountPercent = $bill->total > 0 ? round(($discountAmount / (float)$bill->total) * 100, 2) : 0;

        $drq = $this->discountService->submitStandaloneDiscountRequest(
            requester: $user,
            bill: $bill,
            sale: null,
            discountAmount: $discountAmount,
            discountPercent: $discountPercent,
            discountAccountId: (int)$request->discount_account_id,
            reason: $request->reason
        );

        return back()->with('success', "Discount request #{$drq->request_number} submitted for manager approval.");
    }

    /**
     * Approve discount request with strict Four-Eyes check.
     */
    public function approve(Request $request, DiscountRequest $discountRequest)
    {
        $user = $this->authorizeDiscountPermission(
            $request,
            'discounts.approve_request',
            'Unauthorized: You do not have permission to approve discount requests.'
        );

        $request->validate([
            'approval_reason' => 'required|string|max:1000',
        ], [
            'approval_reason.required' => 'Please provide an approval reason or note before approving this discount request.',
        ]);

        try {
            $this->discountService->approveDiscountRequest($discountRequest, $user, $request->approval_reason);
            return back()->with('success', "Discount request #{$discountRequest->request_number} approved and applied successfully.");
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reject discount request.
     */
    public function reject(Request $request, DiscountRequest $discountRequest)
    {
        $user = $this->authorizeDiscountPermission(
            $request,
            'discounts.reject_request',
            'Unauthorized: You do not have permission to reject discount requests.'
        );

        $request->merge([
            'rejection_reason' => trim($request->input('rejection_reason', '')),
        ]);

        $request->validate([
            'rejection_reason' => 'required|string|min:3|max:500',
        ]);

        try {
            $this->discountService->rejectDiscountRequest($discountRequest, $user, $request->rejection_reason);
            return back()->with('success', "Discount request #{$discountRequest->request_number} rejected.");
        } catch (AuthorizationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Requirement 4 (Phase 4 Hardened): Controlled, audited correction mechanism for approved discount transactions.
     * Permitted only for safe metadata fields (discount_account_id, correction reason).
     * Strictly preserves immutable financial amounts, patient liability, and approval history.
     *
     * Authorization uses the established HMS hasPermission() mechanism with the
     * 'discounts.correct_approved' permission.
     * Root Admin bypass is handled natively inside User::hasPermission() via isRootAdmin().
     */
    public function correctApprovedDiscount(Request $request, DiscountRequest $discountRequest)
    {
        $isAjax = $request->expectsJson() || $request->ajax();
        $user = $this->authorizeDiscountPermission(
            $request,
            'discounts.correct_approved',
            'Unauthorized. You do not have permission to correct approved discount transactions.'
        );

        if ($discountRequest->status !== 'approved') {
            $msg = 'Only approved discount requests can be corrected through this administrative workflow.';
            if ($isAjax) {
                return response()->json([
                    'hms_validation_error' => true,
                    'success'  => false,
                    'message'  => $msg,
                    'errors'   => ['status' => [$msg]],
                    'messages' => [$msg],
                ], 422);
            }
            return back()->with('error', $msg);
        }

        // Explicitly reject attempts to submit or tamper with immutable financial or workflow fields
        $forbiddenFields = [
            'discount_amount',
            'discount_percent',
            'bill_id',
            'pharmacy_sale_id',
            'status',
            'approved_by',
            'applied_at',
            'requested_by',
            'request_number',
        ];
        $attemptedForbidden = [];
        foreach ($forbiddenFields as $field) {
            if ($request->exists($field)) {
                $attemptedForbidden[] = $field;
            }
        }
        if (!empty($attemptedForbidden)) {
            $msg = 'Modification of immutable financial or workflow fields (' . implode(', ', $attemptedForbidden) . ') is strictly prohibited. Only the expense account and correction reason may be modified.';
            if ($isAjax) {
                return response()->json([
                    'hms_validation_error' => true,
                    'success'  => false,
                    'message'  => $msg,
                    'errors'   => ['immutable_fields' => [$msg]],
                    'messages' => [$msg],
                ], 422);
            }
            throw \Illuminate\Validation\ValidationException::withMessages([
                'immutable_fields' => $msg,
            ]);
        }

        $request->validate([
            'discount_account_id' => [
                'required',
                'exists:accounts,id',
                function ($attribute, $value, $fail) {
                    $account = Account::withoutGlobalScope('payment_methods_only')->find($value);
                    if (!$account || !$account->is_coa_only || !in_array($account->type, ['expense', 'revenue'])) {
                        $fail('The selected account must be an active General Ledger expense or contra-revenue account.');
                    }
                },
            ],
            'correction_reason' => 'required|string|min:5|max:1000',
        ]);

        $oldAccountId = (int)$discountRequest->discount_account_id;
        $newAccountId = (int)$request->discount_account_id;

        if ($oldAccountId === $newAccountId) {
            $msg = 'The selected expense account is identical to the currently assigned account. No change made.';
            if ($isAjax) {
                return response()->json([
                    'success'   => false,
                    'no_change' => true,
                    'message'   => $msg,
                ], 200);
            }
            return back()->with('info', $msg);
        }

        $newAccount = Account::withoutGlobalScopes()->find($newAccountId);
        $noChangeMessage = null;

        try {
            DB::transaction(function () use ($discountRequest, $newAccountId, $newAccount, $request, $user, &$noChangeMessage) {
                // Canonical lock ordering: Bill first (if linked), then DiscountRequest(s), then ErpJournalEntry rows.
                $lockedBill = null;
                if ($discountRequest->bill_id) {
                    $lockedBill = Bill::where('id', $discountRequest->bill_id)->lockForUpdate()->first();
                }

                $lockedRequest = DiscountRequest::where('id', $discountRequest->id)->lockForUpdate()->firstOrFail();

                if ($lockedRequest->status !== 'approved') {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'status' => 'Only approved discount requests can be corrected through this administrative workflow.',
                    ]);
                }

                $oldAccountId = (int)$lockedRequest->discount_account_id;
                if ($oldAccountId === $newAccountId) {
                    $noChangeMessage = 'The selected expense account is identical to the currently assigned account. No change made.';
                    return;
                }

                $discountAmount = (float)$lockedRequest->discount_amount;
                $sourceAccountId = $oldAccountId;

                if ($lockedBill) {
                    $sourceAccountId = $this->resolveBillDiscountReclassificationSourceAccount(
                        $lockedBill,
                        $lockedRequest,
                        $oldAccountId,
                        $discountAmount
                    );
                }

                $sourceAccount = Account::withoutGlobalScopes()->find($sourceAccountId);

                // 1. Update the DiscountRequest record (safe field only)
                $lockedRequest->update([
                    'discount_account_id' => $newAccountId,
                ]);

                // 2. Synchronize to linked Bill or PharmacySale if present
                if ($lockedBill) {
                    $notesPayload = json_decode($lockedBill->notes, true) ?? ['raw_notes' => $lockedBill->notes];
                    $notesPayload['discount_account_id'] = $newAccountId;
                    $notesPayload['last_account_correction'] = [
                        'corrected_by' => $user->id,
                        'corrected_at' => now()->toDateTimeString(),
                        'from_account' => $sourceAccountId,
                        'to_account'   => $newAccountId,
                        'reason'       => $request->correction_reason,
                    ];
                    // Save quietly so AccountingObserver::billUpdated() does not delete and repost
                    // the original 'billing' journal entry already using $newAccountId right before
                    // we post the explicit discount_adjustment reclassification entry below.
                    $lockedBill->discount_account_id = $newAccountId;
                    $lockedBill->notes               = json_encode($notesPayload);
                    $lockedBill->saveQuietly();
                }

                if ($lockedRequest->pharmacy_sale_id) {
                    $sale = PharmacySale::where('id', $lockedRequest->pharmacy_sale_id)->lockForUpdate()->first();
                    if ($sale) {
                        $sale->update([
                            'discount_account_id' => $newAccountId,
                        ]);
                    }
                }

                // 3. Post an accounting-compliant GL reclassification entry (unless already allocated to $newAccountId in GL)
                if ($discountAmount > 0 && $sourceAccount && $newAccount && $sourceAccountId !== $newAccountId) {
                    $postingEngine = app(\App\Services\FinancialPostingEngine::class);
                    $refNumber = $lockedRequest->request_number;

                    $lines = [
                        [
                            'account_id'  => $newAccountId,
                            'debit'       => $discountAmount,
                            'credit'      => 0.00,
                            'description' => "Reclassify discount expense to {$newAccount->code} ({$newAccount->name}) – Ref: {$refNumber}",
                        ],
                        [
                            'account_id'  => $sourceAccountId,
                            'debit'       => 0.00,
                            'credit'      => $discountAmount,
                            'description' => "Reclassify discount expense from {$sourceAccount->code} ({$sourceAccount->name}) – Ref: {$refNumber}",
                        ],
                    ];

                    $postingEngine->post(
                        date: now()->format('Y-m-d'),
                        description: "Discount Expense Reclassification for {$refNumber} – Reason: " . \Illuminate\Support\Str::limit($request->correction_reason, 100),
                        sourceModule: 'discount_adjustment',
                        sourceId: $lockedRequest->id,
                        referenceNumber: $refNumber,
                        lines: $lines,
                        createdBy: $user->id
                    );
                }

                // 4. Record comprehensive Audit Log
                \App\Models\AuditLog::create([
                    'user_id'     => $user->id,
                    'event_type'  => 'discount_account_corrected',
                    'module'      => 'Discount Control',
                    'description' => "User {$user->name} corrected discount expense account for {$lockedRequest->request_number} from " .
                                     ($sourceAccount ? "{$sourceAccount->code} ({$sourceAccount->name})" : "ID {$sourceAccountId}") .
                                     " to {$newAccount->code} ({$newAccount->name}). Reason: {$request->correction_reason}",
                    'ip_address'  => request()->ip(),
                    'user_agent'  => request()->userAgent(),
                ]);
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($isAjax) {
                $errors = $e->errors();
                $firstMsg = collect($errors)->flatten()->first() ?: $e->getMessage();
                return response()->json([
                    'hms_validation_error' => true,
                    'success'  => false,
                    'message'  => $firstMsg,
                    'errors'   => $errors,
                    'messages' => collect($errors)->flatten()->all(),
                ], 422);
            }
            throw $e;
        }

        if ($noChangeMessage !== null) {
            if ($isAjax) {
                return response()->json([
                    'success'   => false,
                    'no_change' => true,
                    'message'   => $noChangeMessage,
                ], 200);
            }
            return back()->with('info', $noChangeMessage);
        }

        $successMsg = "Discount request #{$discountRequest->request_number} expense account successfully updated to {$newAccount->code} - {$newAccount->name} with GL reclassification entry.";
        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => $successMsg,
            ]);
        }

        return back()->with('success', $successMsg);
    }

    /**
     * Resolve the authoritative GL source discount account for a Bill-linked correction.
     * Prevents stale DiscountRequest account references from creating negative balances
     * when a subsequent approval or update already moved the Bill's GL discount allocation.
     */
    private function resolveBillDiscountReclassificationSourceAccount(
        Bill $lockedBill,
        DiscountRequest $lockedRequest,
        int $requestOldAccountId,
        float $discountAmount
    ): int {
        $requestedCents = (int)round($discountAmount * 100);
        if ($requestedCents <= 0) {
            return $requestOldAccountId;
        }

        $arAccountId = Account::withoutGlobalScope('payment_methods_only')
            ->where('code', '103000')
            ->value('id');

        $billingEntries = \App\Models\ErpJournalEntry::with('lines')
            ->where('source_module', 'billing')
            ->where('source_id', $lockedBill->id)
            ->excludingLegacyWriteOffs()
            ->lockForUpdate()
            ->get();

        if ($billingEntries->isEmpty()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'discount_account_id' => "Cannot reclassify discount expense for Bill #{$lockedBill->bill_number}: no posted billing invoice journal exists in the General Ledger.",
            ]);
        }

        $glCentsByAccount = [];
        foreach ($billingEntries as $entry) {
            foreach ($entry->lines as $line) {
                $drCents = (int)round(((float)$line->debit) * 100);
                if ($drCents > 0 && (int)$line->account_id !== (int)$arAccountId) {
                    $accId = (int)$line->account_id;
                    $glCentsByAccount[$accId] = ($glCentsByAccount[$accId] ?? 0) + $drCents;
                }
            }
        }

        $approvedRequestIds = DiscountRequest::where('bill_id', $lockedBill->id)
            ->where('status', 'approved')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        if (!empty($approvedRequestIds)) {
            $adjEntries = \App\Models\ErpJournalEntry::with('lines')
                ->whereIn('source_module', ['discount_adjustment', 'discount_adjustment_reversal'])
                ->whereIn('source_id', $approvedRequestIds)
                ->lockForUpdate()
                ->get();

            foreach ($adjEntries as $entry) {
                foreach ($entry->lines as $line) {
                    $accId = (int)$line->account_id;
                    $diffCents = (int)round(((float)$line->debit) * 100) - (int)round(((float)$line->credit) * 100);
                    $glCentsByAccount[$accId] = ($glCentsByAccount[$accId] ?? 0) + $diffCents;
                }
            }
        }

        // 1. Prefer the request's own account ONLY if the Bill's GL still holds >= $discountAmount there.
        if ($requestOldAccountId > 0 && ($glCentsByAccount[$requestOldAccountId] ?? 0) >= $requestedCents) {
            return $requestOldAccountId;
        }

        // 2. Otherwise fall back to the Bill's current effective discount account if it holds >= $discountAmount.
        $effectiveBillAccId = $lockedBill->discount_account_id ? (int)$lockedBill->discount_account_id : null;
        if (!$effectiveBillAccId && $lockedBill->notes) {
            $decoded = json_decode($lockedBill->notes, true);
            if (is_array($decoded) && !empty($decoded['discount_account_id'])) {
                $effectiveBillAccId = (int)$decoded['discount_account_id'];
            }
        }
        if ($effectiveBillAccId && ($glCentsByAccount[$effectiveBillAccId] ?? 0) >= $requestedCents) {
            return $effectiveBillAccId;
        }

        // 3. Otherwise pick the positive GL discount account on this Bill with the largest available balance >= $discountAmount.
        arsort($glCentsByAccount);
        foreach ($glCentsByAccount as $accId => $cents) {
            if ($cents >= $requestedCents) {
                return (int)$accId;
            }
        }

        $totalAvailable = round(array_sum(array_filter($glCentsByAccount, fn (int $c) => $c > 0)) / 100, 2);
        throw \Illuminate\Validation\ValidationException::withMessages([
            'discount_account_id' => "Cannot reclassify \$" . number_format($discountAmount, 2) . " for {$lockedRequest->request_number}: Bill #{$lockedBill->bill_number} currently holds only \$" . number_format($totalAvailable, 2) . " in active General Ledger discount expense.",
        ]);
    }

    /**
     * Helper to enforce the 'discount.manage_limits' permission on limits management.
     * Uses the established HMS hasPermission() mechanism (Phase 4 Hardened).
     * Root Admin bypass is handled natively inside User::hasPermission().
     */
    private function authorizeLimitsAccess(): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('discount.manage_limits')) {
            abort(403, 'Unauthorized: You do not have permission to access or configure discount authorization limits.');
        }
    }

    /**
     * Manage staff and role discount authorization limits.
     */
    public function limitsIndex()
    {
        $this->authorizeLimitsAccess();

        $roleLimits = DiscountRoleLimit::with(['role', 'user.roleModel'])->get();
        $roles = Role::where('is_active', true)->orderBy('name')->get();
        $users = User::with('roleModel')->where('status', 1)->orderBy('name')->get();

        return view('discounts.limits_index', compact('roleLimits', 'roles', 'users'));
    }

    /**
     * Save role or user discount limit.
     */
    public function saveLimit(Request $request)
    {
        $this->authorizeLimitsAccess();

        $request->validate([
            'role_id'              => 'nullable|exists:roles,id',
            'user_id'              => 'nullable|exists:users,id',
            'max_discount_percent' => 'required|numeric|min:0|max:100',
        ]);

        if (!$request->role_id && !$request->user_id) {
            return back()->withInput()->with('error', 'Select either a role threshold or an individual staff member.');
        }

        // When staff member is selected with a role, verify the staff member actually belongs to that role
        if ($request->user_id && $request->role_id) {
            $targetUser = User::find($request->user_id);
            $targetRole = Role::find($request->role_id);
            if ($targetUser && $targetRole && $targetUser->role !== $targetRole->slug) {
                return back()->withInput()->with('error', "The selected staff member does not belong to the selected role ({$targetRole->name}).");
            }
        }

        DiscountRoleLimit::updateOrCreate(
            [
                'role_id' => $request->role_id ?: null,
                'user_id' => $request->user_id ?: null,
            ],
            [
                'max_discount_percent' => $request->max_discount_percent,
                'max_discount_amount'  => null, // Maximum fixed amount removed per Requirement 3
                'is_active'            => true,
                'created_by'           => auth()->id(),
                'updated_by'           => auth()->id(),
            ]
        );

        return back()->with('success', 'Discount authorization limit policy saved successfully.');
    }

    /**
     * Update an existing discount authorization limit.
     */
    public function updateLimit(Request $request, DiscountRoleLimit $discountRoleLimit)
    {
        $this->authorizeLimitsAccess();

        $request->validate([
            'max_discount_percent' => 'required|numeric|min:0|max:100',
            'is_active'            => 'nullable|boolean',
        ]);

        $discountRoleLimit->update([
            'max_discount_percent' => $request->max_discount_percent,
            'max_discount_amount'  => null,
            'is_active'            => $request->boolean('is_active'),
            'updated_by'           => auth()->id(),
        ]);

        return back()->with('success', 'Discount limit policy updated successfully.');
    }

    /**
     * Delete a discount authorization limit.
     */
    public function destroyLimit(DiscountRoleLimit $discountRoleLimit)
    {
        $this->authorizeLimitsAccess();

        $targetName = $discountRoleLimit->user 
            ? "Staff member: " . $discountRoleLimit->user->name 
            : "Role: " . ($discountRoleLimit->role->name ?? 'Role-wide');

        $discountRoleLimit->delete();

        return back()->with('success', "Discount authorization limit for {$targetName} deleted successfully.");
    }
}
