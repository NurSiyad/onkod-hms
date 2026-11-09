<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== VERIFY REMEDIATED IMPLEMENTATION ===" . PHP_EOL . PHP_EOL;

// 1. Confirm database counts are unchanged
echo "1. Checking database record counts:" . PHP_EOL;
echo "  - Prescriptions: " . DB::table('prescriptions')->count() . PHP_EOL;
echo "  - Prescription items: " . DB::table('prescription_items')->count() . PHP_EOL;
echo "  - Medicines: " . DB::table('medicines')->count() . PHP_EOL;
echo "  - Pharmacy sales: " . DB::table('pharmacy_sales')->count() . PHP_EOL;
echo "  - Pharmacy sale items: " . DB::table('pharmacy_sale_items')->count() . PHP_EOL;

// 2. Read index.blade.php directly and verify the remediated JavaScript is present
echo PHP_EOL . "2. Verifying source code in index.blade.php:" . PHP_EOL;
$bladeContent = file_get_contents(__DIR__ . '/../resources/views/prescriptions/index.blade.php');

$checks = [
    'leadStrengthMatch check present' => strpos($bladeContent, 'leadStrengthMatch') !== false,
    'totalDays course calculation present' => strpos($bladeContent, 'totalDays = daysMatch') !== false,
    'doseMatch administration calculation present' => strpos($bladeContent, 'doseMatch = details.match') !== false,
    'twice daily / three times daily frequency check present' => strpos($bladeContent, 'twice\\s*daily') !== false,
    'prefixMatch takes precedence before duration' => strpos($bladeContent, 'if (prefixMatch)') < strpos($bladeContent, 'else if (totalDays > 0)'),
];

$allPassed = true;
foreach ($checks as $desc => $passed) {
    if ($passed) {
        echo "  [PASS] $desc" . PHP_EOL;
    } else {
        echo "  [FAIL] $desc" . PHP_EOL;
        $allPassed = false;
    }
}

echo PHP_EOL . "=== OVERALL STATUS: " . ($allPassed ? "VERIFIED SUCCESSFULLY" : "VERIFICATION FAILED") . " ===" . PHP_EOL;
