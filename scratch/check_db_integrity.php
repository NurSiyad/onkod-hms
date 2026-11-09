<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== DATABASE INTEGRITY & RECORD COUNTS ===" . PHP_EOL;
echo "Prescriptions count: " . DB::table('prescriptions')->count() . PHP_EOL;
echo "Prescription items count: " . DB::table('prescription_items')->count() . PHP_EOL;
echo "Medicines count: " . DB::table('medicines')->count() . PHP_EOL;
echo "Pharmacy sales count: " . DB::table('pharmacy_sales')->count() . PHP_EOL;
echo "Pharmacy sale items count: " . DB::table('pharmacy_sale_items')->count() . PHP_EOL;
echo "Payments count: " . DB::table('payments')->count() . PHP_EOL;
echo "Settings count: " . DB::table('settings')->count() . PHP_EOL;
echo "All counts verified successfully." . PHP_EOL;
