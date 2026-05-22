<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Išsaugome atsakymą
    $stmt = $pdo->prepare("
        INSERT INTO question_responses (attempt_id, question_text, image, user_answers, correct_answers, is_correct)
        VALUES (:attempt_id, :question_text, :image, :user_answers, :correct_answers, :is_correct)
    ");
    
    $stmt->execute([
        ':attempt_id' => $input['attempt_id'],
        ':question_text' => $input['question_text'],
        ':image' => $input['image'],
        ':user_answers' => $input['user_answers'],
        ':correct_answers' => $input['correct_answers'],
        ':is_correct' => $input['is_correct']
    ]);
    
    // Atnaujiname question_stats lentelę
    $checkStmt = $pdo->prepare("
        SELECT id FROM question_stats WHERE question_text = :question_text
    ");
    $checkStmt->execute([':question_text' => $input['question_text']]);
    
    if ($checkStmt->fetch()) {
        // Atnaujiname esamą įrašą
        $updateStmt = $pdo->prepare("
            UPDATE question_stats 
            SET total_attempts = total_attempts + 1,
                wrong_answers = wrong_answers + :wrong_add,
                last_updated = datetime('now')
            WHERE question_text = :question_text
        ");
        $updateStmt->execute([
            ':wrong_add' => ($input['is_correct'] ? 0 : 1),
            ':question_text' => $input['question_text']
        ]);
    } else {
        // Sukuriame naują įrašą
        $insertStmt = $pdo->prepare("
            INSERT INTO question_stats (question_text, image, options, correct_answers, total_attempts, wrong_answers)
            VALUES (:question_text, :image, :options, :correct_answers, 1, :wrong_answers)
        ");
        $insertStmt->execute([
            ':question_text' => $input['question_text'],
            ':image' => $input['image'],
            ':options' => json_encode(['Atsakymas 1', 'Atsakymas 2', 'Atsakymas 3', 'Atsakymas 4']), // Laikinas
            ':correct_answers' => $input['correct_answers'],
            ':wrong_answers' => ($input['is_correct'] ? 0 : 1)
        ]);
    }
    
    echo json_encode(['success' => true]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>