<?php
require 'c:/xampp/htdocs/Hospital Management 2/hms-app/vendor/autoload.php';
$app = require_once 'c:/xampp/htdocs/Hospital Management 2/hms-app/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$settings = \App\Models\Setting::pluck('value', 'key')->toArray();
echo "TOTAL SETTINGS: " . count($settings) . "\n";
print_r($settings);
