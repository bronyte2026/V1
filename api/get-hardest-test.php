<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
    
    // Pirmiausia patikrinkime ar yra duomenų
    $checkStmt = $pdo->query("SELECT COUNT(*) as count FROM question_stats WHERE total_attempts >= 1");
    $check = $checkStmt->fetch();
    
    if ($check['count'] == 0) {
        echo json_encode([
            "title" => "🔥 Sunkiausi klausimai",
            "timeLimit" => 30,
            "questions" => [],
            "message" => "Kol kas nėra pakankamai statistikos duomenų"
        ]);
        exit;
    }
    
    $stmt = $pdo->prepare("
        SELECT *
        FROM question_stats
        WHERE total_attempts >= 1
        ORDER BY (wrong_answers * 1.0 / total_attempts) DESC, total_attempts DESC
        LIMIT :limit
    ");
    
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $questions = [];
    
    foreach ($rows as $row) {
        // Dekoduojame options ir correct_answers
        $options = json_decode($row['options'], true);
        $correctIndexes = json_decode($row['correct_answers'], true);
        
        // Jei nėra options, bandome sukurti placeholder'ius (bet geriau taisyti šaltinį)
        if (!is_array($options) || empty($options)) {
            // Sukuriame laikinus options
            $options = ['Atsakymas 1', 'Atsakymas 2', 'Atsakymas 3', 'Atsakymas 4'];
        }
        
        if (!is_array($correctIndexes)) {
            $correctIndexes = [];
        }
        
        $questions[] = [
            "question" => $row['question_text'],
            "image" => $row['image'] ?? "",
            "options" => $options,
            "correct" => $correctIndexes,
            "stats" => [
                "totalAttempts" => (int)$row['total_attempts'],
                "wrongAnswers" => (int)$row['wrong_answers'],
                "successRate" => round((1 - $row['wrong_answers'] / max($row['total_attempts'], 1)) * 100)
            ]
        ];
    }
    
    echo json_encode([
        "title" => "🔥 Sunkiausi klausimai (iš statistikos)",
        "timeLimit" => 30,
        "questions" => $questions
    ], JSON_UNESCAPED_UNICODE);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        "error" => true,
        "message" => $e->getMessage()
    ]);
}
?>