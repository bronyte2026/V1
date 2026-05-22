<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$result = $pdo->query("SELECT completed_at FROM attempts ORDER BY id DESC LIMIT 5");
echo "<h2>Laikas duomenų bazėje:</h2>";
while ($row = $result->fetch()) {
    echo $row['completed_at'] . "<br>";
}

echo "<h2>PHP serverio laikas:</h2>";
echo date('Y-m-d H:i:s') . "<br>";

echo "<h2>Lietuvos laikas (Europe/Vilnius):</h2>";
date_default_timezone_set('Europe/Vilnius');
echo date('Y-m-d H:i:s') . "<br>";
?>