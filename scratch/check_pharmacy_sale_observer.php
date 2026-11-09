<?php
$ao = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Observers/AccountingObserver.php');
echo "Searching for PharmacySale in AccountingObserver.php:" . PHP_EOL;
preg_match_all('/.*PharmacySale.*/i', $ao, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($ao, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
