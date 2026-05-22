<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$stmt = $pdo->prepare("
    SELECT question_text, options, correct_answers
    FROM question_stats
    WHERE total_attempts >= 1
    LIMIT 5
");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$questions = [];
foreach ($rows as $row) {
    $questions[] = [
        "question" => $row['question_text'],
        "options" => json_decode($row['options'], true),
        "correct" => json_decode($row['correct_answers'], true)
    ];
}

echo json_encode([
    "title" => "🔥 Sunkiausi klausimai",
    "timeLimit" => 30,
    "questions" => $questions
], JSON_UNESCAPED_UNICODE);
?>