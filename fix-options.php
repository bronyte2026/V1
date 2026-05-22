<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Paimame klausimus, kurie turi tuščius options
$stmt = $pdo->query("SELECT id, question_text, options FROM question_stats WHERE options = '[]' OR options IS NULL OR options = '' LIMIT 10");
$rows = $stmt->fetchAll();

echo "<h2>Klausimai su tuščiais options:</h2>";
foreach ($rows as $row) {
    echo "<p>ID: {$row['id']} - " . htmlspecialchars(substr($row['question_text'], 0, 50)) . "...</p>";
}

if (count($rows) == 0) {
    echo "<p style='color:green'>✅ Visi klausimai turi options!</p>";
} else {
    echo "<p>⚠️ Reikia užpildyti options laukus šiems klausimams</p>";
}
?>