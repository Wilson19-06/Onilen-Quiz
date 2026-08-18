<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$hostToken = (string) ($_GET['host_token'] ?? '');
$playerToken = (string) ($_GET['player_token'] ?? '');
$pin = preg_replace('/\D+/', '', (string) ($_GET['pin'] ?? ''));

$pdo = db();
$session = null;
$role = null;
$player = null;

if ($hostToken !== '') {
    $session = get_session_by_host($pdo, $hostToken);
    $role = 'host';
} elseif ($playerToken !== '') {
    $player = get_player_by_token($pdo, $playerToken);
    if ($player) {
        $stmt = $pdo->prepare('SELECT * FROM sessions WHERE id = ?');
        $stmt->execute([(int) $player['session_id']]);
        $session = $stmt->fetch() ?: null;
        $role = 'player';
    }
} elseif (strlen($pin) === 6) {
    $session = get_session_by_pin($pdo, $pin);
    $role = 'guest';
}

if (!$session) {
    json_err('Session not found', 404);
}

$sessionId = (int) $session['id'];
$questions = session_questions($pdo, (int) $session['quiz_id']);
$total = count($questions);
$idx = (int) $session['question_index'];
$q = ($idx >= 0 && $idx < $total) ? $questions[$idx] : null;
$status = $session['status'];
$now = time();
$endsAt = $session['question_ends_at'] !== null ? (int) $session['question_ends_at'] : null;

// Auto-reveal when the timer ends (triggered by any client's state poll)
if ($status === 'question' && $endsAt !== null && $now >= $endsAt) {
    $pdo->prepare("UPDATE sessions SET status = 'reveal' WHERE id = ? AND status = 'question'")
        ->execute([$sessionId]);
    $session['status'] = 'reveal';
    $status = 'reveal';
}

$quizStmt = $pdo->prepare('SELECT title FROM quizzes WHERE id = ?');
$quizStmt->execute([(int) $session['quiz_id']]);
$quizTitle = (string) $quizStmt->fetchColumn();

$payload = [
    'role' => $role,
    'pin' => $session['pin'],
    'status' => $status,
    'quiz_title' => $quizTitle,
    'question_index' => $idx,
    'total' => $total,
    'server_time' => $now,
    'ends_at' => $endsAt,
    'player_count' => player_count($pdo, $sessionId),
    'leaderboard' => leaderboard($pdo, $sessionId),
];

if ($role === 'host') {
    $players = $pdo->prepare('SELECT nickname, score FROM players WHERE session_id = ? ORDER BY joined_at ASC');
    $players->execute([$sessionId]);
    $payload['players'] = $players->fetchAll();
    $payload['question'] = public_question($q, true);
    if ($q && ($status === 'question' || $status === 'reveal')) {
        $payload['stats'] = answer_stats($pdo, $sessionId, (int) $q['id']);
        $payload['answered_count'] = (int) ($payload['stats']['total'] ?? 0);
        $payload['all_answered'] = $payload['player_count'] > 0
            && $payload['answered_count'] >= $payload['player_count'];
    } else {
        $payload['answered_count'] = 0;
        $payload['all_answered'] = false;
    }
}

if ($role === 'player' && $player) {
    $payload['nickname'] = $player['nickname'];
    $payload['score'] = (int) $player['score'];
    $answered = false;
    $myAnswer = null;
    if ($q) {
        $a = $pdo->prepare('SELECT choice, is_correct, points FROM answers WHERE session_id = ? AND player_id = ? AND question_id = ?');
        $a->execute([$sessionId, (int) $player['id'], (int) $q['id']]);
        $myAnswer = $a->fetch() ?: null;
        $answered = (bool) $myAnswer;
    }

    // Players do not see option text/correct answer until reveal
    if ($status === 'question') {
        $payload['question'] = $q ? [
            'id' => (int) $q['id'],
            'time_limit' => (int) $q['time_limit'],
        ] : null;
        $payload['answered'] = $answered;
        $payload['can_answer'] = !$answered && ($endsAt === null || $now < $endsAt);
    } elseif ($status === 'reveal' || $status === 'finished') {
        $payload['question'] = public_question($q, true);
        $payload['answered'] = $answered;
        $payload['my_answer'] = $myAnswer;
        if ($q) {
            $payload['stats'] = answer_stats($pdo, $sessionId, (int) $q['id']);
        }
    } else {
        $payload['question'] = null;
        $payload['answered'] = false;
        $payload['can_answer'] = false;
    }
}

if ($role === 'guest') {
    $payload['question'] = null;
}

json_ok($payload);
