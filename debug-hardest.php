<?php
$pdo = new PDO('sqlite:data/database.sqlite');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "<h1>Detali hardest test debug'as</h1>";

// 1. Patikriname ar apskritai yra klausimų question_stats
$stmt = $pdo->query("SELECT COUNT(*) as count FROM question_stats");
$total = $stmt->fetch();
echo "<p>1. Iš viso klausimų question_stats: " . $total['count'] . "</p>";

// 2. Patikriname ar yra klausimų su total_attempts >= 1
$stmt = $pdo->query("SELECT COUNT(*) as count FROM question_stats WHERE total_attempts >= 1");
$withAttempts = $stmt->fetch();
echo "<p>2. Klausimų su total_attempts >= 1: " . $withAttempts['count'] . "</p>";

// 3. Paimame pirmus 3 klausimus rankiniu būdu
$stmt = $pdo->query("SELECT question_text, options, correct_answers, total_attempts, wrong_answers FROM question_stats WHERE total_attempts >= 1 LIMIT 3");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>3. Pirmi 3 klausimai (raw duomenys):</h3>";
foreach ($rows as $row) {
    echo "<pre>";
    echo "Klausimas: " . substr($row['question_text'], 0, 60) . "...\n";
    echo "Options (raw): " . $row['options'] . "\n";
    echo "Correct answers (raw): " . $row['correct_answers'] . "\n";
    echo "Total attempts: " . $row['total_attempts'] . "\n";
    echo "Wrong answers: " . $row['wrong_answers'] . "\n";
    
    // Bandome dekoduoti JSON
    $options = json_decode($row['options'], true);
    $correct = json_decode($row['correct_answers'], true);
    
    echo "Options (decoded): " . (is_array($options) ? count($options) . " variantai" : "NĖRA MASYVAS") . "\n";
    echo "Correct (decoded): " . (is_array($correct) ? json_encode($correct) : "NĖRA MASYVAS") . "\n";
    echo "</pre><hr>";
}

// 4. Išbandome pačią API
echo "<h3>4. Bandome iškviesti get-hardest-test.php:</h3>";
$apiUrl = 'api/get-hardest-test.php';
$apiJson = @file_get_contents($apiUrl);
if ($apiJson === false) {
    echo "<p style='color:red'>❌ Nepavyko pasiekti API failo</p>";
} else {
    $apiData = json_decode($apiJson, true);
    echo "<pre>";
    print_r($apiData);
    echo "</pre>";
}
?>