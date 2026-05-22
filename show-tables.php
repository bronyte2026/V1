<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'");
while($table = $tables->fetch()) {
    echo "=== TABLE: {$table['name']} ===<br>";
    $cols = $pdo->query("PRAGMA table_info({$table['name']})");
    while($col = $cols->fetch()) {
        echo "{$col['name']} ({$col['type']})<br>";
    }
    echo "<br>";
}
?>