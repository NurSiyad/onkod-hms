<?php
$ao = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Observers/AccountingObserver.php');
echo "Searching for bill payment in AccountingObserver.php:" . PHP_EOL;
preg_match_all('/function.*bill.*pay.*/i', $ao, $matches);
foreach ($matches[0] as $m) echo "  $m" . PHP_EOL;
