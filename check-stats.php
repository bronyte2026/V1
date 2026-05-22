<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h2>Duomenų bazės statistika</h2>";

// Kiek bandymų?
$result = $pdo->query("SELECT COUNT(*) as count FROM attempts");
$row = $result->fetch();
echo "<p>📊 Bandymų skaičius: " . $row['count'] . "</p>";

// Kiek atsakymų?
$result = $pdo->query("SELECT COUNT(*) as count FROM question_responses");
$row = $result->fetch();
echo "<p>📝 Atsakymų skaičius: " . $row['count'] . "</p>";

// Kiek klausimų statistikoje?
$result = $pdo->query("SELECT COUNT(*) as count FROM question_stats");
$row = $result->fetch();
echo "<p>📋 Klausimų statistikoje: " . $row['count'] . "</p>";

// Kelios paskutinės atsakymų eilutės
echo "<h3>Paskutiniai 5 atsakymai:</h3>";
$stmt = $pdo->query("SELECT id, question_text, user_answers, correct_answers, is_correct FROM question_responses ORDER BY id DESC LIMIT 5");
while ($row = $stmt->fetch()) {
    echo "<pre>";
    print_r($row);
    echo "</pre><hr>";
}
?>