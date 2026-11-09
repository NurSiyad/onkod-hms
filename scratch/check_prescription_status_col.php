<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== CHECKING PRESCRIPTIONS STATUS COLUMN ===" . PHP_EOL;
$cols = DB::select("SHOW COLUMNS FROM prescriptions LIKE 'status'");
foreach ($cols as $c) {
    echo "Column: {$c->Field} | Type: {$c->Type} | Null: {$c->Null} | Default: {$c->Default}" . PHP_EOL;
}
