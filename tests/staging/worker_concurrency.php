<?php
/**
 * HMS Stage 2I: Reliable MySQL InnoDB Concurrency Verification Harness — Worker Process
 *
 * File: tests/staging/worker_concurrency.php
 * Target: hospital_management_test (Disposable staging database only)
 *
 * Scenarios:
 *  - Scenario A: Worker attempts to insert an import batch for a locked parent device.
 *                Blocks on InnoDB X-lock, resumes after parent deletion, and fails with Error 1452.
 *  - Scenario B: Worker inserts an import batch and biometric punch log, holding an open
 *                transaction with an S-lock on parent device. Waits for parent thread to block
 *                in LOCK WAIT, then commits to release lock.
 */

// Disable output buffering
while (ob_get_level()) {
    ob_end_clean();
}

$shortopts = "";
$longopts = [
    "scenario:",
    "device-id:",
    "run-id:",
    "db:",
    "parent-thread-id::",
    "host::",
    "port::",
    "user::",
    "pass::",
];
$options = getopt($shortopts, $longopts);

$scenario       = $options['scenario'] ?? 'A';
$deviceId       = isset($options['device-id']) ? (int)$options['device-id'] : 0;
$runId          = $options['run-id'] ?? substr(bin2hex(random_bytes(4)), 0, 8);
$db             = $options['db'] ?? '';
$parentThreadId = isset($options['parent-thread-id']) ? (int)$options['parent-thread-id'] : 0;
$host           = $options['host'] ?? '127.0.0.1';
$port           = $options['port'] ?? '3306';
$user           = $options['user'] ?? 'root';
$pass           = $options['pass'] ?? '';

// 1. Strict Target Database Guard
if ($db !== 'hospital_management_test') {
    fwrite(STDERR, "REFUSED: Target database must be exactly 'hospital_management_test'. Given: '$db'\n");
    exit(99);
}

if ($deviceId <= 0) {
    fwrite(STDERR, "REFUSED: Valid positive --device-id is required.\n");
    exit(98);
}

// 2. Establish Independent PDO Connection
try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "DB_CONNECTION_FAILED: " . $e->getMessage() . "\n");
    exit(97);
}

// Double-check active database name from server (D3 fix)
$activeDb = $pdo->query("SELECT DATABASE()")->fetchColumn();
if ($activeDb !== 'hospital_management_test') {
    fwrite(STDERR, "REFUSED: Server active database is '$activeDb', expected 'hospital_management_test'. Aborting.\n");
    exit(99);
}

// Verify Foreign Keys are strictly enabled
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

// 3. Emit Worker MySQL Thread ID to Orchestrator
$threadId = (int)$pdo->query("SELECT CONNECTION_ID()")->fetchColumn();
echo "THREAD_ID:{$threadId}\n";
flush();

$prefix = "hms_conc_{$runId}_";

// =========================================================================
// SCENARIO A: Worker attempts child insert on locked parent device
// =========================================================================
if ($scenario === 'A') {
    // A1. Signal readiness to orchestrator via advisory lock
    $readyLock = $pdo->query("SELECT GET_LOCK('{$prefix}worker_ready', 10)")->fetchColumn();
    if ($readyLock != 1) {
        fwrite(STDERR, "FAILED_ACQUIRE_READY_LOCK\n");
        exit(96);
    }
    echo "WORKER_READY\n";
    flush();

    // A2. Wait for orchestrator to acquire parent X-lock and release the gate
    $gateLock = $pdo->query("SELECT GET_LOCK('{$prefix}gate', 15)")->fetchColumn();
    if ($gateLock != 1) {
        fwrite(STDERR, "FAILED_ACQUIRE_GATE_LOCK\n");
        exit(95);
    }
    // Release the gate lock immediately so parent knows we passed (D4 fix)
    $gateRel = $pdo->query("SELECT RELEASE_LOCK('{$prefix}gate')")->fetchColumn();
    if ($gateRel != 1) {
        fwrite(STDERR, "FAILED_RELEASE_GATE_LOCK\n");
        exit(95);
    }

    // A3. Attempt to insert attendance_import_batches referencing the locked parent device
    // This query WILL block inside InnoDB waiting on the parent's X-lock!
    try {
        $pdo->beginTransaction();
        $batchRef = "IMP-TEST-A-{$runId}";
        $stmt = $pdo->prepare("
            INSERT INTO attendance_import_batches (
                batch_reference,
                attendance_device_id,
                uploaded_filename,
                file_hash,
                date_range_start,
                date_range_end,
                total_rows,
                new_punches,
                duplicate_punches,
                matched_punches,
                unmapped_punches,
                conflict_records,
                imported_attendances,
                status,
                created_at,
                updated_at
            ) VALUES (
                :batch_ref,
                :device_id,
                'staging_test.csv',
                :file_hash,
                '2026-11-01',
                '2026-11-06',
                1,
                1,
                0,
                1,
                0,
                0,
                0,
                'committed',
                NOW(),
                NOW()
            )
        ");
        $stmt->execute([
            ':batch_ref'  => $batchRef,
            ':device_id'  => $deviceId,
            ':file_hash'  => hash('sha256', "batch_a_{$runId}"),
        ]);

        // If parent deletion committed, this code must NEVER be reached!
        $pdo->commit();
        echo "RESULT:UNEXPECTED_COMMIT\n";
        flush();
        exit(1);

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Check for exact MySQL Error 1452 (foreign key constraint fails)
        $errorCode = $e->errorInfo[1] ?? 0;
        if ($errorCode == 1452) {
            echo "RESULT:EXPECTED_FK_FAIL_1452\n";
            flush();
            exit(0);
        } else {
            echo "RESULT:UNEXPECTED_ERROR:" . $errorCode . ":" . $e->getMessage() . "\n";
            flush();
            exit(2);
        }
    }
}

// =========================================================================
// SCENARIO B: Worker inserts history first and holds S-lock
// =========================================================================
elseif ($scenario === 'B') {
    if ($parentThreadId <= 0) {
        fwrite(STDERR, "REFUSED: Scenario B requires a positive --parent-thread-id\n");
        exit(94);
    }

    try {
        $pdo->beginTransaction();

        // B1. Insert Attendance Import Batch
        $batchRef = "IMP-TEST-B-{$runId}";
        $stmtBatch = $pdo->prepare("
            INSERT INTO attendance_import_batches (
                batch_reference,
                attendance_device_id,
                uploaded_filename,
                file_hash,
                date_range_start,
                date_range_end,
                total_rows,
                new_punches,
                duplicate_punches,
                matched_punches,
                unmapped_punches,
                conflict_records,
                imported_attendances,
                status,
                created_at,
                updated_at
            ) VALUES (
                :batch_ref,
                :device_id,
                'staging_test_b.csv',
                :file_hash,
                '2026-11-01',
                '2026-11-06',
                1,
                1,
                0,
                1,
                0,
                0,
                0,
                'committed',
                NOW(),
                NOW()
            )
        ");
        $stmtBatch->execute([
            ':batch_ref' => $batchRef,
            ':device_id' => $deviceId,
            ':file_hash' => hash('sha256', "batch_b_{$runId}"),
        ]);
        $batchId = (int)$pdo->lastInsertId();

        // B2. Insert Biometric Punch Log
        $rawHash = hash('sha256', "punch_{$deviceId}_USER_{$runId}_20261106080000");
        $stmtPunch = $pdo->prepare("
            INSERT INTO biometric_punch_logs (
                attendance_import_batch_id,
                attendance_device_id,
                external_user_id,
                punch_time,
                punch_date,
                punch_time_only,
                punch_state,
                raw_hash,
                mapping_status,
                created_at,
                updated_at
            ) VALUES (
                :batch_id,
                :device_id,
                :user_id,
                '2026-11-06 08:00:00',
                '2026-11-06',
                '08:00:00',
                'in',
                :raw_hash,
                'matched',
                NOW(),
                NOW()
            )
        ");
        $stmtPunch->execute([
            ':batch_id'  => $batchId,
            ':device_id' => $deviceId,
            ':user_id'   => "U-{$runId}",
            ':raw_hash'  => $rawHash,
        ]);

        // Transaction is OPEN and holds InnoDB S-lock on parent device
        echo "WORKER_INSERTED\n";
        flush();

        // B3. Wait until orchestrator parent thread enters LOCK WAIT
        $parentBlocked = false;
        $maxAttempts = 100; // 100 * 50ms = 5.0 seconds
        for ($i = 0; $i < $maxAttempts; $i++) {
            usleep(50000); // 50ms
            $stmtTrx = $pdo->prepare("
                SELECT trx_state 
                FROM information_schema.innodb_trx 
                WHERE trx_mysql_thread_id = :parent_tid
            ");
            $stmtTrx->execute([':parent_tid' => $parentThreadId]);
            $trxState = $stmtTrx->fetchColumn();

            if ($trxState === 'LOCK WAIT') {
                $parentBlocked = true;
                break;
            }
        }

        if (!$parentBlocked) {
            $pdo->rollBack();
            echo "RESULT:PARENT_LOCK_WAIT_NOT_OBSERVED\n";
            flush();
            exit(3);
        }

        echo "PARENT_BLOCKED_CONFIRMED\n";
        flush();

        // B4. Commit the transaction to release S-lock and unblock the parent
        $pdo->commit();
        echo "RESULT:WORKER_COMMITTED\n";
        flush();
        exit(0);

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo "RESULT:WORKER_EXCEPTION:" . $e->getMessage() . "\n";
        flush();
        exit(4);
    }
} else {
    fwrite(STDERR, "UNKNOWN_SCENARIO: '$scenario'\n");
    exit(93);
}
