<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$databaseFile = '../data/database.sqlite';

// Funkcija kuri nustato ar dabar vasaros laikas Lietuvoje
function isSummerTime($date = null) {
    if ($date === null) $date = time();
    $year = date('Y', $date);
    
    // Paskutinis kovo sekmadienis (vasaros laiko pradžia)
    $lastSundayMarch = strtotime("last Sunday of March $year");
    // Paskutinis spalio sekmadienis (vasaros laiko pabaiga)
    $lastSundayOctober = strtotime("last Sunday of October $year");
    
    return ($date >= $lastSundayMarch && $date < $lastSundayOctober);
}

// Funkcija konvertuoti laiką į Lietuvos laiką
function toLithuaniaTime($datetime) {
    $timestamp = strtotime($datetime);
    if ($timestamp === false) return $datetime;
    
    // Pridedame valandų skirtumą
    $hoursToAdd = isSummerTime($timestamp) ? 3 : 2;
    return date('Y-m-d H:i:s', $timestamp + ($hoursToAdd * 3600));
}

try {
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Visi vartotojai + jų bandymai
    $stmt = $pdo->query("
        SELECT u.id, u.name, u.created_at,
               COUNT(a.id) as attempts_count,
               AVG(a.percent) as avg_percent,
               MAX(a.percent) as best_score
        FROM users u
        LEFT JOIN attempts a ON u.id = a.user_id
        GROUP BY u.id
        ORDER BY u.name ASC
    ");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Paskutiniai 20 bandymų
    $stmt = $pdo->query("
        SELECT a.*, u.name 
        FROM attempts a
        JOIN users u ON a.user_id = u.id
        ORDER BY a.completed_at DESC 
        LIMIT 20
    ");
    $recentAttempts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Konvertuojame laiką
    foreach ($recentAttempts as &$attempt) {
        if (!empty($attempt['completed_at'])) {
            $attempt['completed_at'] = toLithuaniaTime($attempt['completed_at']);
        }
    }

    foreach ($users as &$user) {
        if (!empty($user['created_at'])) {
            $user['created_at'] = toLithuaniaTime($user['created_at']);
        }
    }

    echo json_encode([
        'success' => true,
        'users' => $users,
        'recent_attempts' => $recentAttempts
    ], JSON_UNESCAPED_UNICODE);

} catch(Exception $e) {
    echo json_encode([
        'success' => false, 
        'error' => $e->getMessage()
    ]);
}
?>