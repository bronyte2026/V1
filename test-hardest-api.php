<?php
// Tiesiogiai kviečiame API
$url = 'api/get-hardest-test.php';
$response = file_get_contents($url);

echo "<h1>Tiesioginis API atsakymas</h1>";
echo "<h2>Raw response:</h2>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<h2>JSON decoded:</h2>";
$data = json_decode($response, true);
echo "<pre>";
print_r($data);
echo "</pre>";

// Patikriname ar yra PHP klaidų
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Iškvieskime tiesiogiai failą
echo "<h2>Bandome įvykdyti failą tiesiogiai:</h2>";
include('api/get-hardest-test.php');
?>