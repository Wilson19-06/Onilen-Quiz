<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$pdo = db();
$stmt = $pdo->query('SELECT id, title FROM quizzes ORDER BY id ASC');
$quizzes = $stmt->fetchAll();

if (!$quizzes) {
    json_err('No quizzes found. Create one in the editor first.');
}

$input = body_json();
$quizId = (int) ($input['quiz_id'] ?? $quizzes[0]['id']);

$check = $pdo->prepare('SELECT id FROM quizzes WHERE id = ?');
$check->execute([$quizId]);
if (!$check->fetch()) {
    json_err('Quiz not found');
}

$qs = session_questions($pdo, $quizId);
if (!$qs) {
    json_err('This quiz has no questions. Add some in the editor first.');
}

$pin = random_pin($pdo);
$hostToken = token();

$ins = $pdo->prepare('
    INSERT INTO sessions (quiz_id, pin, host_token, status, question_index)
    VALUES (?, ?, ?, \'lobby\', -1)
');
$ins->execute([$quizId, $pin, $hostToken]);

json_ok([
    'session_id' => (int) $pdo->lastInsertId(),
    'pin' => $pin,
    'host_token' => $hostToken,
    'quiz_id' => $quizId,
]);
