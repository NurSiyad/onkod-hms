<?php

namespace App\Traits;

use App\Models\Payroll;
use App\Models\SalaryAdvance;
use App\Models\VendorPayment;
use App\Models\PurchaseInvoice;
use App\Models\Bill;
use App\Models\PharmacySale;
use App\Models\Expense;
use App\Models\User;

trait HasTransactionDetails
{
    /**
     * Get a guaranteed non-empty description for the transaction.
     */
    public function getFormattedDescriptionAttribute(): string
    {
        $raw = trim($this->attributes['description'] ?? '');
        if (!empty($raw)) {
            return $raw;
        }

        // Fallback if model has entry (ErpJournalLine)
        if (isset($this->entry) && !empty(trim($this->entry->description ?? ''))) {
            return $this->entry->description;
        }

        // Fallback based on category/type or source module
        $module = strtolower($this->source_module ?? $this->category ?? $this->type ?? '');

        return match ($module) {
            'payroll'                     => 'Staff Payroll Payment',
            'expense'                     => 'Expense Payment',
            'vendor_payment'              => 'Vendor Payment',
            'purchase_invoice'            => 'Purchase Invoice',
            'billing', 'bill'             => 'Patient Billing Transaction',
            'billing_payment'             => 'Patient Bill Payment',
            'discount_adjustment'         => 'Discount Expense Reclassification',
            'discount_adjustment_reversal'=> 'Discount Adjustment Reversal',
            'insurance_bad_debt_writeoff' => 'Insurance Claim Bad Debt Write-Off',
            'pharmacy_sale'               => 'Pharmacy Sale',
            'salary_advance'              => 'Salary Advance Disbursement',
            'financial_account_deposit', 'deposit' => 'Account Deposit',
            'financial_account_withdrawal', 'withdrawal' => 'Account Withdrawal',
            'transfer'                    => 'Fund Transfer',
            'opening_balance'             => 'Opening Balance Entry',
            default                       => 'Transaction Entry',
        };
    }

    /**
     * Get related person/entity string (e.g. "Patient: Ahmed Hassan", "Staff: Mohamed Ali", "Vendor: Abdi Supplier Co").
     * Returns null if the related person's name is already present in the main description.
     */
    public function getRelatedPersonAttribute(): ?string
    {
        $candidate = $this->resolveCandidateRelatedPerson();
        if (!$candidate) {
            return null;
        }

        return $candidate;
    }

    /**
     * Determine whether the related person's name is already present in the main description.
     */
    protected function isNameAlreadyInDescription(string $candidateLabel, string $mainDescription): bool
    {
        $mainDescription = trim($mainDescription);
        if (empty($mainDescription) || empty($candidateLabel)) {
            return false;
        }

        // Extract the name portion (e.g. "Ahmed Hassan" from "Patient: Ahmed Hassan")
        $name = $candidateLabel;
        if (str_contains($candidateLabel, ':')) {
            $parts = explode(':', $candidateLabel, 2);
            $name = trim($parts[1]);
        }

        if (empty($name)) {
            return false;
        }

        // 1. Direct case-insensitive substring match
        if (mb_stripos($mainDescription, $name) !== false) {
            return true;
        }

        // 2. Word-level match for multi-word names (e.g. "Hassan, Ahmed" or "Dr. Ahmed Hassan")
        $words = array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}]+/u', ' ', $name)), function ($w) {
            return mb_strlen($w) >= 2;
        });

        if (count($words) >= 2) {
            $allWordsFound = true;
            foreach ($words as $word) {
                if (mb_stripos($mainDescription, $word) === false) {
                    $allWordsFound = false;
                    break;
                }
            }
            if ($allWordsFound) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve candidate related person label from relationships or source entities.
     */
    protected function resolveCandidateRelatedPerson(): ?string
    {
        // 1. Direct model relations (if available on the model instance)
        if (isset($this->staff) && $this->staff) {
            return "Staff: {$this->staff->first_name} {$this->staff->last_name}";
        }
        if (isset($this->patient) && $this->patient) {
            return "Patient: {$this->patient->first_name} {$this->patient->last_name}";
        }
        if (isset($this->vendor) && $this->vendor) {
            return "Vendor: {$this->vendor->name}";
        }
        if (isset($this->payee) && !empty($this->payee)) {
            return "Payee: {$this->payee}";
        }

        // 2. Polymorphic or reference relations (AccountTransaction / ErpJournalLine)
        $sourceModule = strtolower($this->source_module ?? ($this->entry ? $this->entry->source_module : ''));
        $sourceId     = $this->source_id ?? ($this->entry ? $this->entry->source_id : null);

        if ($sourceModule && $sourceId) {
            $person = self::resolvePersonFromSource($sourceModule, $sourceId);
            if ($person) return $person;
        }

        if (isset($this->reference_type) && isset($this->reference_id) && $this->reference_type && $this->reference_id) {
            $person = self::resolvePersonFromReference($this->reference_type, $this->reference_id);
            if ($person) return $person;
        }

        // 3. Regex lookup from description text (e.g. "Staff: John", "Patient: Mary", "Vendor: Supplier Co")
        $rawDesc = $this->attributes['description'] ?? ($this->entry->description ?? '');
        if (preg_match('/(?:Staff|Employee):\s*([^,;(-]+)/i', $rawDesc, $m)) {
            return 'Staff: ' . trim($m[1]);
        }
        if (preg_match('/(?:Patient|Customer):\s*([^,;(-]+)/i', $rawDesc, $m)) {
            return 'Patient: ' . trim($m[1]);
        }
        if (preg_match('/(?:Vendor|Supplier):\s*([^,;(-]+)/i', $rawDesc, $m)) {
            return 'Vendor: ' . trim($m[1]);
        }

        // 4. Creator fallback
        if (isset($this->creator) && $this->creator && !empty($this->creator->name)) {
            return "User: {$this->creator->name}";
        }
        if (isset($this->entry) && isset($this->entry->creator) && $this->entry->creator && !empty($this->entry->creator->name)) {
            return "User: {$this->entry->creator->name}";
        }

        return null;
    }

    private static function resolvePersonFromSource(string $module, int $id): ?string
    {
        try {
            if (in_array($module, ['payroll', 'payroll_payment'])) {
                if ($module === 'payroll_payment') {
                    $pmt = \App\Models\PayrollPayment::with('payroll.staff')->find($id);
                    if ($pmt && $pmt->payroll && $pmt->payroll->staff) {
                        return "Staff: {$pmt->payroll->staff->first_name} {$pmt->payroll->staff->last_name}";
                    }
                }
                $p = Payroll::with('staff')->find($id);
                if ($p && $p->staff) return "Staff: {$p->staff->first_name} {$p->staff->last_name}";
            }
            if ($module === 'salary_advance') {
                $sa = SalaryAdvance::with('staff')->find($id);
                if ($sa && $sa->staff) return "Staff: {$sa->staff->first_name} {$sa->staff->last_name}";
            }
            if (in_array($module, ['vendor_payment', 'procurement_payment'])) {
                $vp = VendorPayment::with('vendor')->find($id);
                if ($vp && $vp->vendor) return "Vendor: {$vp->vendor->name}";
            }
            if ($module === 'purchase_invoice') {
                $pi = PurchaseInvoice::with('vendor')->find($id);
                if ($pi && $pi->vendor) return "Vendor: {$pi->vendor->name}";
            }
            if (in_array($module, ['billing', 'bill', 'billing_payment'])) {
                $b = Bill::with('patient')->find($id);
                if ($b && $b->patient) return "Patient: {$b->patient->first_name} {$b->patient->last_name}";
            }
            if (in_array($module, ['discount_adjustment', 'discount_adjustment_reversal'])) {
                $drq = \App\Models\DiscountRequest::with(['bill.patient', 'pharmacySale.patient'])->find($id);
                $patient = $drq?->bill?->patient ?? $drq?->pharmacySale?->patient;
                if ($patient) {
                    return "Patient: {$patient->first_name} {$patient->last_name}";
                }
            }
            if ($module === 'insurance_bad_debt_writeoff') {
                $b = Bill::with('patient')->find($id);
                if ($b && $b->patient) return "Patient: {$b->patient->first_name} {$b->patient->last_name}";
                $claim = \App\Models\InsuranceClaim::with(['bill.patient', 'pharmacySale.patient', 'patientInsurance.patient'])->find($id);
                if ($claim && $claim->patient) {
                    return "Patient: {$claim->patient->first_name} {$claim->patient->last_name}";
                }
            }
            if ($module === 'pharmacy_sale') {
                $ps = PharmacySale::with('patient')->find($id);
                if ($ps && $ps->patient) return "Patient: {$ps->patient->first_name} {$ps->patient->last_name}";
            }
            if ($module === 'expense') {
                $exp = Expense::find($id);
                if ($exp && !empty($exp->payee)) return "Payee: {$exp->payee}";
            }
        } catch (\Throwable $e) {
            // Ignore missing relations gracefully
        }
        return null;
    }

    private static function resolvePersonFromReference(string $refType, int $id): ?string
    {
        try {
            $modelClass = $refType;
            if (!class_exists($modelClass)) return null;

            $ref = $modelClass::find($id);
            if (!$ref) return null;

            if ($ref instanceof Payroll && $ref->staff) {
                return "Staff: {$ref->staff->first_name} {$ref->staff->last_name}";
            }
            if ($ref instanceof \App\Models\PayrollPayment && $ref->payroll && $ref->payroll->staff) {
                return "Staff: {$ref->payroll->staff->first_name} {$ref->payroll->staff->last_name}";
            }
            if ($ref instanceof SalaryAdvance && $ref->staff) {
                return "Staff: {$ref->staff->first_name} {$ref->staff->last_name}";
            }
            if ($ref instanceof VendorPayment && $ref->vendor) {
                return "Vendor: {$ref->vendor->name}";
            }
            if ($ref instanceof PurchaseInvoice && $ref->vendor) {
                return "Vendor: {$ref->vendor->name}";
            }
            if ($ref instanceof Bill && $ref->patient) {
                return "Patient: {$ref->patient->first_name} {$ref->patient->last_name}";
            }
            if ($ref instanceof PharmacySale && $ref->patient) {
                return "Patient: {$ref->patient->first_name} {$ref->patient->last_name}";
            }
            if ($ref instanceof Expense && !empty($ref->payee)) {
                return "Payee: {$ref->payee}";
            }
            if ($ref instanceof \App\Models\ErpJournalLine && $ref->entry) {
                return self::resolvePersonFromSource($ref->entry->source_module ?? '', $ref->entry->source_id ?? 0);
            }
        } catch (\Throwable $e) {
            // Ignore missing relations
        }
        return null;
    }
}
