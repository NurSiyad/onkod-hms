<?php
$bc = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/BillController.php');
preg_match('/function pay\(/', $bc, $m, PREG_OFFSET_CAPTURE);
if ($m) {
    $lineNum = substr_count(substr($bc, 0, $m[0][1]), "\n") + 1;
    echo "function pay starts at line: $lineNum" . PHP_EOL;
}
