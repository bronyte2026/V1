<?php
header('Content-Type: application/json');

$databaseFile = '../data/database.sqlite';

try {
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $userId = $_GET['user_id'] ?? null;
    if (!$userId) {
        echo json_encode(['success' => false, 'error' => 'Nenurodytas vartotojas']);
        exit;
    }
    
    // Vartotojo statistika
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_attempts,
            AVG(percent) as avg_score,
            MAX(percent) as best_score
        FROM attempts
        WHERE user_id = :user_id AND percent IS NOT NULL
    ");
    $stmt->execute([':user_id' => $userId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Vieta tarp visų vartotojų (pagal vidurkį)
    $stmt = $pdo->query("
        SELECT 
            u.id,
            AVG(a.percent) as avg_score
        FROM users u
        LEFT JOIN attempts a ON u.id = a.user_id
        WHERE a.percent IS NOT NULL
        GROUP BY u.id
        ORDER BY avg_score DESC
    ");
    $ranking = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $rank = 1;
    foreach ($ranking as $r) {
        if ($r['id'] == $userId) break;
        $rank++;
    }
    
    echo json_encode([
        'success' => true,
        'total_attempts' => (int)($stats['total_attempts'] ?? 0),
        'avg_score' => round($stats['avg_score'] ?? 0, 1),
        'best_score' => round($stats['best_score'] ?? 0, 1),
        'rank' => $rank,
        'total_users' => count($ranking)
    ]);
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>