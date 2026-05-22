<?php

$targetDir = "tests/";
$fileName = basename($_FILES["file"]["name"]);
$targetFile = $targetDir . $fileName;

move_uploaded_file($_FILES["file"]["tmp_name"], $targetFile);

// atnaujinam tests.json
$testsFile = $targetDir . "tests.json";
$tests = json_decode(file_get_contents($testsFile), true);

$tests[] = [
  "title" => $fileName,
  "file" => $fileName,
  "timeLimit" => 30
];

file_put_contents($testsFile, json_encode($tests, JSON_PRETTY_PRINT));

echo "OK";