<?php
$maternityModel = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/app/Models/Maternity.php');
echo "Searching for BadgeAttribute in Maternity.php:" . PHP_EOL;
preg_match_all('/.*BadgeAttribute.*/i', $maternityModel, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($maternityModel, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
