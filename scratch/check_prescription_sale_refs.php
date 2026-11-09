<?php
$files = [
    'resources/views/prescriptions/index.blade.php',
    'resources/views/prescriptions/show.blade.php',
    'resources/views/prescriptions/create.blade.php',
    'resources/views/prescriptions/edit.blade.php',
    'resources/views/pharmacy_sales/create.blade.php',
    'resources/views/pharmacy_sales/index.blade.php',
    'app/Http/Controllers/PharmacySaleController.php',
    'app/Http/Controllers/PrescriptionController.php',
];

foreach ($files as $file) {
    $full = 'c:/xampp/htdocs/Hospital Management 2/hms-app/' . $file;
    if (file_exists($full)) {
        $c = file_get_contents($full);
        $matches = [];
        if (preg_match_all('/(prescription|new pharmacy sale|open-new-sale|modalSaleForm)/i', $c, $m)) {
            echo "$file: matched " . count($m[0]) . " times\n";
        }
    }
}
