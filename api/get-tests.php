<?php
header('Content-Type: application/json');

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/../data/database.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tests = [];
    
    // =========================
    // 1. JSON TESTAI (iš tests/ aplanko)
    // =========================
    $dir = __DIR__ . '/../tests';
    
    if (is_dir($dir)) {
        foreach (glob($dir . '/*.json') as $file) {
            $json = file_get_contents($file);
            $data = json_decode($json, true);
            
            if (!$data) continue;
            
            $tests[] = [
                "id" => basename($file, '.json'),
                "title" => $data["title"] ?? basename($file),
                "timeLimit" => $data["timeLimit"] ?? 30,
                "questions" => $data["questions"] ?? []
            ];
        }
    }
    
    // =========================
    // 2. ATSITIKTINIS 50 KLAUSIMŲ TESTAS
    // =========================
    
    // Pirmiausia surenkame VISUS klausimus iš visų JSON testų
    $allQuestions = [];
    $dir = __DIR__ . '/../tests';
    
    if (is_dir($dir)) {
        foreach (glob($dir . '/*.json') as $file) {
            $json = file_get_contents($file);
            $data = json_decode($json, true);
            
            if ($data && isset($data['questions'])) {
                foreach ($data['questions'] as $q) {
                    $allQuestions[] = [
                        "question" => $q["question"],
                        "image" => $q["image"] ?? "",
                        "options" => $q["options"],
                        "correct" => $q["correct"]
                    ];
                }
            }
        }
    }
    
    // Sumaišome ir paimame pirmus 50 (arba mažiau, jei iš viso mažiau)
    shuffle($allQuestions);
    $randomQuestions = array_slice($allQuestions, 0, 50);
    
    if (count($randomQuestions) > 0) {
        $randomTest = [
            "id" => "random_50",
            "title" => "🎲 50 Atsitiktinių klausimų testas",
            "timeLimit" => ceil(count($randomQuestions) / 1),
            "questions" => $randomQuestions
        ];
        $tests[] = $randomTest;
    }
    
    // =========================
    // 3. AUTO TESTAS iš question_stats (Sunkiausi klausimai)
    // =========================
    $stmt = $pdo->query("
        SELECT question_text, image, options, correct_answers, total_attempts, wrong_answers
        FROM question_stats
        WHERE total_attempts >= 1
        ORDER BY (wrong_answers * 1.0 / total_attempts) DESC
        LIMIT 30
    ");
    
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($rows) > 0) {
        $auto = [
            "id" => "auto_db",
            "title" => "🔥 Sunkiausi klausimai (iš statistikos)",
            "timeLimit" => 30,
            "questions" => []
        ];
        
        foreach ($rows as $r) {
            $options = json_decode($r["options"], true) ?: [];
            $correct = json_decode($r["correct_answers"], true) ?: [];
            
            if (empty($options)) continue;
            
            $auto["questions"][] = [
                "question" => $r["question_text"],
                "image" => $r["image"] ?? "",
                "options" => $options,
                "correct" => $correct
            ];
        }
        
        if (count($auto["questions"]) > 0) {
            $tests[] = $auto;
        }
    }
    
    echo json_encode([
        "success" => true,
        "tests" => $tests
    ], JSON_UNESCAPED_UNICODE);
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
?>