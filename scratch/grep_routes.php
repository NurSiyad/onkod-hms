<?php
$dir = new RecursiveDirectoryIterator('c:/xampp/htdocs/Hospital Management 2/hms-app/resources/views');
$ite = new RecursiveIteratorIterator($dir);
$matches = [];
foreach ($ite as $file) {
    if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
        $content = file_get_contents($file->getPathname());
        if (stripos($content, 'pharmacy_sales.create') !== false) {
            $matches[] = $file->getPathname();
        }
    }
}
echo "Files with pharmacy_sales.create:\n";
print_r($matches);
