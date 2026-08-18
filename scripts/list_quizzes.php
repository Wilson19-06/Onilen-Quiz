<?php
require __DIR__ . '/../includes/db.php';
$pdo = db();
foreach ($pdo->query('SELECT id, title FROM quizzes ORDER BY id') as $row) {
    echo $row['id'] . "\t" . $row['title'] . PHP_EOL;
}
