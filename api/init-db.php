<?php
// init-db.php
$databaseFile = 'data/database.sqlite';

try {
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Sukuriame lenteles
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY,
            name TEXT UNIQUE NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS attempts (
            id INTEGER PRIMARY KEY,
            user_id INTEGER,
            test_title TEXT,
            total_questions INTEGER,
            correct_count INTEGER,
            percent REAL,
            time_taken INTEGER,
            finished_early INTEGER DEFAULT 0,
            completed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(user_id) REFERENCES users(id)
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS question_responses (
            id INTEGER PRIMARY KEY,
            attempt_id INTEGER,
            question_text TEXT,
            image TEXT,
            user_answers TEXT,
            correct_answers TEXT,
            is_correct INTEGER,
            FOREIGN KEY(attempt_id) REFERENCES attempts(id)
        )
    ");

    echo "<h2>✅ Duomenų bazė sėkmingai sukurta!</h2>";
    echo "<p>Failas: <strong>data/database.sqlite</strong></p>";
    echo "<p>Dabar gali uždaryti šį langą ir grįžti į pokalbį.</p>";

} catch(Exception $e) {
    echo "Klaida: " . $e->getMessage();
}
?>