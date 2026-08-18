<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

$input = body_json();
$pin = preg_replace('/\D+/', '', (string) ($input['pin'] ?? ''));
$nickname = trim((string) ($input['nickname'] ?? ''));

if (strlen($pin) !== 6) {
    json_err('Enter a 6-digit game PIN');
}
if ($nickname === '' || mb_strlen($nickname) > 16) {
    json_err('Nickname must be 1–16 characters');
}

$pdo = db();
$session = get_session_by_pin($pdo, $pin);
if (!$session) {
    json_err('Game not found or already closed');
}
if ($session['status'] === 'finished') {
    json_err('This game has ended');
}

$playerToken = token();

try {
    $stmt = $pdo->prepare('
        INSERT INTO players (session_id, nickname, token)
        VALUES (?, ?, ?)
    ');
    $stmt->execute([(int) $session['id'], $nickname, $playerToken]);
} catch (PDOException $e) {
    json_err('That nickname is taken — try another');
}

json_ok([
    'player_id' => (int) $pdo->lastInsertId(),
    'player_token' => $playerToken,
    'nickname' => $nickname,
    'pin' => $pin,
    'session_id' => (int) $session['id'],
]);
