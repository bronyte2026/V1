<?php

header("Content-Type: application/json");

// gauti duomenis
$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["error" => "Nėra duomenų"]);
    exit;
}

$fileName = basename($data["fileName"]);
$testData = $data["testData"];

// apsauga
if (!isset($testData["title"]) || !isset($testData["questions"])) {
    echo json_encode(["error" => "Netinkamas formatas"]);
    exit;
}

// 1. įrašom testą
file_put_contents("tests/" . $fileName, json_encode($testData, JSON_PRETTY_PRINT));

// 2. atnaujinam tests.json
$testsFile = "tests/tests.json";

$tests = [];

if (file_exists($testsFile)) {
    $tests = json_decode(file_get_contents($testsFile), true);
}

// pridedam naują testą
$tests[] = [
    "title" => $testData["title"],
    "timeLimit" => $testData["timeLimit"],
    "file" => $fileName
];

// įrašom atgal
file_put_contents($testsFile, json_encode($tests, JSON_PRETTY_PRINT));

echo json_encode(["success" => true]);
?>