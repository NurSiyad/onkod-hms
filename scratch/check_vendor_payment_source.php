<?php
$vendorPaymentC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/VendorPaymentController.php');
echo "Searching for ErpJournalEntry or reverse in VendorPaymentController.php:" . PHP_EOL;
preg_match_all('/.*ErpJournalEntry.*/i', $vendorPaymentC, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($vendorPaymentC, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
