<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$result = $pdo->query("SELECT COUNT(*) as count FROM question_stats");
$total = $result->fetch();

echo "Iš viso klausimų question_stats: " . $total['count'] . "<br>";

$result = $pdo->query("SELECT question_text, total_attempts FROM question_stats LIMIT 5");
echo "<pre>";
while ($row = $result->fetch()) {
    echo $row['question_text'] . " -> bandymų: " . $row['total_attempts'] . "\n";
}
echo "</pre>";
?>