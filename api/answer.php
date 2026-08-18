<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$input = body_json();
$playerToken = (string) ($input['player_token'] ?? '');
$choice = strtolower((string) ($input['choice'] ?? ''));

if ($playerToken === '') {
    json_err('Missing player token');
}
if (!in_array($choice, ['a', 'b', 'c', 'd'], true)) {
    json_err('Invalid choice');
}

$pdo = db();
$player = get_player_by_token($pdo, $playerToken);
if (!$player) {
    json_err('Player not found', 404);
}

$stmt = $pdo->prepare('SELECT * FROM sessions WHERE id = ?');
$stmt->execute([(int) $player['session_id']]);
$session = $stmt->fetch();
if (!$session) {
    json_err('Session not found', 404);
}

if ($session['status'] !== 'question') {
    json_err('Answering is closed right now');
}

$now = time();
$endsAt = (int) ($session['question_ends_at'] ?? 0);
if ($endsAt > 0 && $now > $endsAt) {
    json_err("Time's up");
}

$q = current_question($pdo, $session);
if (!$q) {
    json_err('No current question');
}

$isCorrect = $choice === $q['correct'];
$points = calc_points($isCorrect, (int) $q['time_limit'], $now, $endsAt);

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare('
        INSERT INTO answers
        (session_id, player_id, question_id, choice, is_correct, points, answered_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ');
    $ins->execute([
        (int) $session['id'],
        (int) $player['id'],
        (int) $q['id'],
        $choice,
        $isCorrect ? 1 : 0,
        $points,
        $now,
    ]);

    if ($points > 0) {
        $pdo->prepare('UPDATE players SET score = score + ? WHERE id = ?')
            ->execute([$points, (int) $player['id']]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_err('You already answered this question');
}

$newScore = (int) $player['score'] + $points;

json_ok([
    'accepted' => true,
    'points' => $points,
    'score' => $newScore,
]);
