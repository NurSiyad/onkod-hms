<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Prescription;
use App\Models\PrescriptionItem;

$prescriptions = Prescription::with('items')->get();
echo "Total Prescriptions: " . $prescriptions->count() . "\n";
echo "Total PrescriptionItems: " . PrescriptionItem::count() . "\n\n";

foreach ($prescriptions as $p) {
    echo "ID: {$p->id} | Number: {$p->prescription_number} | Patient: {$p->patient_id} | Status: {$p->status}\n";
    echo "Medicines Text:\n" . $p->medicines . "\n";
    echo "Structured Items (" . $p->items->count() . "):\n";
    foreach ($p->items as $item) {
        echo "  - Item ID: {$item->id}, Med ID: {$item->medicine_id}, Name: {$item->medication_name}, Qty: {$item->quantity}, Freq: {$item->frequency}, Route: {$item->route_instruction}\n";
    }
    echo "--------------------------------------------------------\n";
}
