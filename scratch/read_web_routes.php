<?php
$webRoutes = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/routes/web.php');

echo "=== PLAIN TEXT ROUTE INSPECTION ===" . PHP_EOL;

echo "1. Pharmacy Sales routes:" . PHP_EOL;
preg_match_all('/Route::.*pharmacy_sale.*/i', $webRoutes, $m1);
foreach ($m1[0] as $r) echo "  $r" . PHP_EOL;

echo PHP_EOL . "2. Import routes:" . PHP_EOL;
preg_match_all('/Route::.*import.*/i', $webRoutes, $m2);
foreach ($m2[0] as $r) echo "  $r" . PHP_EOL;

echo PHP_EOL . "3. Role routes:" . PHP_EOL;
preg_match_all('/Route::.*role.*/i', $webRoutes, $m3);
foreach ($m3[0] as $r) echo "  $r" . PHP_EOL;

echo PHP_EOL . "4. Bill payment routes:" . PHP_EOL;
preg_match_all('/Route::.*bill.*payment.*/i', $webRoutes, $m4);
foreach ($m4[0] as $r) echo "  $r" . PHP_EOL;
