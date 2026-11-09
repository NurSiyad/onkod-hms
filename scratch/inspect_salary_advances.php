<?php
require 'c:\xampp\htdocs\Hospital Management 2\hms-app\vendor\autoload.php';
$app = require_once 'c:\xampp\htdocs\Hospital Management 2\hms-app\bootstrap\app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Schema;

echo "=== SALARY ADVANCES COLUMNS ===\n";
print_r(Schema::getColumnListing('salary_advances'));
