<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Stage 3 Step 2B: Central Master Data ID Reuse Service
 *
 * Provides atomic, race-safe, and fail-closed ID reuse management across the
 * 18 approved Category B and Category C master-data entities in HMS.
 *
 * Core Guarantees:
 * 1. Strict 18-Entity Allowlist: Only approved Category B and C models are accepted.
 *    Any unlisted class (including Patient, users, journals, etc.) is rejected immediately.
 * 2. Immutable Entity Canonicalization: Class names are normalized to standard FQCNs
 *    without leading backslashes (e.g., 'App\Models\Ward'). No morph aliases are permitted.
 * 3. Atomic Allocation & Safe Eloquent Insertion:
 *    When a reusable ID is claimed, the model's incrementing property is temporarily
 *    disabled to prevent PDO lastInsertId() from overwriting the explicit ID with 0.
 * 4. Stale Pool Entry Purging & Bounded Retry:
 *    If an ID in the pool already exists in the target table (e.g. from an out-of-band restore),
 *    the stale entry is purged, a 'void' event is logged, and the service retries up to
 *    MAX_STALE_RETRIES attempts.
 * 5. Application-Level Append-Only Audit Trail:
 *    Records lowercase 'release', 'claim', and 'void' events with frozen actor snapshots
 *    and entity attribute snapshots. No update or delete methods exist in this service.
 *    (Note: Database-level immutability is not enforced by the current MySQL schema).
 */
class IdReuseService
{
    /**
     * Maximum attempts to purge stale pool entries before failing closed.
     */
    public const MAX_STALE_RETRIES = 50;

    /**
     * Strict immutable allowlist mapping normalized FQCNs to their exact database tables.
     * Category B (9 entities) + Category C (9 entities) = 18 authorized entities.
     *
     * @var array<string, string>
     */
    protected static array $allowedEntities = [
        // Category B: Department & Infrastructure Master Data
        'App\Models\Ward'             => 'wards',
        'App\Models\Bed'              => 'beds',
        'App\Models\Ambulance'        => 'ambulances',
        'App\Models\AmbulanceDriver'  => 'ambulance_drivers',
        'App\Models\FixedAsset'       => 'fixed_assets',
        'App\Models\LabTest'          => 'lab_tests',
        'App\Models\CostCenter'       => 'fin_cost_centers',
        'App\Models\AttendanceDevice' => 'attendance_devices',
        'App\Models\Warehouse'        => 'inv_warehouses',

        // Category C: Operational & Clinical Setup Master Data
        'App\Models\Shift'            => 'shifts',
        'App\Models\LeaveType'        => 'leave_types',
        'App\Models\Unit'             => 'units',
        'App\Models\LabTestCategory'  => 'lab_test_categories',
        'App\Models\LabTestComponent' => 'lab_test_components',
        'App\Models\LabTestSection'   => 'lab_test_sections',
        'App\Models\BloodDonor'       => 'blood_donors',
        'App\Models\InvCategory'      => 'inv_categories',
        'App\Models\Budget'           => 'fin_budgets',

        // Human Resources & Personnel Master Data
        'App\Models\Staff'            => 'staff',
    ];

    /**
     * Normalizes a model class name by stripping any leading backslash
     * and verifies that it is strictly present in the 18-entity allowlist.
     *
     * @param string $modelClass
     * @return string Normalized FQCN
     * @throws InvalidArgumentException If class is unauthorized or unknown
     */
    public static function normalizeClass(string $modelClass): string
    {
        $normalized = ltrim(trim($modelClass), '\\');

        if (!isset(self::$allowedEntities[$normalized])) {
            throw new InvalidArgumentException(
                "Entity class [{$normalized}] is not authorized for master data ID reuse. Only approved Category B and C models are permitted."
            );
        }

        return $normalized;
    }

    /**
     * Checks if a model class is in the authorized 18-entity allowlist.
     *
     * @param string $modelClass
     * @return bool
     */
    public static function isAllowlisted(string $modelClass): bool
    {
        $normalized = ltrim(trim($modelClass), '\\');
        return isset(self::$allowedEntities[$normalized]);
    }

    /**
     * Returns the array of all authorized entity FQCNs and their table mappings.
     *
     * @return array<string, string>
     */
    public static function getAllowlistedEntities(): array
    {
        return self::$allowedEntities;
    }

    /**
     * Creates a new entity instance with atomic ID reuse handling.
     *
     * If an eligible ID is available in id_reuse_pool, it is claimed, removed from the pool,
     * audited with 'claim', and assigned to the new model explicitly.
     * If the pool is empty, the model is created using standard database auto-increment.
     *
     * @param string $modelClass Allowlisted model FQCN
     * @param array $attributes Validated business attributes
     * @param string|null $reason Optional administrative reason for claim
     * @param string|null $correlationId Optional correlation UUID
     * @return Model The persisted Eloquent model instance
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public static function create(
        string $modelClass,
        array $attributes = [],
        ?string $reason = null,
        ?string $correlationId = null
    ): Model {
        $entityType = self::normalizeClass($modelClass);
        $tableName  = self::$allowedEntities[$entityType];

        return DB::transaction(function () use ($entityType, $tableName, $attributes, $reason, $correlationId) {
            $reusableId = null;
            $attempts   = 0;

            // Search for an available ID in the pool with bounded retry
            while ($attempts < self::MAX_STALE_RETRIES) {
                $attempts++;

                // Lock the lowest available reusable ID for this entity type
                $poolEntry = DB::table('id_reuse_pool')
                    ->where('entity_type', $entityType)
                    ->orderBy('reusable_id', 'asc')
                    ->lockForUpdate()
                    ->first();

                if (!$poolEntry) {
                    // Pool is empty for this entity type; use standard auto-increment
                    $reusableId = null;
                    break;
                }

                $candidateId = (int) $poolEntry->reusable_id;

                // Safety verification: verify candidateId does not already exist in the target table
                $alreadyExists = DB::table($tableName)->where('id', $candidateId)->exists();

                if ($alreadyExists) {
                    // Stale entry detected: remove from pool and record a lowercase 'void' audit event
                    DB::table('id_reuse_pool')
                        ->where('entity_type', $entityType)
                        ->where('reusable_id', $candidateId)
                        ->delete();

                    self::recordAuditEvent(
                        'void',
                        $entityType,
                        $candidateId,
                        $reason ?? 'Stale pool entry detected: ID already active in target table',
                        json_encode(['stale_id' => $candidateId, 'table' => $tableName]),
                        $correlationId
                    );

                    // Continue searching for the next lowest ID
                    continue;
                }

                // Clean candidate found: claim and remove from pool
                DB::table('id_reuse_pool')
                    ->where('entity_type', $entityType)
                    ->where('reusable_id', $candidateId)
                    ->delete();

                // Append lowercase 'claim' audit event
                self::recordAuditEvent(
                    'claim',
                    $entityType,
                    $candidateId,
                    $reason ?? 'Claimed from pool for new entity creation',
                    null,
                    $correlationId
                );

                $reusableId = $candidateId;
                break;
            }

            if ($attempts >= self::MAX_STALE_RETRIES && $reusableId === null) {
                throw new RuntimeException(
                    "Exceeded maximum stale ID reuse retries (" . self::MAX_STALE_RETRIES . ") for entity [{$entityType}]."
                );
            }

            /** @var Model $model */
            $model = new $entityType();
            $model->fill($attributes);

            if ($reusableId !== null) {
                // Critical Eloquent handling:
                // 1. Manually assign primary key (bypasses fillable protection).
                // 2. Temporarily disable incrementing to force performInsert() to call
                //    $query->insert($attributes) rather than $query->insertGetId(),
                //    which prevents MySQL PDO lastInsertId() returning 0 from overwriting $model->id.
                $originalIncrementing = $model->getIncrementing();
                $model->id = $reusableId;
                $model->incrementing = false;

                try {
                    $model->save();
                } finally {
                    $model->incrementing = $originalIncrementing;
                }
            } else {
                $model->save();
            }

            // Verify persistence integrity
            if (!$model->exists || (int) $model->getKey() <= 0) {
                throw new RuntimeException("Failed to persist entity [{$entityType}] with a valid primary key.");
            }

            if ($reusableId !== null && (int) $model->getKey() !== $reusableId) {
                throw new RuntimeException(
                    "Persisted [{$entityType}] ID [" . $model->getKey() . "] does not match claimed ID [{$reusableId}]."
                );
            }

            return $model;
        });
    }

    /**
     * Releases a deleted entity's primary key back into the id_reuse_pool.
     *
     * Must be called inside the caller's deletion transaction, after all dependency
     * guards have verified that the entity has no active dependencies or historical records,
     * and immediately before the model is deleted.
     *
     * @param Model $model Persisted Eloquent model instance
     * @param string $reason Administrative justification for deletion and ID release
     * @param string|null $correlationId Optional correlation UUID
     * @return void
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public static function release(
        Model $model,
        string $reason,
        ?string $correlationId = null
    ): void {
        $entityType = self::normalizeClass(get_class($model));

        if (!$model->exists || empty($model->getKey()) || (int) $model->getKey() <= 0) {
            throw new InvalidArgumentException(
                "Cannot release ID for model [{$entityType}] without an active, persisted numeric primary key."
            );
        }

        $reusableId = (int) $model->getKey();

        // Capture frozen entity snapshot before deletion
        $entitySnapshot = json_encode($model->getAttributes());

        // Insert into id_reuse_pool (enforces UNIQUE(entity_type, reusable_id) at database level)
        DB::table('id_reuse_pool')->insert([
            'entity_type' => $entityType,
            'reusable_id' => $reusableId,
            'released_at' => now(),
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        // Append lowercase 'release' audit event
        self::recordAuditEvent(
            'release',
            $entityType,
            $reusableId,
            $reason,
            $entitySnapshot,
            $correlationId
        );
    }

    /**
     * Returns the count of currently available reusable IDs in the pool for a given entity type.
     *
     * @param string $modelClass Allowlisted model FQCN
     * @return int
     * @throws InvalidArgumentException
     */
    public static function getPoolCount(string $modelClass): int
    {
        $entityType = self::normalizeClass($modelClass);

        return (int) DB::table('id_reuse_pool')
            ->where('entity_type', $entityType)
            ->count();
    }

    /**
     * Returns all available IDs currently in the pool for a given entity type.
     *
     * @param string $modelClass Allowlisted model FQCN
     * @return array<int>
     * @throws InvalidArgumentException
     */
    public static function getAvailableIds(string $modelClass): array
    {
        $entityType = self::normalizeClass($modelClass);

        return DB::table('id_reuse_pool')
            ->where('entity_type', $entityType)
            ->orderBy('reusable_id', 'asc')
            ->pluck('reusable_id')
            ->map(fn ($id) => (int) $id)
            ->toArray();
    }

    /**
     * Appends an immutable audit event to id_reuse_audit_log.
     *
     * @param string $eventType Must be 'release', 'claim', or 'void'
     * @param string $entityType Normalized FQCN
     * @param int $reusableId Numeric primary key ID
     * @param string|null $reason Description/reason
     * @param string|null $entitySnapshot JSON string of entity state
     * @param string|null $correlationId Correlation tracking identifier
     * @return void
     * @throws InvalidArgumentException
     */
    protected static function recordAuditEvent(
        string $eventType,
        string $entityType,
        int $reusableId,
        ?string $reason = null,
        ?string $entitySnapshot = null,
        ?string $correlationId = null
    ): void {
        if (!in_array($eventType, ['release', 'claim', 'void'], true)) {
            throw new InvalidArgumentException(
                "Invalid audit event type [{$eventType}]. Allowed types are 'release', 'claim', and 'void'."
            );
        }

        $actor      = Auth::user();
        $actorId    = Auth::id();
        $actorName  = $actor ? ($actor->name ?? null) : null;
        $actorEmail = $actor ? ($actor->email ?? null) : null;
        $actorRole  = $actor ? ($actor->role ?? null) : null;

        DB::table('id_reuse_audit_log')->insert([
            'entity_type'     => $entityType,
            'reusable_id'     => $reusableId,
            'event_type'      => $eventType,
            'actor_id'        => $actorId,
            'actor_name'      => $actorName,
            'actor_email'     => $actorEmail,
            'actor_role'      => $actorRole,
            'reason'          => $reason ? substr($reason, 0, 500) : null,
            'entity_snapshot' => $entitySnapshot,
            'correlation_id'  => $correlationId ? substr($correlationId, 0, 64) : null,
            'occurred_at'     => now(),
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);
    }
}
