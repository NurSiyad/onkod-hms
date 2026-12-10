<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

use App\Traits\Archivable;

class RadiologyRequest extends Model
{
    use Archivable;

    protected $fillable = [
        'request_number', 'patient_id', 'staff_id', 'technician_id',
        'appointment_id', 'admission_id', 'emergency_case_id', 'bill_id',
        'service_type', 'service_name', 'request_date', 'clinical_notes',
        'findings', 'impression', 'result_summary', 'recommendations', 'result_notes', 'report_file', 'status', 'payment_status',
        'cost', 'completed_at', 'is_released', 'released_at', 'released_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'completed_at' => 'datetime',
        'is_released'  => 'boolean',
        'released_at'  => 'datetime',
    ];

    protected static function booted()
    {
        // When request_number is already provided, creating proceeds as normal.
        // When request_number is empty, performInsert() will handle atomic lock, allocation,
        // and SQL insert within a single database transaction.
    }

    /**
     * Override performInsert to guarantee that sequence allocation and SQL INSERT
     * participate in the exact same database transaction and InnoDB row lock.
     *
     * Concurrency & Reset Mutual Exclusion Architecture (Phase 8):
     * 1. A transaction is started (or joined).
     * 2. If request_number is not set, an exclusive row lock on radiology_sequences (id=1)
     *    is acquired via SELECT current_number FROM radiology_sequences WHERE id = 1 FOR UPDATE.
     * 3. The sequence counter is incremented and assigned to request_number while holding the X-lock.
     * 4. parent::performInsert($query) executes the SQL INSERT on the exact same connection and transaction.
     * 5. The transaction commits, releasing the X-lock only AFTER the record has been physically inserted.
     * 6. If the INSERT fails or an exception occurs, the transaction rolls back, releasing the lock.
     *
     * Because RootAdminController::resetTransactions() acquires the exact same FOR UPDATE lock
     * on radiology_sequences (id=1) before deleting radiology records, an in-flight creation
     * holding the lock blocks reset, and an in-flight reset holding the lock blocks creation.
     */
    protected function performInsert(\Illuminate\Database\Eloquent\Builder $query)
    {
        if (!empty($this->request_number)) {
            return parent::performInsert($query);
        }

        $connection = $this->getConnection();

        return $connection->transaction(function () use ($query, $connection) {
            // 1. Acquire exclusive InnoDB row lock on singleton sequence row
            $seqRow = $connection->table('radiology_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if (!$seqRow) {
                // Self-heal singleton sequence row safely under transaction
                $maxNum = 0;
                $latest = $connection->selectOne(
                    "SELECT MAX(CAST(SUBSTRING(request_number, 5) AS UNSIGNED)) AS max_num " .
                    "FROM radiology_requests WHERE request_number REGEXP '^RAD-[0-9]+$'"
                );
                if ($latest && $latest->max_num !== null) {
                    $maxNum = (int)$latest->max_num;
                }
                $connection->statement(
                    "INSERT INTO radiology_sequences (id, current_number, created_at, updated_at) " .
                    "VALUES (1, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE current_number = GREATEST(current_number, VALUES(current_number))",
                    [$maxNum]
                );

                $seqRow = $connection->table('radiology_sequences')
                    ->where('id', 1)
                    ->lockForUpdate()
                    ->first();

                if (!$seqRow) {
                    throw new \RuntimeException("Failed to acquire sequence lock: sequence row could not be initialized.");
                }
            }

            // 2. Increment sequence counter while holding the exclusive lock
            $nextNumber = ((int)$seqRow->current_number) + 1;
            $connection->table('radiology_sequences')
                ->where('id', 1)
                ->update([
                    'current_number' => $nextNumber,
                    'updated_at'     => now(),
                ]);

            // 3. Assign allocated request number to model
            $this->request_number = 'RAD-' . str_pad((string)$nextNumber, 5, '0', STR_PAD_LEFT);

            // 4. Execute the SQL INSERT while STILL holding the exclusive row lock on radiology_sequences
            return parent::performInsert($query);
        });
    }

    /**
     * Atomically allocate the next RAD-XXXXX serial number using the dedicated
     * database sequence table under an exclusive InnoDB row lock.
     *
     * Maintained for direct caller compatibility and test access.
     */
    public static function generateRequestNumber(): string
    {
        $connection = \Illuminate\Support\Facades\DB::connection();

        return $connection->transaction(function () use ($connection) {
            $seqRow = $connection->table('radiology_sequences')
                ->where('id', 1)
                ->lockForUpdate()
                ->first();

            if (!$seqRow) {
                $maxNum = 0;
                $latest = $connection->selectOne(
                    "SELECT MAX(CAST(SUBSTRING(request_number, 5) AS UNSIGNED)) AS max_num " .
                    "FROM radiology_requests WHERE request_number REGEXP '^RAD-[0-9]+$'"
                );
                if ($latest && $latest->max_num !== null) {
                    $maxNum = (int)$latest->max_num;
                }
                $connection->statement(
                    "INSERT INTO radiology_sequences (id, current_number, created_at, updated_at) " .
                    "VALUES (1, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE current_number = GREATEST(current_number, VALUES(current_number))",
                    [$maxNum]
                );

                $seqRow = $connection->table('radiology_sequences')
                    ->where('id', 1)
                    ->lockForUpdate()
                    ->first();
            }

            $nextNumber = ((int)$seqRow->current_number) + 1;
            $connection->table('radiology_sequences')
                ->where('id', 1)
                ->update([
                    'current_number' => $nextNumber,
                    'updated_at'     => now(),
                ]);

            return 'RAD-' . str_pad((string)$nextNumber, 5, '0', STR_PAD_LEFT);
        });
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function technician()
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function admission()
    {
        return $this->belongsTo(Admission::class);
    }

    public function emergencyCase()
    {
        return $this->belongsTo(EmergencyCase::class, 'emergency_case_id');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function releaser()
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    /**
     * Scope radiology requests to records a Radiology Technician is authorized to view:
     * released, billed, and either unassigned or assigned to this technician via technician_id.
     */
    public function scopeVisibleToTechnician(Builder $query, User $user): Builder
    {
        return $query->where('is_released', true)
                     ->whereNotNull('bill_id')
                     ->where(function (Builder $q) use ($user) {
                         $q->where('technician_id', $user->id)
                           ->orWhereNull('technician_id');
                     });
    }

    public function serviceTypeLabel(): string
    {
        $type = RadiologyServiceType::where('code', $this->service_type)->first();
        if ($type) {
            return $type->name;
        }

        return match ($this->service_type) {
            'xray'       => 'X-Ray',
            'ultrasound' => 'Ultrasound',
            'ct_scan'    => 'CT Scan',
            'mri'        => 'MRI',
            'ecg'        => 'ECG',
            'echo'       => 'Echo',
            'other'      => 'Other',
            default      => ucfirst(str_replace('_', ' ', $this->service_type)),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending'     => 'bg-warning text-dark',
            'in_progress' => 'bg-info text-dark',
            'completed'   => 'bg-success',
            'cancelled'   => 'bg-danger',
            default       => 'bg-secondary',
        };
    }

    public function getPaymentStatusAttribute(): string
    {
        if (!$this->bill_id) {
            return 'na';
        }

        $bill = $this->relationLoaded('bill') ? $this->bill : $this->bill()->first();
        if (!$bill) {
            return 'na';
        }

        $status = strtolower((string) $bill->payment_status);
        if ($status === 'paid') {
            return 'paid';
        } elseif ($status === 'partial') {
            return 'partial';
        } else {
            return 'unpaid';
        }
    }
}
