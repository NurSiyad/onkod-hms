<?php
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$dbName = DB::connection()->getDatabaseName();
$tables = DB::select('SHOW TABLES');
$key = 'Tables_in_' . $dbName;
$tableNames = array_map(fn($t) => $t->$key, $tables);
sort($tableNames);

echo "DATABASE: $dbName\n";
echo "TOTAL TABLES: " . count($tableNames) . "\n\n";

foreach ($tableNames as $t) {
    $count = DB::table($t)->count();
    $cols = Schema::getColumnListing($t);
    echo str_pad($t, 38) . " | count: " . str_pad($count, 6) . " | cols: " . count($cols) . "\n";
}
