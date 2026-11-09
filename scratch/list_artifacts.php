<?php
$dir = 'C:/Users/hp/.gemini/antigravity/brain/099d8f62-322d-4b9e-a865-247c1136d2f5';
$files = scandir($dir);
foreach ($files as $f) {
    if (str_ends_with($f, '.md')) {
        echo $f . PHP_EOL;
    }
}
