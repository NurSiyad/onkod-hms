<?php
$vendorC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/VendorController.php');
echo "Searching for 303000 or 302000 in VendorController.php:" . PHP_EOL;
preg_match_all('/.*30[23]000.*/i', $vendorC, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($vendorC, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
