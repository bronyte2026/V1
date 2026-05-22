<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $input = json_decode(file_get_contents('php://input'), true);
    $id = $input['id'] ?? null;
    
    if (!$id) {
        echo json_encode(['success' => false, 'error' => 'Nenurodytas vartotojo ID']);
        exit;
    }
    
    // Ištriname vartotojo atsakymus
    $pdo->prepare("DELETE FROM question_responses WHERE attempt_id IN (SELECT id FROM attempts WHERE user_id = ?)")->execute([$id]);
    // Ištriname vartotojo bandymus
    $pdo->prepare("DELETE FROM attempts WHERE user_id = ?")->execute([$id]);
    // Ištriname vartotoją
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    
    echo json_encode(['success' => true]);
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>