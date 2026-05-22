<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Paimame visus klausimus iš question_stats
$stmt = $pdo->query("SELECT id, question_text FROM question_stats");
$questions = $stmt->fetchAll();

$updated = 0;

foreach ($questions as $q) {
    // Ieškome šio klausimo JSON failuose
    $found = false;
    $testsDir = __DIR__ . '/tests';
    
    if (is_dir($testsDir)) {
        foreach (glob($testsDir . '/*.json') as $file) {
            $json = file_get_contents($file);
            $data = json_decode($json, true);
            
            if ($data && isset($data['questions'])) {
                foreach ($data['questions'] as $question) {
                    if ($question['question'] === $q['question_text']) {
                        // Radome! Atnaujiname options
                        $optionsJson = json_encode($question['options'], JSON_UNESCAPED_UNICODE);
                        $updateStmt = $pdo->prepare("
                            UPDATE question_stats 
                            SET options = :options 
                            WHERE id = :id
                        ");
                        $updateStmt->execute([
                            ':options' => $optionsJson,
                            ':id' => $q['id']
                        ]);
                        $updated++;
                        $found = true;
                        break 2;
                    }
                }
            }
        }
    }
}

echo "<h2>Atnaujinimas baigtas!</h2>";
echo "<p>Iš viso klausimų: " . count($questions) . "</p>";
echo "<p>Atnaujinta klausimų su tikrais options: $updated</p>";
echo "<p>Nepavyko rasti: " . (count($questions) - $updated) . "</p>";
?>