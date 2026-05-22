<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $stmt = $pdo->prepare("
        UPDATE attempts 
        SET correct_count = :correct_count,
            percent = :percent,
            time_taken = :time_taken,
            completed_at = datetime('now')
        WHERE id = :attempt_id
    ");
    
    $stmt->execute([
        ':correct_count' => $input['correct_count'],
        ':percent' => $input['percent'],
        ':time_taken' => $input['time_taken'],
        ':attempt_id' => $input['attempt_id']
    ]);
    
    echo json_encode(['success' => true]);
    
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>