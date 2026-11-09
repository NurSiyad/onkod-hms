<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

$records = Appointment::select('id', 'appointment_date', 'staff_id', 'token_card_no')->get();
echo "Total appointments: " . $records->count() . "\n";
foreach ($records as $r) {
    echo "ID: {$r->id}, Date: {$r->appointment_date}, Staff: {$r->staff_id}, Token: {$r->token_card_no}\n";
}

$indexes = DB::select("SHOW INDEX FROM appointments");
echo "\nCurrent indexes on appointments:\n";
foreach ($indexes as $idx) {
    echo "Key_name: {$idx->Key_name}, Column_name: {$idx->Column_name}, Non_unique: {$idx->Non_unique}\n";
}
