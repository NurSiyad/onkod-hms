<?php
$ao = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Observers/AccountingObserver.php');
preg_match('/function postBillPayment\(/', $ao, $m, PREG_OFFSET_CAPTURE);
if ($m) {
    $lineNum = substr_count(substr($ao, 0, $m[0][1]), "\n") + 1;
    echo "postBillPayment starts at line: $lineNum" . PHP_EOL;
}
