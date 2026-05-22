<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "error" => "Blogi duomenys"]);
    exit;
}

$title = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($data['title']));
$filename = "tests/" . $title . ".json";

// Išsaugom testą
file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Atnaujinam tests.json
$testsListFile = "tests/tests.json";
$testsList = [];

if (file_exists($testsListFile)) {
    $testsList = json_decode(file_get_contents($testsListFile), true);
}

$testsList[] = [
    "title" => $data['title'],
    "file" => basename($filename),
    "timeLimit" => $data['timeLimit']
];

file_put_contents($testsListFile, json_encode($testsList, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo json_encode(["success" => true]);
?>