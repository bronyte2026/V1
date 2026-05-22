<?php

header('Content-Type: application/json');

require_once 'db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode([
        "success" => false,
        "message" => "No data"
    ]);
    exit;
}

try {

    $question = $data['question'] ?? '';
    $image = $data['image'] ?? '';
    $options = $data['options'] ?? [];
    $correct = $data['correct'] ?? [];
    $isCorrect = $data['isCorrect'] ?? false;

    if (!$question) {
        throw new Exception("Missing question");
    }

    $check = $db->prepare("
        SELECT id, total_attempts, wrong_answers
        FROM question_stats
        WHERE question = :question
    ");

    $check->bindValue(':question', $question, SQLITE3_TEXT);

    $existing = $check->execute()->fetchArray(SQLITE3_ASSOC);

    if ($existing) {

        $total = $existing['total_attempts'] + 1;

        $wrong = $existing['wrong_answers'];

        if (!$isCorrect) {
            $wrong++;
        }

        $update = $db->prepare("
            UPDATE question_stats
            SET
                total_attempts = :total,
                wrong_answers = :wrong,
                image = :image,
                options = :options,
                correct_answers = :correct_answers
            WHERE id = :id
        ");

        $update->bindValue(':total', $total, SQLITE3_INTEGER);
        $update->bindValue(':wrong', $wrong, SQLITE3_INTEGER);
        $update->bindValue(':image', $image, SQLITE3_TEXT);
        $update->bindValue(':options', json_encode($options), SQLITE3_TEXT);
        $update->bindValue(':correct_answers', json_encode($correct), SQLITE3_TEXT);
        $update->bindValue(':id', $existing['id'], SQLITE3_INTEGER);

        $update->execute();

    } else {

        $insert = $db->prepare("
            INSERT INTO question_stats (
                question,
                image,
                options,
                correct_answers,
                total_attempts,
                wrong_answers
            )
            VALUES (
                :question,
                :image,
                :options,
                :correct_answers,
                :total_attempts,
                :wrong_answers
            )
        ");

        $insert->bindValue(':question', $question, SQLITE3_TEXT);
        $insert->bindValue(':image', $image, SQLITE3_TEXT);
        $insert->bindValue(':options', json_encode($options), SQLITE3_TEXT);
        $insert->bindValue(':correct_answers', json_encode($correct), SQLITE3_TEXT);
        $insert->bindValue(':total_attempts', 1, SQLITE3_INTEGER);
        $insert->bindValue(':wrong_answers', $isCorrect ? 0 : 1, SQLITE3_INTEGER);

        $insert->execute();
    }

    echo json_encode([
        "success" => true
    ]);

} catch (Exception $e) {

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}