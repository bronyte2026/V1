<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("
        INSERT INTO attempts (user_id, test_title, total_questions, completed_at)
        VALUES (:user_id, :test_title, :total_questions, datetime('now'))
    ");
    
    $stmt->execute([
        ':user_id' => $input['user_id'],
        ':test_title' => $input['test_title'],
        ':total_questions' => $input['total_questions']
    ]);
    
    echo json_encode([
        'success' => true,
        'attempt_id' => $pdo->lastInsertId()
    ]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>