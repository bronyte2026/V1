<?php
    date_default_timezone_set('Europe/Vilnius');
// api/get-or-create-user.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$databaseFile = '../data/database.sqlite';

try {
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents('php://input'), true);
    $name = trim($data['name'] ?? '');

    if (empty($name)) {
        echo json_encode(['success' => false, 'error' => 'Vardas negali būti tuščias']);
        exit;
    }

    // Patikriname ar toks vartotojas jau yra
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE name = ?");
    $stmt->execute([$name]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Vartotojas jau egzistuoja
        echo json_encode([
            'success' => true,
            'user_id' => $user['id'],
            'name' => $user['name'],
            'message' => 'Vartotojas rastas'
        ]);
    } else {
        // Sukuriame naują vartotoją
      $created_at = date('Y-m-d H:i:s');

$stmt = $pdo->prepare("
    INSERT INTO users (name, created_at)
    VALUES (?, ?)
");

$stmt->execute([$name, $created_at]);
        
        echo json_encode([
            'success' => true,
            'user_id' => $pdo->lastInsertId(),
            'name' => $name,
            'message' => 'Vartotojas sukurtas'
        ]);
    }

} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>