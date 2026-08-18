<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    require_editor_auth(true);
    json_ok(['ai' => ai_status()]);
}

if ($method !== 'POST') {
    json_err('Method not allowed', 405);
}

require_editor_auth(true);

$input = body_json();
// Do not accept browser-supplied API keys in production-style deploys
$overrideKey = '';
if (!editor_auth_required()) {
    // Local/unlocked mode may still paste a temporary key in the UI
    $overrideKey = trim((string) ($input['api_key'] ?? ''));
}

$quizId = (int) ($input['quiz_id'] ?? 0);
$topic = trim((string) ($input['topic'] ?? ''));
$material = trim((string) ($input['material'] ?? ''));
$count = (int) ($input['count'] ?? 5);
$timeLimit = (int) ($input['time_limit'] ?? 20);
$save = (bool) ($input['save'] ?? true);
$forceLocal = (bool) ($input['force_local'] ?? false);

if ($quizId < 1) {
    json_err('Select a quiz first');
}
$check = $pdo->prepare('SELECT id FROM quizzes WHERE id = ?');
$check->execute([$quizId]);
if (!$check->fetch()) {
    json_err('Quiz not found', 404);
}
if ($topic === '' && $material === '') {
    json_err('Enter a topic or paste study material');
}
if ($count < 1 || $count > 15) {
    json_err('Count must be between 1 and 15');
}
if ($timeLimit < 5 || $timeLimit > 120) {
    json_err('Time limit must be between 5 and 120 seconds');
}

$ai = app_config()['ai'];
$apiKey = $overrideKey !== '' ? $overrideKey : trim((string) ($ai['api_key'] ?? ''));
$provider = (string) ($ai['provider'] ?? 'deepseek');
$useLocal = $forceLocal
    || $provider === 'local'
    || $apiKey === ''
    || str_contains($apiKey, 'Paste your API Key here');

$rawQuestions = [];
$mode = 'local';

try {
    if ($useLocal) {
        $rawQuestions = generate_local_questions($topic, $material, $count);
        $mode = 'local';
    } else {
        $rawQuestions = generate_ai_questions($ai, $apiKey, $topic, $material, $count);
        $mode = 'ai';
    }
} catch (Throwable $e) {
    if (!$useLocal) {
        try {
            $rawQuestions = generate_local_questions($topic, $material, $count);
            $mode = 'local_fallback';
        } catch (Throwable $e2) {
            json_err('Generation failed: ' . $e->getMessage());
        }
    } else {
        json_err('Generation failed: ' . $e->getMessage());
    }
}

$normalized = [];
foreach ($rawQuestions as $item) {
    if (!is_array($item)) {
        continue;
    }
    $parsed = try_normalize_question([
        'prompt' => $item['prompt'] ?? '',
        'option_a' => $item['option_a'] ?? ($item['options']['a'] ?? ''),
        'option_b' => $item['option_b'] ?? ($item['options']['b'] ?? ''),
        'option_c' => $item['option_c'] ?? ($item['options']['c'] ?? ''),
        'option_d' => $item['option_d'] ?? ($item['options']['d'] ?? ''),
        'correct' => $item['correct'] ?? 'a',
        'time_limit' => $timeLimit,
    ]);
    if ($parsed['question'] !== null) {
        $normalized[] = $parsed['question'];
    }
}

if (!$normalized) {
    json_err('No valid questions were returned. Try a different topic.');
}

$saved = [];
if ($save) {
    $sort = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM questions WHERE quiz_id = ?');
    $sort->execute([$quizId]);
    $sortOrder = (int) $sort->fetchColumn();

    $ins = $pdo->prepare("
        INSERT INTO questions
        (quiz_id, sort_order, prompt, option_a, option_b, option_c, option_d, correct, time_limit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($normalized as $q) {
        $ins->execute([
            $quizId, $sortOrder, $q['prompt'], $q['a'], $q['b'], $q['c'], $q['d'], $q['correct'], $q['timeLimit'],
        ]);
        $saved[] = [
            'id' => (int) $pdo->lastInsertId(),
            'prompt' => $q['prompt'],
            'option_a' => $q['a'],
            'option_b' => $q['b'],
            'option_c' => $q['c'],
            'option_d' => $q['d'],
            'correct' => $q['correct'],
            'time_limit' => $q['timeLimit'],
        ];
        $sortOrder++;
    }
}

json_ok([
    'mode' => $mode,
    'count' => count($save ? $saved : $normalized),
    'questions' => $save ? $saved : array_map(static function (array $q): array {
        return [
            'prompt' => $q['prompt'],
            'option_a' => $q['a'],
            'option_b' => $q['b'],
            'option_c' => $q['c'],
            'option_d' => $q['d'],
            'correct' => $q['correct'],
            'time_limit' => $q['timeLimit'],
        ];
    }, $normalized),
    'hint' => $mode === 'ai'
        ? 'Generated with AI and saved. Please review the answers.'
        : ($mode === 'local_fallback'
            ? 'AI call failed — used local templates instead. Please review carefully.'
            : 'Local template mode (no API key). Configure data/config.local.php for AI generation.'),
]);

function generate_ai_questions(array $ai, string $apiKey, string $topic, string $material, int $count): array
{
    $base = rtrim((string) ($ai['base_url'] ?? 'https://api.deepseek.com'), '/');
    $model = (string) ($ai['model'] ?? 'deepseek-chat');
    $timeout = (int) ($ai['timeout'] ?? 60);

    $system = <<<'SYS'
You are a quiz author. Create multiple-choice questions (4 options) in English from the topic and study material.
Output ONLY a JSON array — no markdown, no explanation. Each item:
{"prompt":"...","option_a":"...","option_b":"...","option_c":"...","option_d":"...","correct":"a"}
Rules:
1. correct must be a, b, c, or d
2. Options must be distinct with plausible distractors
3. Keep prompts short for live classroom play
4. If study material is provided, base questions on it — do not invent unsupported facts
SYS;

    $user = "Generate {$count} questions.\nTopic: " . ($topic !== '' ? $topic : '(use the material)') . "\n";
    if ($material !== '') {
        $user .= "Study material:\n" . mb_substr($material, 0, 6000) . "\n";
    }

    $payload = [
        'model' => $model,
        'temperature' => 0.6,
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ],
    ];

    $url = $base . '/v1/chat/completions';
    $ch = curl_init($url);
    if ($ch === false) {
        throw new RuntimeException('Could not start HTTP request');
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_TIMEOUT => $timeout,
    ]);

    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($errno) {
        throw new RuntimeException('Network error: ' . $err);
    }
    if ($code < 200 || $code >= 300) {
        $msg = 'AI API returned HTTP ' . $code;
        $decoded = json_decode((string) $body, true);
        if (is_array($decoded) && isset($decoded['error']['message'])) {
            $msg .= ': ' . $decoded['error']['message'];
        }
        throw new RuntimeException($msg);
    }

    $decoded = json_decode((string) $body, true);
    $content = $decoded['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') {
        throw new RuntimeException('Empty AI response');
    }

    return parse_questions_json($content);
}

function parse_questions_json(string $content): array
{
    $content = trim($content);
    if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $content, $m)) {
        $content = trim($m[1]);
    }

    $data = json_decode($content, true);
    if (!is_array($data)) {
        if (preg_match('/\[[\s\S]*\]/', $content, $m)) {
            $data = json_decode($m[0], true);
        }
    }
    if (!is_array($data)) {
        throw new RuntimeException('Could not parse AI JSON');
    }

    if (isset($data['questions']) && is_array($data['questions'])) {
        $data = $data['questions'];
    }

    return $data;
}

function generate_local_questions(string $topic, string $material, int $count): array
{
    $topic = $topic !== '' ? $topic : 'General knowledge';
    $facts = extract_material_facts($material);
    $out = [];

    $templates = [
        [
            'prompt' => 'Which statement about "{topic}" is most accurate?',
            'correct' => 'a',
            'make' => static function (string $topic, array $facts, int $i): array {
                $fact = $facts[$i % max(1, count($facts))] ?? "Understanding core ideas in {$topic} matters";
                return [
                    'a' => mb_substr($fact, 0, 80),
                    'b' => "{$topic} needs no foundational concepts",
                    'c' => "{$topic} has only one viewpoint and needs no comparison",
                    'd' => "Practice is unnecessary when studying {$topic}",
                ];
            },
        ],
        [
            'prompt' => 'When learning "{topic}", which approach is better?',
            'correct' => 'b',
            'make' => static function (string $topic, array $facts, int $i): array {
                return [
                    'a' => 'Memorize terms only, never practice',
                    'b' => 'Understand concepts and practice with examples',
                    'c' => 'Skip basics and jump to the hardest problems',
                    'd' => 'Guess randomly and hope for the best',
                ];
            },
        ],
        [
            'prompt' => 'Which claim related to "{topic}" is most likely correct?',
            'correct' => 'c',
            'make' => static function (string $topic, array $facts, int $i): array {
                $fact = $facts[($i + 1) % max(1, count($facts))] ?? "{$topic} is usually learned step by step";
                return [
                    'a' => "{$topic} has nothing to do with practice",
                    'b' => "Once you learn {$topic}, review is useless",
                    'c' => mb_substr($fact, 0, 80),
                    'd' => "{$topic} cannot be broken into smaller ideas",
                ];
            },
        ],
        [
            'prompt' => 'Which reminder is best for classmates studying "{topic}"?',
            'correct' => 'd',
            'make' => static function (string $topic, array $facts, int $i): array {
                return [
                    'a' => 'Give up and try again never',
                    'b' => 'Reading titles only is enough',
                    'c' => 'Never revisit mistakes',
                    'd' => "Focus on key concepts and review often (topic: {$topic})",
                ];
            },
        ],
        [
            'prompt' => 'Which study strategy works better for "{topic}"?',
            'correct' => 'a',
            'make' => static function (string $topic, array $facts, int $i): array {
                return [
                    'a' => 'Spaced review + active recall',
                    'b' => 'Cram everything in one all-nighter',
                    'c' => 'Never check whether you understand',
                    'd' => 'Bookmark resources and never open them',
                ];
            },
        ],
    ];

    for ($i = 0; $i < $count; $i++) {
        $tpl = $templates[$i % count($templates)];
        $opts = ($tpl['make'])($topic, $facts, $i);
        $out[] = [
            'prompt' => str_replace('{topic}', $topic, $tpl['prompt']),
            'option_a' => $opts['a'],
            'option_b' => $opts['b'],
            'option_c' => $opts['c'],
            'option_d' => $opts['d'],
            'correct' => $tpl['correct'],
        ];
    }

    if ($facts) {
        $limit = min($count, count($facts));
        for ($i = 0; $i < $limit; $i++) {
            $fact = $facts[$i];
            $out[$i] = [
                'prompt' => "Based on the material, which is correct? (topic: {$topic})",
                'option_a' => mb_substr($fact, 0, 80),
                'option_b' => 'The material rejects everything about this topic',
                'option_c' => 'The material provides no useful information',
                'option_d' => 'The material says to stop studying this topic',
                'correct' => 'a',
            ];
        }
    }

    return array_slice($out, 0, $count);
}

function extract_material_facts(string $material): array
{
    $material = trim($material);
    if ($material === '') {
        return [];
    }

    $parts = preg_split('/[\r\n.!?；;]+/u', $material) ?: [];
    $facts = [];
    foreach ($parts as $p) {
        $p = trim($p);
        $p = preg_replace('/\s+/u', ' ', $p) ?? $p;
        if (mb_strlen($p) < 8) {
            continue;
        }
        if (mb_strlen($p) > 80) {
            $p = mb_substr($p, 0, 80);
        }
        $facts[] = $p;
        if (count($facts) >= 15) {
            break;
        }
    }
    return $facts;
}
