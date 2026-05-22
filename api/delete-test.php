<?php
header('Content-Type: application/json');

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Priimame ir index ir test_id
    $testId = $input['test_id'] ?? $input['index'] ?? null;
    
    if ($testId === null) {
        echo json_encode(['success' => false, 'error' => 'Nenurodytas testo ID']);
        exit;
    }
    
    // Testų failų vieta
    $testsDir = __DIR__ . '/../tests';
    $targetFile = $testsDir . '/' . $testId . '.json';
    
    // Apvalome pavadinimą (pašaliname ID dalį jei yra)
    // Jei testId yra toks kaip "testas1" arba "atsitiktinis_50"
    $possibleFiles = [
        $testsDir . '/' . $testId . '.json',
        $testsDir . '/' . preg_replace('/[^a-z0-9]/i', '', $testId) . '.json'
    ];
    
    $deleted = false;
    foreach ($possibleFiles as $file) {
        if (file_exists($file)) {
            if (unlink($file)) {
                $deleted = true;
                break;
            }
        }
    }
    
    if ($deleted) {
        echo json_encode(['success' => true, 'message' => 'Testas sėkmingai ištrintas']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Testo failas nerastas: ' . $testId]);
    }
    
} catch(Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>