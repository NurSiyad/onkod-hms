<?php
// Worker script for multi-process Staff IdReuseService concurrency testing
require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\Staff;
use App\Services\IdReuseService;

$opts = getopt('', ['worker-id:', 'lock-name:']);
$workerId = $opts['worker-id'] ?? 1;
$lockName = $opts['lock-name'] ?? 'hms_staff_conc_barrier';

$host = config('database.connections.mysql.host', '127.0.0.1');
$port = config('database.connections.mysql.port', 3306);
$user = config('database.connections.mysql.username') ?: 'root';
$pass = config('database.connections.mysql.password') ?: '';

config(['database.default' => 'mysql_test']);
config(['database.connections.mysql_test' => [
    'driver' => 'mysql',
    'host' => $host,
    'port' => $port,
    'database' => 'hospital_management_test',
    'username' => $user,
    'password' => $pass,
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
]]);
DB::purge('mysql');
DB::purge('mysql_test');

$pdo = DB::connection()->getPdo();

// Wait for orchestrator signal via advisory lock barrier
$stmt = $pdo->prepare("SELECT GET_LOCK(?, 15)");
$stmt->execute([$lockName]);
$acquired = $stmt->fetchColumn();

// Release barrier lock immediately
$pdo->prepare("SELECT RELEASE_LOCK(?)")->execute([$lockName]);

try {
    $model = IdReuseService::create(Staff::class, [
        'first_name'        => "ConcStaffFirst{$workerId}",
        'last_name'         => "ConcStaffLast{$workerId}",
        'email'             => "conc_staff_{$workerId}_" . uniqid() . "@hms.test",
        'phone'             => "07110000" . rand(10, 99),
        'designation'       => "Nurse",
        'department_id'     => null,
        'basic_salary'      => 3500.00,
        'has_system_access' => false,
        'status'            => 1,
    ], "Worker {$workerId} concurrent staff service call");

    echo json_encode([
        'status'     => 'SUCCESS',
        'worker_id'  => (int)$workerId,
        'created_id' => (int)$model->id,
        'exists'     => $model->exists,
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'status'    => 'ERROR',
        'worker_id' => (int)$workerId,
        'message'   => $e->getMessage(),
    ]);
}
