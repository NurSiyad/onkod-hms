<?php
$psc = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/PharmacySaleController.php');
echo "Searching for postSaleJournalEntries in PharmacySaleController.php:" . PHP_EOL;
preg_match_all('/function postSaleJournalEntries.*/i', $psc, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($psc, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
