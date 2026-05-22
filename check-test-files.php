<?php
$dir = __DIR__ . '/tests';
echo "<h2>Testų failai:</h2>";
foreach (glob($dir . '/*.json') as $file) {
    $name = basename($file);
    $size = filesize($file);
    echo "- $name (" . round($size/1024, 1) . " KB)<br>";
}
?>