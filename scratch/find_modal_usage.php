<?php
$dir = new RecursiveDirectoryIterator('c:/xampp/htdocs/Hospital Management 2/hms-app/resources');
$ite = new RecursiveIteratorIterator($dir);
foreach ($ite as $f) {
    if ($f->isFile() && str_ends_with($f->getFilename(), '.blade.php')) {
        $content = file_get_contents($f->getPathname());
        if (str_contains($content, 'open-new-sale-btn') || str_contains($content, 'newPharmacySaleModal')) {
            echo $f->getPathname() . PHP_EOL;
        }
    }
}
