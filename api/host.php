<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$input = body_json();
$hostToken = (string) ($input['host_token'] ?? '');
$action = (string) ($input['action'] ?? 'next');

if ($hostToken === '') {
    json_err('Missing host token');
}

$pdo = db();
$session = get_session_by_host($pdo, $hostToken);
if (!$session) {
    json_err('Session not found', 404);
}

$questions = session_questions($pdo, (int) $session['quiz_id']);
if (!$questions) {
    json_err('Quiz has no questions');
}

$sessionId = (int) $session['id'];
$idx = (int) $session['question_index'];
$status = $session['status'];
$total = count($questions);

function host_question_payload(array $questions, int $index, int $endsAt): array
{
    $q = $questions[$index];
    return [
        'status' => 'question',
        'question_index' => $index,
        'total' => count($questions),
        'ends_at' => $endsAt,
        'question' => public_question($q, true),
    ];
}

function everyone_answered(PDO $pdo, int $sessionId, ?array $q): bool
{
    if (!$q) {
        return false;
    }
    $players = player_count($pdo, $sessionId);
    if ($players < 1) {
        return false;
    }
    return answered_count($pdo, $sessionId, (int) $q['id']) >= $players;
}

if ($action === 'start') {
    if ($status === 'finished') {
        json_err('This game has ended');
    }
    // Already running — treat as success (avoids double-click alert)
    if ($status === 'question' || $status === 'reveal') {
        $q = $questions[$idx] ?? null;
        json_ok([
            'status' => $status,
            'question_index' => $idx,
            'total' => $total,
            'ends_at' => $session['question_ends_at'] !== null ? (int) $session['question_ends_at'] : null,
            'question' => public_question($q, true),
            'already_started' => true,
        ]);
    }

    $q = $questions[0];
    $endsAt = time() + (int) $q['time_limit'];
    $pdo->prepare("
        UPDATE sessions
        SET status = 'question', question_index = 0, question_ends_at = ?
        WHERE id = ?
    ")->execute([$endsAt, $sessionId]);

    json_ok(host_question_payload($questions, 0, $endsAt));
}

if ($action === 'reveal' || $action === 'early_next') {
    if ($status === 'reveal') {
        // Idempotent: already revealed
        $q = $questions[$idx] ?? null;
        json_ok([
            'status' => 'reveal',
            'question' => public_question($q, true),
            'stats' => $q ? answer_stats($pdo, $sessionId, (int) $q['id']) : null,
            'leaderboard' => leaderboard($pdo, $sessionId),
            'all_answered' => true,
        ]);
    }
    if ($status !== 'question') {
        json_err('Not currently on a question');
    }
    $qNow = $questions[$idx] ?? null;
    if (!$qNow) {
        json_err('No current question');
    }
    if ($action === 'early_next' && !everyone_answered($pdo, $sessionId, $qNow)) {
        json_err('Some players have not answered yet');
    }

    $pdo->prepare("UPDATE sessions SET status = 'reveal' WHERE id = ?")->execute([$sessionId]);
    json_ok([
        'status' => 'reveal',
        'question' => public_question($qNow, true),
        'stats' => answer_stats($pdo, $sessionId, (int) $qNow['id']),
        'leaderboard' => leaderboard($pdo, $sessionId),
        'all_answered' => everyone_answered($pdo, $sessionId, $qNow),
    ]);
}

if ($action === 'next') {
    if ($status === 'finished') {
        json_err('This game has ended');
    }

    // If still answering but everyone is done, reveal then advance in one step
    if ($status === 'question') {
        $qNow = $questions[$idx] ?? null;
        if (!everyone_answered($pdo, $sessionId, $qNow)) {
            json_err('Wait for answers, or use “Everyone answered · Next” after all players finish');
        }
        // fall through as if we were on reveal
        $status = 'reveal';
    }

    if ($status === 'lobby') {
        json_err('Start the game first');
    }

    $nextIndex = $idx + 1;
    if ($nextIndex >= $total) {
        $pdo->prepare("UPDATE sessions SET status = 'finished', question_ends_at = NULL WHERE id = ?")
            ->execute([$sessionId]);
        json_ok(['status' => 'finished', 'leaderboard' => leaderboard($pdo, $sessionId, 20)]);
    }

    $q = $questions[$nextIndex];
    $endsAt = time() + (int) $q['time_limit'];
    $pdo->prepare("
        UPDATE sessions
        SET status = 'question', question_index = ?, question_ends_at = ?
        WHERE id = ?
    ")->execute([$nextIndex, $endsAt, $sessionId]);

    json_ok(host_question_payload($questions, $nextIndex, $endsAt));
}

json_err('Unknown action');
