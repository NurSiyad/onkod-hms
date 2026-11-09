<?php
define('BASE_PATH', 'C:/xampp/htdocs/Hospital Management 2/hms-app');
require BASE_PATH . '/vendor/autoload.php';
$app = require BASE_PATH . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    $h = view('partials.print_header', ['title' => 'REPORT'])->render();
    echo "print_header length: " . strlen($h) . "\n";
    $f = view('partials.print_footer')->render();
    echo "print_footer length: " . strlen($f) . "\n";
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
