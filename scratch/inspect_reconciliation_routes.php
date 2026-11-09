<?php

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Route;

echo "=== INSPECTING ROUTES FOR ITEMS 4, 17, 18, 27 ===" . PHP_EOL . PHP_EOL;

$routes = collect(Route::getRoutes())->map(function($r) {
    return [
        'uri' => $r->uri(),
        'methods' => implode('|', $r->methods()),
        'action' => $r->getActionName(),
        'name' => $r->getName(),
    ];
});

echo "--- 1. Routes matching 'pharmacy_sales' or 'collect' (Item 4) ---" . PHP_EOL;
$item4Routes = $routes->filter(fn($r) => str_contains($r['uri'], 'pharmacy') && (str_contains($r['uri'], 'collect') || str_contains($r['uri'], 'payment')));
foreach ($item4Routes as $r) {
    echo "  [{$r['methods']}] {$r['uri']} -> {$r['action']} ({$r['name']})" . PHP_EOL;
}
if ($item4Routes->isEmpty()) {
    echo "  NO payment collection route found for pharmacy sales." . PHP_EOL;
}

echo PHP_EOL . "--- 2. Routes matching 'import' (Item 17) ---" . PHP_EOL;
$importRoutes = $routes->filter(fn($r) => str_contains($r['uri'], 'import'));
foreach ($importRoutes as $r) {
    echo "  [{$r['methods']}] {$r['uri']} -> {$r['action']} ({$r['name']})" . PHP_EOL;
}

echo PHP_EOL . "--- 3. Routes matching 'roles' (Item 27) ---" . PHP_EOL;
$roleRoutes = $routes->filter(fn($r) => str_contains($r['uri'], 'role'));
foreach ($roleRoutes as $r) {
    echo "  [{$r['methods']}] {$r['uri']} -> {$r['action']} ({$r['name']})" . PHP_EOL;
}

echo PHP_EOL . "--- 4. Checking BillPaymentController destroy (Item 18) ---" . PHP_EOL;
$paymentRoutes = $routes->filter(fn($r) => str_contains($r['uri'], 'bill_payment') || str_contains($r['uri'], 'bill-payment') || str_contains($r['uri'], 'payments'));
foreach ($paymentRoutes as $r) {
    echo "  [{$r['methods']}] {$r['uri']} -> {$r['action']} ({$r['name']})" . PHP_EOL;
}
