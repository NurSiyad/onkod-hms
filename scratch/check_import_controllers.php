<?php

echo "=== CHECKING CONTROLLERS FOR IMPORT (Item 17) ===" . PHP_EOL;

$patientC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/PatientController.php');
echo "PatientController has 'import': " . (str_contains(strtolower($patientC), 'import') ? 'YES' : 'NO') . PHP_EOL;

$vendorC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/VendorController.php');
echo "VendorController has 'import': " . (str_contains(strtolower($vendorC), 'import') ? 'YES' : 'NO') . PHP_EOL;

$staffC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/StaffController.php');
echo "StaffController has 'import': " . (str_contains(strtolower($staffC), 'import') ? 'YES' : 'NO') . PHP_EOL;
