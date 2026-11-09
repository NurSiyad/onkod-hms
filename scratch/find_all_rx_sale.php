<?php
$dirs = [
    'c:/xampp/htdocs/Hospital Management 2/hms-app/app',
    'c:/xampp/htdocs/Hospital Management 2/hms-app/resources/views',
];

$keywords = ['open-new-sale-btn', 'newPharmacySaleModal', 'modalSaleForm', 'prescription_id'];

foreach ($dirs as $dir) {
    $ite = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($ite as $f) {
        if ($f->isFile() && (str_ends_with($f->getFilename(), '.php') || str_ends_with($f->getFilename(), '.blade.php'))) {
            $content = file_get_contents($f->getPathname());
            foreach ($keywords as $kw) {
                if (stripos($content, $kw) !== false) {
                    echo "Found '$kw' in: " . $f->getPathname() . "\n";
                }
            }
        }
    }
}
