<?php

try {
    $path = __DIR__ . '/../data/database.sqlite';

    $pdo = new PDO('sqlite:' . $path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (Exception $e) {
    die("DB connection failed: " . $e->getMessage());
}