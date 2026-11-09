<?php
$psc = file_get_contents('c:/xampp/htdocs/Hospital Management 2\hms-app/app/Http/Controllers/PharmacySaleController.php');
preg_match('/public function update\(/', $psc, $m, PREG_OFFSET_CAPTURE);
if ($m) {
    $lineNum = substr_count(substr($psc, 0, $m[0][1]), "\n") + 1;
    echo "update starts at line: $lineNum" . PHP_EOL;
}
