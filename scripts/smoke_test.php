<?php
declare(strict_types=1);
require dirname(__DIR__) . '/includes/helpers.php';

$pdo = db();
echo 'quizzes=' . $pdo->query('SELECT COUNT(*) FROM quizzes')->fetchColumn() . PHP_EOL;
echo 'questions=' . $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn() . PHP_EOL;

$pin = random_pin($pdo);
$host = token();
$pdo->prepare("INSERT INTO sessions (quiz_id, pin, host_token, status, question_index) VALUES (1, ?, ?, 'lobby', -1)")
    ->execute([$pin, $host]);
$sid = (int) $pdo->lastInsertId();
$pt = token();
$pdo->prepare('INSERT INTO players (session_id, nickname, token) VALUES (?, ?, ?)')
    ->execute([$sid, 'Tester', $pt]);

$q = $pdo->query('SELECT * FROM questions WHERE quiz_id = 1 ORDER BY sort_order LIMIT 1')->fetch();
$ends = time() + 20;
$pdo->prepare("UPDATE sessions SET status = 'question', question_index = 0, question_ends_at = ? WHERE id = ?")
    ->execute([$ends, $sid]);

$playerId = (int) $pdo->query("SELECT id FROM players WHERE token = " . $pdo->quote($pt))->fetchColumn();
$points = calc_points(true, (int) $q['time_limit'], time(), $ends);
$pdo->prepare('INSERT INTO answers (session_id, player_id, question_id, choice, is_correct, points, answered_at) VALUES (?,?,?,?,?,?,?)')
    ->execute([$sid, $playerId, (int) $q['id'], 'a', 1, $points, time()]);
$pdo->prepare('UPDATE players SET score = score + ? WHERE id = ?')->execute([$points, $playerId]);

echo "pin=$pin\n";
echo "points=$points\n";
echo "score=" . $pdo->query("SELECT score FROM players WHERE id = $playerId")->fetchColumn() . PHP_EOL;
echo "OK\n";
