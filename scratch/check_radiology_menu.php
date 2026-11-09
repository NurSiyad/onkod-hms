<?php
$appBlade = file_get_contents('c:/xampp/htdocs/Hospital Management 2/hms-app/resources/views/layouts/app.blade.php');
echo "Searching for radiology_service_types in app.blade.php:" . PHP_EOL;
preg_match_all('/.*radiology_service_types.*/i', $appBlade, $matches, PREG_OFFSET_CAPTURE);
foreach ($matches[0] as $m) {
    $lineNum = substr_count(substr($appBlade, 0, $m[1]), "\n") + 1;
    echo "Line $lineNum: " . trim($m[0]) . PHP_EOL;
}
