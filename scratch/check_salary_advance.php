<?php
$salaryAdvanceC = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/SalaryAdvanceController.php');
echo "Searching for editAccounts in SalaryAdvanceController.php:" . PHP_EOL;
preg_match_all('/.*editAccounts.*/i', $salaryAdvanceC, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($salaryAdvanceC, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
preg_match_all('/.*updateAccounts.*/i', $salaryAdvanceC, $matches2, PREG_OFFSET_CAPTURE);
foreach ($matches2[0] as $m) {
    $lineNum = substr_count(substr($salaryAdvanceC, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
