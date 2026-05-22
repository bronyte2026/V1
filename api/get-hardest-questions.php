<?php
date_default_timezone_set('Europe/Vilnius');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$databaseFile = '../data/database.sqlite';

try {

    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("
        SELECT 
            qr.question_text,
            qr.image,
            qr.correct_answers,
            qs.options,
            COUNT(*) as total_attempts,
            SUM(CASE WHEN qr.is_correct = 0 THEN 1 ELSE 0 END) as wrong_count,
            ROUND((SUM(CASE WHEN qr.is_correct = 1 THEN 1 ELSE 0 END) * 100.0) / COUNT(*), 1) as success_rate,
            a.test_title as test_name
        FROM question_responses qr
        LEFT JOIN attempts a ON qr.attempt_id = a.id
        LEFT JOIN question_stats qs ON qr.question_text = qs.question_text
        GROUP BY qr.question_text
        HAVING total_attempts >= 2
        ORDER BY success_rate ASC
        LIMIT 50
    ");

    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Konvertuojame options ir correct_answers iš JSON jei reikia
    foreach ($questions as &$q) {
        if ($q['options']) {
            $q['options'] = json_decode($q['options'], true);
        }
        if ($q['correct_answers']) {
            $q['correct_answers'] = json_decode($q['correct_answers'], true);
        }
    }

    echo json_encode([
        'success' => true,
        'questions' => $questions
    ], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {

    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>