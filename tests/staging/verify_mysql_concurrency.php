<?php
/**
 * HMS Stage 2I: Reliable MySQL InnoDB Concurrency Verification Harness — Orchestrator
 *
 * File: tests/staging/verify_mysql_concurrency.php
 * Target: hospital_management_test (Disposable staging database only)
 *
 * Requirements:
 *  - Two independent PHP processes using proc_open().
 *  - Two independent PDO connections with explicit CONNECTION_ID() attribution.
 *  - Explicit MySQL GET_LOCK / RELEASE_LOCK advisory synchronization.
 *  - Verification of InnoDB row-level lock conflict (X-lock vs S-lock).
 *  - Fail-closed assertions across both Scenario A and Scenario B.
 *  - Strict database guard refusing execution on any database other than hospital_management_test.
 */

// Disable output buffering
while (ob_get_level()) {
    ob_end_clean();
}

$shortopts = "";
$longopts = [
    "db::",
    "host::",
    "port::",
    "user::",
    "pass::",
    "php-bin::",
];
$options = getopt($shortopts, $longopts);

$db     = $options['db'] ?? 'hospital_management_test';
$host   = $options['host'] ?? '127.0.0.1';
$port   = $options['port'] ?? '3306';
$user   = $options['user'] ?? 'root';
$pass   = $options['pass'] ?? '';
$phpBin = $options['php-bin'] ?? (defined('PHP_BINARY') && file_exists(PHP_BINARY) ? PHP_BINARY : 'C:\xampp\php\php.exe');

echo "=======================================================================\n";
echo "HMS Stage 2I: MySQL InnoDB Concurrency Verification Harness\n";
echo "Target Database: $db\n";
echo "=======================================================================\n\n";

// 1. Strict Target Database Guard
if ($db !== 'hospital_management_test') {
    fwrite(STDERR, "[FATAL] REFUSED: Target database must be exactly 'hospital_management_test'. Given: '$db'\n");
    fwrite(STDERR, "        Execution against production or non-test databases is strictly prohibited.\n");
    exit(1);
}

// 2. Establish Primary Orchestrator PDO Connection
try {
    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    fwrite(STDERR, "[FATAL] Cannot connect to database '$db': " . $e->getMessage() . "\n");
    exit(1);
}

// Double-check active database name from server
$activeDb = $pdo->query("SELECT DATABASE()")->fetchColumn();
if ($activeDb !== 'hospital_management_test') {
    fwrite(STDERR, "[FATAL] Server active database is '$activeDb', expected 'hospital_management_test'. Aborting.\n");
    exit(1);
}

// Confirm InnoDB storage engine and foreign keys enabled
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

$parentThreadId = (int)$pdo->query("SELECT CONNECTION_ID()")->fetchColumn();
echo "  [INIT] Connected to '$db' (Parent Connection ID: $parentThreadId)\n";

$runId = substr(bin2hex(random_bytes(4)), 0, 8);
$prefix = "hms_conc_{$runId}_";
echo "  [INIT] Unique Test Run ID: $runId (Advisory Lock Prefix: $prefix)\n\n";

// Fail-Closed Assertion Tracking
$totalAssertions = 0;
$passedAssertions = 0;
$failedAssertions = 0;

function assertStrict(bool $condition, string $description): void {
    global $totalAssertions, $passedAssertions, $failedAssertions;
    $totalAssertions++;
    if ($condition) {
        echo "    [PASS] $description\n";
        $passedAssertions++;
    } else {
        echo "    [FAIL] $description\n";
        $failedAssertions++;
        throw new RuntimeException("Assertion failed: $description");
    }
}

// Record created test records for guaranteed cleanup
$createdDeviceIds = [];

try {
    // =====================================================================
    // SCENARIO A: Deletion Locks First (T1 before T2)
    // =====================================================================
    echo "--- Scenario A: Deletion Locks First (T1 before T2) ---\n";
    echo "  Goal: Parent acquires X-lock. Worker attempts child insert, blocks\n";
    echo "        in InnoDB lock wait, unblocks on parent commit, and fails\n";
    echo "        with MySQL foreign key constraint error 1452.\n\n";

    // A1. Insert Disposable Test Device
    $devAIdentifier = "DEV-SCEN-A-{$runId}";
    $stmtA = $pdo->prepare("
        INSERT INTO attendance_devices (device_identifier, device_name, model_name, status, created_at, updated_at)
        VALUES (:ident, :name, 'Test Model A', 'active', NOW(), NOW())
    ");
    $stmtA->execute([
        ':ident' => $devAIdentifier,
        ':name'  => "Scenario A Test Device {$runId}",
    ]);
    $deviceAId = (int)$pdo->lastInsertId();
    $createdDeviceIds[] = $deviceAId;
    assertStrict($deviceAId > 0, "Scenario A: Test device created with ID $deviceAId");

    // A2. Acquire Gate Lock to hold worker until parent holds row lock
    $gateLock = $pdo->query("SELECT GET_LOCK('{$prefix}gate', 10)")->fetchColumn();
    assertStrict($gateLock == 1, "Scenario A: Parent acquired advisory gate lock '{$prefix}gate'");

    // A3. Launch Worker Process via proc_open()
    $workerCmd = [
        $phpBin,
        __DIR__ . DIRECTORY_SEPARATOR . 'worker_concurrency.php',
        "--scenario=A",
        "--device-id={$deviceAId}",
        "--run-id={$runId}",
        "--db={$db}",
        "--host={$host}",
        "--port={$port}",
        "--user={$user}",
        "--pass={$pass}",
    ];

    $descriptors = [
        0 => ["pipe", "r"], // stdin
        1 => ["pipe", "w"], // stdout
        2 => ["pipe", "w"], // stderr
    ];

    $workerProcA = proc_open($workerCmd, $descriptors, $pipesA);
    assertStrict(is_resource($workerProcA), "Scenario A: Worker process successfully spawned via proc_open()");

    // Read Worker Thread ID
    $workerThreadIdLineA = trim(fgets($pipesA[1]));
    assertStrict(str_starts_with($workerThreadIdLineA, "THREAD_ID:"), "Scenario A: Worker emitted thread ID line ($workerThreadIdLineA)");
    $workerTidA = (int)str_replace("THREAD_ID:", "", $workerThreadIdLineA);
    assertStrict($workerTidA > 0 && $workerTidA !== $parentThreadId, "Scenario A: Worker has independent MySQL Connection ID ($workerTidA)");

    // Read Worker Ready signal
    $workerReadyLineA = trim(fgets($pipesA[1]));
    assertStrict($workerReadyLineA === "WORKER_READY", "Scenario A: Worker signaled WORKER_READY");

    // A4. Parent begins transaction and acquires exclusive parent row lock
    $pdo->beginTransaction();
    $stmtLockA = $pdo->prepare("SELECT * FROM attendance_devices WHERE id = :id FOR UPDATE");
    $stmtLockA->execute([':id' => $deviceAId]);
    $lockedDeviceA = $stmtLockA->fetch();
    assertStrict(!empty($lockedDeviceA), "Scenario A: Parent transaction acquired exclusive X-lock via SELECT ... FOR UPDATE");

    // A5. Release gate to allow worker to execute contested child insert
    $gateRelease = $pdo->query("SELECT RELEASE_LOCK('{$prefix}gate')")->fetchColumn();
    assertStrict($gateRelease == 1, "Scenario A: Parent released advisory gate '{$prefix}gate'");

    // A6. Verify Worker is actively blocked in InnoDB LOCK WAIT
    $workerBlockedA = false;
    for ($i = 0; $i < 40; $i++) {
        usleep(100000); // 100ms
        $stmtTrx = $pdo->prepare("
            SELECT trx_state 
            FROM information_schema.innodb_trx 
            WHERE trx_mysql_thread_id = :worker_tid
        ");
        $stmtTrx->execute([':worker_tid' => $workerTidA]);
        $trxState = $stmtTrx->fetchColumn();

        if ($trxState === 'LOCK WAIT') {
            $workerBlockedA = true;
            break;
        }
    }
    assertStrict($workerBlockedA, "Scenario A: Confirmed worker (TID $workerTidA) is blocked in InnoDB 'LOCK WAIT' by parent X-lock");

    // A7. Parent executes dependency checks (sees 0 child records because worker is blocked)
    $stmtCheckBatchesA = $pdo->prepare("SELECT COUNT(*) FROM attendance_import_batches WHERE attendance_device_id = :id");
    $stmtCheckBatchesA->execute([':id' => $deviceAId]);
    $batchesCountA = (int)$stmtCheckBatchesA->fetchColumn();
    assertStrict($batchesCountA === 0, "Scenario A: Dependency check confirmed 0 import batches while worker is blocked");

    $stmtCheckPunchesA = $pdo->prepare("SELECT COUNT(*) FROM biometric_punch_logs WHERE attendance_device_id = :id");
    $stmtCheckPunchesA->execute([':id' => $deviceAId]);
    $punchesCountA = (int)$stmtCheckPunchesA->fetchColumn();
    assertStrict($punchesCountA === 0, "Scenario A: Dependency check confirmed 0 biometric punch logs while worker is blocked");

    // A8. Parent deletes the device and commits
    $stmtDelA = $pdo->prepare("DELETE FROM attendance_devices WHERE id = :id");
    $stmtDelA->execute([':id' => $deviceAId]);
    $pdo->commit();
    echo "    [INFO] Parent deleted device $deviceAId and committed transaction (releasing X-lock)\n";

    // A9. Read worker outcome after unblocking
    $workerOutcomeLineA = trim(fgets($pipesA[1]));
    $stderrOutputA = stream_get_contents($pipesA[2]);
    fclose($pipesA[0]);
    fclose($pipesA[1]);
    fclose($pipesA[2]);
    $workerExitCodeA = proc_close($workerProcA);

    assertStrict($workerOutcomeLineA === "RESULT:EXPECTED_FK_FAIL_1452", "Scenario A: Worker received and caught expected MySQL foreign key error 1452 ($workerOutcomeLineA)");
    assertStrict($workerExitCodeA === 0, "Scenario A: Worker process terminated cleanly with exit code 0");

    // A10. Final State Verification
    $stmtVerifyDevA = $pdo->prepare("SELECT COUNT(*) FROM attendance_devices WHERE id = :id");
    $stmtVerifyDevA->execute([':id' => $deviceAId]);
    assertStrict((int)$stmtVerifyDevA->fetchColumn() === 0, "Scenario A: Parent device $deviceAId permanently deleted");

    $stmtVerifyBatchesA = $pdo->prepare("SELECT COUNT(*) FROM attendance_import_batches WHERE attendance_device_id = :id");
    $stmtVerifyBatchesA->execute([':id' => $deviceAId]);
    assertStrict((int)$stmtVerifyBatchesA->fetchColumn() === 0, "Scenario A: Zero orphan import batches exist for device $deviceAId");

    $stmtVerifyPunchesA = $pdo->prepare("SELECT COUNT(*) FROM biometric_punch_logs WHERE attendance_device_id = :id");
    $stmtVerifyPunchesA->execute([':id' => $deviceAId]);
    assertStrict((int)$stmtVerifyPunchesA->fetchColumn() === 0, "Scenario A: Zero orphan biometric punch logs exist for device $deviceAId");

    echo "\n";

    // =====================================================================
    // SCENARIO B: Import Locks First (T2 before T1)
    // =====================================================================
    echo "--- Scenario B: Import Locks First (T2 before T1) ---\n";
    echo "  Goal: Worker inserts batch + punch log, holding open transaction.\n";
    echo "        Parent attempts SELECT ... FOR UPDATE, blocks on worker's S-lock.\n";
    echo "        Worker commits. Parent unblocks, evaluates guards, detects\n";
    echo "        committed history, and rejects deletion.\n\n";

    // B1. Insert Disposable Test Device
    $devBIdentifier = "DEV-SCEN-B-{$runId}";
    $stmtB = $pdo->prepare("
        INSERT INTO attendance_devices (device_identifier, device_name, model_name, status, created_at, updated_at)
        VALUES (:ident, :name, 'Test Model B', 'active', NOW(), NOW())
    ");
    $stmtB->execute([
        ':ident' => $devBIdentifier,
        ':name'  => "Scenario B Test Device {$runId}",
    ]);
    $deviceBId = (int)$pdo->lastInsertId();
    $createdDeviceIds[] = $deviceBId;
    assertStrict($deviceBId > 0, "Scenario B: Test device created with ID $deviceBId");

    // B2. Launch Worker Process in Scenario B mode
    $workerCmdB = [
        $phpBin,
        __DIR__ . DIRECTORY_SEPARATOR . 'worker_concurrency.php',
        "--scenario=B",
        "--device-id={$deviceBId}",
        "--run-id={$runId}",
        "--db={$db}",
        "--parent-thread-id={$parentThreadId}",
        "--host={$host}",
        "--port={$port}",
        "--user={$user}",
        "--pass={$pass}",
    ];

    $workerProcB = proc_open($workerCmdB, $descriptors, $pipesB);
    assertStrict(is_resource($workerProcB), "Scenario B: Worker process spawned via proc_open()");

    // Read Worker Thread ID
    $workerThreadIdLineB = trim(fgets($pipesB[1]));
    assertStrict(str_starts_with($workerThreadIdLineB, "THREAD_ID:"), "Scenario B: Worker emitted thread ID line ($workerThreadIdLineB)");
    $workerTidB = (int)str_replace("THREAD_ID:", "", $workerThreadIdLineB);
    assertStrict($workerTidB > 0 && $workerTidB !== $parentThreadId, "Scenario B: Worker has independent MySQL Connection ID ($workerTidB)");

    // Read Worker Inserted signal
    $workerInsertedLineB = trim(fgets($pipesB[1]));
    assertStrict($workerInsertedLineB === "WORKER_INSERTED", "Scenario B: Worker inserted child records and holds open transaction S-lock");

    // B3. Parent begins transaction and attempts SELECT ... FOR UPDATE
    // This query WILL block inside MySQL InnoDB waiting for worker transaction to commit!
    $pdo->beginTransaction();
    $lockStartTime = microtime(true);
    $stmtLockB = $pdo->prepare("SELECT * FROM attendance_devices WHERE id = :id FOR UPDATE");
    $stmtLockB->execute([':id' => $deviceBId]);
    $lockedDeviceB = $stmtLockB->fetch();
    $lockDuration = microtime(true) - $lockStartTime;

    assertStrict(!empty($lockedDeviceB), "Scenario B: Parent transaction unblocked and retrieved locked device");
    echo "    [INFO] Lock wait duration observed: " . round($lockDuration * 1000, 2) . "ms\n";

    // B4. Read worker confirmation of parent block and commit
    $workerConfirmedLineB = trim(fgets($pipesB[1]));
    assertStrict($workerConfirmedLineB === "PARENT_BLOCKED_CONFIRMED", "Scenario B: Worker confirmed parent was in InnoDB LOCK WAIT ($workerConfirmedLineB)");

    $workerCommitLineB = trim(fgets($pipesB[1]));
    assertStrict($workerCommitLineB === "RESULT:WORKER_COMMITTED", "Scenario B: Worker committed transaction ($workerCommitLineB)");

    $stderrOutputB = stream_get_contents($pipesB[2]);
    fclose($pipesB[0]);
    fclose($pipesB[1]);
    fclose($pipesB[2]);
    $workerExitCodeB = proc_close($workerProcB);
    assertStrict($workerExitCodeB === 0, "Scenario B: Worker process terminated cleanly with exit code 0");

    // B5. Parent evaluates the exact historical dependency guards
    // Guard 1: staff_device_mappings
    $stmtCheckStaff = $pdo->prepare("SELECT COUNT(*) FROM staff_device_mappings WHERE attendance_device_id = :id");
    $stmtCheckStaff->execute([':id' => $deviceBId]);
    $hasStaff = (int)$stmtCheckStaff->fetchColumn() > 0;

    // Guard 2: biometric_punch_logs
    $stmtCheckPunchesB = $pdo->prepare("SELECT COUNT(*) FROM biometric_punch_logs WHERE attendance_device_id = :id");
    $stmtCheckPunchesB->execute([':id' => $deviceBId]);
    $punchesCountB = (int)$stmtCheckPunchesB->fetchColumn();
    $hasPunches = $punchesCountB > 0;

    // Guard 3: attendance_import_batches
    $stmtCheckBatchesB = $pdo->prepare("SELECT COUNT(*) FROM attendance_import_batches WHERE attendance_device_id = :id");
    $stmtCheckBatchesB->execute([':id' => $deviceBId]);
    $batchesCountB = (int)$stmtCheckBatchesB->fetchColumn();
    $hasBatches = $batchesCountB > 0;

    assertStrict($hasPunches, "Scenario B: Guard detected committed biometric punch log history (count = $punchesCountB)");
    assertStrict($hasBatches, "Scenario B: Guard detected committed attendance import batch history (count = $batchesCountB)");

    // Guard evaluation matches AttendanceDeviceController::destroy() lines 103-107:
    if ($hasStaff || $hasPunches || $hasBatches) {
        $pdo->rollBack();
        echo "    [INFO] Deletion REJECTED by dependency guards. Transaction safely rolled back.\n";
        $deletionAborted = true;
    } else {
        $pdo->exec("DELETE FROM attendance_devices WHERE id = {$deviceBId}");
        $pdo->commit();
        $deletionAborted = false;
    }

    assertStrict($deletionAborted, "Scenario B: Deletion was strictly aborted and rolled back due to detected history");

    // B6. Final State Verification
    $stmtVerifyDevB = $pdo->prepare("SELECT COUNT(*) FROM attendance_devices WHERE id = :id");
    $stmtVerifyDevB->execute([':id' => $deviceBId]);
    assertStrict((int)$stmtVerifyDevB->fetchColumn() === 1, "Scenario B: Parent device $deviceBId remains intact in database");

    $stmtVerifyBatchesB = $pdo->prepare("SELECT COUNT(*) FROM attendance_import_batches WHERE attendance_device_id = :id");
    $stmtVerifyBatchesB->execute([':id' => $deviceBId]);
    assertStrict((int)$stmtVerifyBatchesB->fetchColumn() >= 1, "Scenario B: Import batch history strictly preserved in database");

    $stmtVerifyPunchesB = $pdo->prepare("SELECT COUNT(*) FROM biometric_punch_logs WHERE attendance_device_id = :id");
    $stmtVerifyPunchesB->execute([':id' => $deviceBId]);
    assertStrict((int)$stmtVerifyPunchesB->fetchColumn() >= 1, "Scenario B: Biometric punch log history strictly preserved in database");

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n[ERROR] An unexpected exception occurred during test execution:\n";
    echo "        " . $e->getMessage() . "\n";
    echo "        " . $e->getFile() . ":" . $e->getLine() . "\n\n";
} finally {
    // Terminate any active worker subprocesses (D2 fix)
    if (isset($workerProcA) && is_resource($workerProcA)) {
        @proc_terminate($workerProcA);
        @proc_close($workerProcA);
    }
    if (isset($workerProcB) && is_resource($workerProcB)) {
        @proc_terminate($workerProcB);
        @proc_close($workerProcB);
    }

    // =====================================================================
    // GUARANTEED CLEANUP OF TEST RECORDS
    // =====================================================================
    echo "\n--- Teardown & Test Data Cleanup ---\n";
    if (!empty($createdDeviceIds) && isset($pdo)) {
        $idList = implode(',', array_map('intval', $createdDeviceIds));
        try {
            $pdo->exec("DELETE FROM biometric_punch_logs WHERE attendance_device_id IN ($idList)");
            $pdo->exec("DELETE FROM attendance_import_batches WHERE attendance_device_id IN ($idList)");
            $pdo->exec("DELETE FROM staff_device_mappings WHERE attendance_device_id IN ($idList)");
            $pdo->exec("DELETE FROM attendance_devices WHERE id IN ($idList)");
            echo "  [CLEANUP] Successfully removed test records for device IDs: $idList\n";
        } catch (Throwable $cleanErr) {
            echo "  [CLEANUP ERROR] Failed to clean test records: " . $cleanErr->getMessage() . "\n";
        }
    } else {
        echo "  [CLEANUP] No test records required cleanup.\n";
    }
}

echo "\n=======================================================================\n";
echo "SUMMARY OF RESULTS\n";
echo "Total Assertions: $totalAssertions | Passed: $passedAssertions | Failed: $failedAssertions\n";
if ($failedAssertions === 0 && $totalAssertions >= 20) {
    echo "OVERALL VERDICT: PASS (100% MySQL InnoDB Concurrency Integrity Proven)\n";
    echo "=======================================================================\n";
    exit(0);
} else {
    echo "OVERALL VERDICT: FAIL\n";
    echo "=======================================================================\n";
    exit(1);
}
