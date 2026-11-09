<?php
$bc = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Http/Controllers/BillController.php');
echo "Searching for payment collection in BillController.php:" . PHP_EOL;
preg_match_all('/function.*pay.*/i', $bc, $matches);
foreach ($matches[0] as $m) echo "  $m" . PHP_EOL;
