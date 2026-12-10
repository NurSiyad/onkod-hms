<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class Bill extends Model
{
    use Archivable;

    protected $fillable = [
        'serial_number', 'patient_id', 'appointment_id', 'admission_id', 'bill_number', 'bill_date', 'amount',
        'discount', 'discount_account_id', 'tax', 'total', 'paid_amount', 'payment_status', 'payment_method',
        'is_insured', 'patient_insurance_id', 'patient_copay', 'insurer_share',
        'notes', 'due_date', 'account_id'
    ];

    /**
     * Get the next suggested sequential serial number.
     */
    public static function nextSerialNumber(): int
    {
        return \App\Services\DocumentSequenceService::nextSerialNumber(static::class);
    }

    protected $casts = [
        'bill_date' => 'date',
        'due_date'  => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bill $bill) {
            if (empty($bill->bill_date)) {
                $bill->bill_date = $bill->due_date ?: date('Y-m-d');
            }
        });

        static::deleting(function (Bill $bill) {
            $bill->lockAndPrepareForDeletion();
        });
    }

    /**
     * Lock the Bill and linked DiscountRequest rows in canonical order (Bill -> DiscountRequest ASC ID),
     * enforce approved-discount and write-off immutability, and delete only unapproved DiscountRequests.
     */
    public function lockAndPrepareForDeletion(): void
    {
        static::where('id', $this->id)->lockForUpdate()->firstOrFail();

        $lockedRequests = DiscountRequest::where('bill_id', $this->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($this->hasInsuranceWriteOffHistory()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bill' => "Cannot delete Bill #{$this->bill_number} because it has posted insurance bad-debt write-off history that must be preserved for General Ledger and AR integrity.",
            ]);
        }

        $hasNonDeletableDiscount = $lockedRequests->contains(function (DiscountRequest $drq) {
            return !in_array($drq->status, ['pending', 'rejected', 'cancelled'], true);
        });

        if ($hasNonDeletableDiscount) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'bill' => "Cannot delete Bill #{$this->bill_number} because it has an approved discount history that must be preserved for General Ledger and audit integrity.",
            ]);
        }

        if ($lockedRequests->isNotEmpty()) {
            DiscountRequest::whereIn('id', $lockedRequests->pluck('id'))->delete();
        }
    }

    /**
     * Ensure persisted Bill updates and their AccountingObserver GL postings
     * execute atomically inside a database transaction even when called directly
     * without an outer transaction.
     */
    public function save(array $options = [])
    {
        $connection = $this->getConnection();

        if ($this->exists && $connection->transactionLevel() === 0) {
            return $connection->transaction(function () use ($options) {
                return parent::save($options);
            });
        }

        return parent::save($options);
    }

    /**
     * Ensure direct Bill deletions and observer journal cleanups execute atomically.
     */
    public function delete()
    {
        $connection = $this->getConnection();

        if ($this->exists && $connection->transactionLevel() === 0) {
            return $connection->transaction(function () {
                return parent::delete();
            });
        }

        return parent::delete();
    }

    /**
     * Determine whether this Bill has posted insurance bad-debt write-off history
     * (either new 'insurance_bad_debt_writeoff' entries, legacy 'billing'-tagged
     * WRITEOFF entries, or claims with written_off_amount > 0).
     */
    public function hasInsuranceWriteOffHistory(): bool
    {
        if (ErpJournalEntry::where('source_module', 'insurance_bad_debt_writeoff')
            ->where('source_id', $this->id)
            ->exists()) {
            return true;
        }

        if (ErpJournalEntry::legacyWriteOffs()
            ->where('source_id', $this->id)
            ->exists()) {
            return true;
        }

        if ($this->insuranceClaim()->where('written_off_amount', '>', 0)->exists()) {
            return true;
        }

        return false;
    }


    public function getOutstandingBalanceAttribute()
    {
        return max(0, $this->total - $this->total_settled_amount);
    }

    /**
     * Patient outstanding balance (copay if insured, or total if uninsured).
     */
    public function getPatientBalanceAttribute(): float
    {
        if ($this->is_insured) {
            return max(0.00, round((float)$this->patient_copay - (float)$this->paid_amount, 2));
        }
        return max(0.00, round((float)$this->total - (float)$this->paid_amount, 2));
    }

    /**
     * Insurer outstanding receivable.
     */
    public function getInsurerBalanceAttribute(): float
    {
        if (!$this->is_insured) {
            return 0.00;
        }
        $claim = $this->insuranceClaim;
        if ($claim) {
            return (float)$claim->outstanding_insurer_receivable;
        }
        return (float)$this->insurer_share;
    }

    /**
     * Insurer total settled amount (remitted cash + authorized write-offs).
     */
    public function getInsurerSettledAmountAttribute(): float
    {
        if (!$this->is_insured) {
            return 0.00;
        }
        $claim = $this->insuranceClaim;
        if ($claim) {
            return round((float)$claim->remitted_amount + (float)$claim->written_off_amount, 2);
        }
        return 0.00;
    }

    /**
     * Total combined settled amount: patient payments + insurer remittances & write-offs.
     * Preserves bills.paid_amount strictly for patient payments while providing authoritative overall settlement.
     */
    public function getTotalSettledAmountAttribute(): float
    {
        return round((float)$this->paid_amount + (float)$this->insurer_settled_amount, 2);
    }

    /**
     * Authoritatively determine the settlement status using independent Patient and Insurer allocations.
     */
    public function resolveSettlementStatus(
        ?float $paidOverride = null,
        ?float $insurerSettledOverride = null,
        ?float $totalOverride = null,
        ?bool $isInsuredOverride = null,
        ?float $patientCopayOverride = null,
        ?float $insurerShareOverride = null
    ): string {
        $billTotal  = $totalOverride !== null ? $totalOverride : (float)$this->total;
        $paidAmount = $paidOverride !== null ? $paidOverride : (float)$this->paid_amount;
        $isInsured  = $isInsuredOverride !== null ? $isInsuredOverride : (bool)$this->is_insured;

        if ($isInsured) {
            $patientCopay   = $patientCopayOverride !== null ? $patientCopayOverride : (float)$this->patient_copay;
            $insurerShare   = $insurerShareOverride !== null ? $insurerShareOverride : (float)$this->insurer_share;
            $insurerSettled = $insurerSettledOverride !== null ? $insurerSettledOverride : (float)$this->insurer_settled_amount;

            $patientRemaining = max(0.00, round($patientCopay - $paidAmount, 2));
            if ($insurerSettledOverride === null && $this->insuranceClaim) {
                $insurerRemaining = (float)$this->insuranceClaim->outstanding_insurer_receivable;
            } else {
                $insurerRemaining = max(0.00, round($insurerShare - $insurerSettled, 2));
            }

            if ($billTotal > 0 && $patientRemaining <= 0.005 && $insurerRemaining <= 0.005) {
                return 'paid';
            }
            if ($paidAmount > 0 || $insurerSettled > 0) {
                return 'partial';
            }
            return 'unpaid';
        }

        if ($billTotal > 0 && $paidAmount >= ($billTotal - 0.005)) {
            return 'paid';
        }
        if ($paidAmount > 0) {
            return 'partial';
        }
        return 'unpaid';
    }

    /**
     * Authoritatively recalculate and update overall settlement status.
     * Does NOT mutate paid_amount (preserving independent patient payment history).
     */
    public function recalculateSettlementStatus(): string
    {
        if (in_array($this->payment_status, ['rejected', 'cancelled', 'pending_approval'], true)) {
            return $this->payment_status;
        }

        if ($this->is_insured) {
            $this->load('insuranceClaim');
        }

        $newStatus = $this->resolveSettlementStatus();

        if ($this->payment_status !== $newStatus) {
            $this->update(['payment_status' => $newStatus]);
        }

        return $newStatus;
    }

    public function insuranceClaim()
    {
        return $this->hasOne(InsuranceClaim::class);
    }

    public function patientInsurance()
    {
        return $this->belongsTo(PatientInsurance::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function radiologyRequests()
    {
        return $this->hasMany(RadiologyRequest::class);
    }

    public function labReports()
    {
        return $this->hasMany(LabReport::class);
    }

    public function discountRequests()
    {
        return $this->hasMany(DiscountRequest::class);
    }

    /**
     * Determine whether this bill contains a consultation / card-fee line item
     * or an explicit Appointment consultation narrative linking it to an appointment.
     */
    public function hasConsultationServiceItem(): bool
    {
        if (empty($this->notes)) {
            return false;
        }

        $matchesNarrative = static function (string $text): bool {
            if ($text === '') {
                return false;
            }
            if (stripos($text, 'Card Fee') !== false || stripos($text, 'Consultation/Card Fee') !== false) {
                return true;
            }
            if (stripos($text, 'consultation') !== false
                && (stripos($text, 'appointment') !== false || preg_match('/\bapt-\d+\b/i', $text))) {
                return true;
            }
            return false;
        };

        $decoded = is_array($this->notes) ? $this->notes : json_decode((string)$this->notes, true);
        if (is_array($decoded)) {
            if (!empty($decoded['items']) && is_array($decoded['items'])) {
                foreach ($decoded['items'] as $item) {
                    $type = strtolower(trim((string)($item['type'] ?? '')));
                    $name = strtolower((string)($item['name'] ?? ''));
                    if (in_array($type, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee'], true)
                        || str_contains($name, 'consultation')
                        || str_contains($name, 'card fee')) {
                        return true;
                    }
                }
            }

            $rawNotes = (string)($decoded['raw_notes'] ?? '');
            return $matchesNarrative($rawNotes);
        }

        return $matchesNarrative((string)$this->notes);
    }

    /**
     * Determine whether this Bill originated from an Appointment and participates
     * in the Discount Limit / Discount Approval policy (non-zero discount or any DiscountRequest).
     */
    public function isProtectedAppointmentDiscountBill(): bool
    {
        $isAppointmentBill = !empty($this->appointment_id) || $this->hasConsultationServiceItem();
        if (!$isAppointmentBill) {
            return false;
        }

        $hasNonZeroDiscount = (float)($this->discount ?? 0) > 0;
        $hasDiscountRequest = $this->relationLoaded('discountRequests')
            ? $this->discountRequests->isNotEmpty()
            : $this->discountRequests()->exists();

        return $hasNonZeroDiscount || $hasDiscountRequest;
    }

    /**
     * Resolve the immutable Appointment Card Fee / Consultation Fee portion carried by this Bill.
     */
    public function resolveAppointmentCardFee(): float
    {
        if (!empty($this->notes)) {
            $decoded = is_array($this->notes) ? $this->notes : json_decode((string)$this->notes, true);
            if (is_array($decoded) && !empty($decoded['items']) && is_array($decoded['items'])) {
                $consultationSum = 0.0;
                $foundConsultation = false;
                foreach ($decoded['items'] as $item) {
                    $type = strtolower(trim((string)($item['type'] ?? '')));
                    $name = strtolower((string)($item['name'] ?? ''));
                    if (in_array($type, ['consultation', 'appointment', 'opd', 'doctor_fee', 'card_fee'], true)
                        || str_contains($name, 'consultation')) {
                        $foundConsultation = true;
                        $consultationSum += (float)($item['amount'] ?? 0);
                    }
                }
                if ($foundConsultation) {
                    return round($consultationSum, 2);
                }
                // Structured items exist without a consultation item -> this bill does not carry Card Fee
                return 0.0;
            }
        }

        if ($this->appointment_id) {
            $apt = $this->relationLoaded('appointment') ? $this->appointment : $this->appointment()->first();
            if ($apt && (float)$apt->card_fee > 0) {
                return round((float)$apt->card_fee, 2);
            }
        }

        return 0.0;
    }

    /**
     * Generate a sequential bill number in the format BIL-00001.
     */
    public static function generateBillNumber(): string
    {
        $last = static::orderBy('id', 'desc')->first();
        if ($last && preg_match('/BIL-(\d+)/', $last->bill_number ?? '', $m)) {
            $next = (int) $m[1] + 1;
        } else {
            $next = (static::count() ?: 0) + 1;
        }
        return 'BIL-' . str_pad($next, 5, '0', STR_PAD_LEFT);
    }
}
