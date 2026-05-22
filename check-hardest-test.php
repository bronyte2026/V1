<?php
// Paimame hardest testą iš API
$url = 'api/get-hardest-test.php';
$json = file_get_contents($url);
$data = json_decode($json, true);

echo "<h1>Sunkiausių klausimų testas</h1>";

if (isset($data['error'])) {
    echo "<p style='color:red'>KLAIDA: " . $data['error'] . "</p>";
} else {
    echo "<p><strong>Pavadinimas:</strong> " . ($data['title'] ?? 'nėra') . "</p>";
    echo "<p><strong>Klausimų skaičius:</strong> " . count($data['questions'] ?? []) . "</p>";
    echo "<p><strong>Laiko limitas:</strong> " . ($data['timeLimit'] ?? 'nėra') . " min</p>";
    
    if (isset($data['questions']) && count($data['questions']) > 0) {
        echo "<h2>Pirmas klausimas (pavyzdžiui):</h2>";
        $pirmas = $data['questions'][0];
        echo "<p><strong>Klausimas:</strong> " . htmlspecialchars($pirmas['question']) . "</p>";
        echo "<p><strong>Atsakymų variantai:</strong> " . count($pirmas['options']) . "</p>";
        echo "<p><strong>Teisingi atsakymai:</strong> " . json_encode($pirmas['correct']) . "</p>";
        echo "<p><strong>Statistika:</strong> " . json_encode($pirmas['stats'] ?? []) . "</p>";
    } else {
        echo "<p style='color:orange'>⚠️ Nėra klausimų. Reikia daugiau testavimo duomenų.</p>";
    }
}

// Taip pat patikrinkime ar šis testas rodomas tests sąraše
echo "<h2>Ar šis testas rodomas testų sąraše?</h2>";
$testsJson = file_get_contents('api/get-tests.php');
$testsData = json_decode($testsJson, true);

$rastas = false;
if ($testsData['success']) {
    foreach ($testsData['tests'] as $testas) {
        if (strpos($testas['title'], 'Sunkiausi') !== false) {
            $rastas = true;
            echo "<p style='color:green'>✅ TAIP - rastas testas: " . $testas['title'] . " (" . count($testas['questions']) . " klausimų)</p>";
            break;
        }
    }
    if (!$rastas) {
        echo "<p style='color:red'>❌ NE - testas nerastas testų sąraše</p>";
    }
}
?>