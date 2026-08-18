<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function json_ok(array $data = []): never
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_err(string $message, int $code = 400): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function body_json(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function random_pin(PDO $pdo): string
{
    do {
        $pin = (string) random_int(100000, 999999);
        $stmt = $pdo->prepare('SELECT 1 FROM sessions WHERE pin = ?');
        $stmt->execute([$pin]);
        $exists = (bool) $stmt->fetchColumn();
    } while ($exists);

    return $pin;
}

function answered_count(PDO $pdo, int $sessionId, int $questionId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM answers WHERE session_id = ? AND question_id = ?');
    $stmt->execute([$sessionId, $questionId]);
    return (int) $stmt->fetchColumn();
}

function normalize_question_payload(array $input): array
{
    $result = try_normalize_question($input);
    if ($result['error'] !== null) {
        json_err($result['error']);
    }
    return $result['question'];
}

/** @return array{question: ?array, error: ?string} */
function try_normalize_question(array $input): array
{
    $prompt = trim((string) ($input['prompt'] ?? ''));
    $a = trim((string) ($input['option_a'] ?? ($input['options']['a'] ?? '')));
    $b = trim((string) ($input['option_b'] ?? ($input['options']['b'] ?? '')));
    $c = trim((string) ($input['option_c'] ?? ($input['options']['c'] ?? '')));
    $d = trim((string) ($input['option_d'] ?? ($input['options']['d'] ?? '')));
    $correct = strtolower(trim((string) ($input['correct'] ?? 'a')));
    $timeLimit = (int) ($input['time_limit'] ?? 20);

    if ($prompt === '' || $a === '' || $b === '' || $c === '' || $d === '') {
        return ['question' => null, 'error' => 'Prompt and all four options are required'];
    }
    if (!in_array($correct, ['a', 'b', 'c', 'd'], true)) {
        return ['question' => null, 'error' => 'Correct answer must be a, b, c, or d'];
    }
    if ($timeLimit < 5 || $timeLimit > 120) {
        return ['question' => null, 'error' => 'Time limit must be between 5 and 120 seconds'];
    }

    return [
        'question' => [
            'prompt' => $prompt,
            'a' => $a,
            'b' => $b,
            'c' => $c,
            'd' => $d,
            'correct' => $correct,
            'timeLimit' => $timeLimit,
        ],
        'error' => null,
    ];
}

function public_base_url(): string
{
    require_once __DIR__ . '/config.php';
    $configured = trim((string) (app_config()['app']['base_url'] ?? ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $trustProxy = (bool) (app_config()['app']['trust_proxy'] ?? true);
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    if ($trustProxy) {
        $fwdProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($fwdProto !== '') {
            $https = explode(',', $fwdProto)[0] === 'https';
        }
        $fwdSsl = (string) ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '');
        if (strtolower($fwdSsl) === 'on') {
            $https = true;
        }
    }

    $scheme = $https ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if ($trustProxy) {
        $fwdHost = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''));
        if ($fwdHost !== '') {
            $host = trim(explode(',', $fwdHost)[0]);
        }
    }

    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim(dirname($script), '/');
    if ($dir === '\\' || $dir === '.') {
        $dir = '';
    }
    return $scheme . '://' . $host . $dir;
}

function token(int $bytes = 16): string
{
    return bin2hex(random_bytes($bytes));
}

function get_session_by_pin(PDO $pdo, string $pin): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM sessions WHERE pin = ?');
    $stmt->execute([$pin]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_session_by_host(PDO $pdo, string $hostToken): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM sessions WHERE host_token = ?');
    $stmt->execute([$hostToken]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_player_by_token(PDO $pdo, string $token): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM players WHERE token = ?');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function session_questions(PDO $pdo, int $quizId): array
{
    $stmt = $pdo->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$quizId]);
    return $stmt->fetchAll();
}

function current_question(PDO $pdo, array $session): ?array
{
    if ((int) $session['question_index'] < 0) {
        return null;
    }
    $questions = session_questions($pdo, (int) $session['quiz_id']);
    $idx = (int) $session['question_index'];
    return $questions[$idx] ?? null;
}

function leaderboard(PDO $pdo, int $sessionId, int $limit = 10): array
{
    $stmt = $pdo->prepare('
        SELECT nickname, score
        FROM players
        WHERE session_id = ?
        ORDER BY score DESC, joined_at ASC
        LIMIT ?
    ');
    $stmt->bindValue(1, $sessionId, PDO::PARAM_INT);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function player_count(PDO $pdo, int $sessionId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM players WHERE session_id = ?');
    $stmt->execute([$sessionId]);
    return (int) $stmt->fetchColumn();
}

function answer_stats(PDO $pdo, int $sessionId, int $questionId): array
{
    $stats = ['a' => 0, 'b' => 0, 'c' => 0, 'd' => 0, 'total' => 0];
    $stmt = $pdo->prepare('
        SELECT choice, COUNT(*) AS cnt
        FROM answers
        WHERE session_id = ? AND question_id = ?
        GROUP BY choice
    ');
    $stmt->execute([$sessionId, $questionId]);
    foreach ($stmt->fetchAll() as $row) {
        $stats[$row['choice']] = (int) $row['cnt'];
        $stats['total'] += (int) $row['cnt'];
    }
    return $stats;
}

function calc_points(bool $correct, int $timeLimit, int $answeredAt, int $endsAt): int
{
    if (!$correct) {
        return 0;
    }
    $remaining = max(0, $endsAt - $answeredAt);
    $ratio = $timeLimit > 0 ? min(1, $remaining / $timeLimit) : 0;
    // 500–1000: base 500 when correct, more points for speed
    return (int) round(500 + 500 * $ratio);
}

function public_question(?array $q, bool $includeCorrect = false): ?array
{
    if (!$q) {
        return null;
    }
    $out = [
        'id' => (int) $q['id'],
        'prompt' => $q['prompt'],
        'options' => [
            'a' => $q['option_a'],
            'b' => $q['option_b'],
            'c' => $q['option_c'],
            'd' => $q['option_d'],
        ],
        'time_limit' => (int) $q['time_limit'],
    ];
    if ($includeCorrect) {
        $out['correct'] = $q['correct'];
    }
    return $out;
}
