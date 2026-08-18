<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = body_json();

$action = strtolower((string) ($input['action'] ?? ''));
if ($method === 'POST' && $action === '') {
    $action = 'create';
}
if ($method === 'PUT' || $method === 'PATCH') {
    $action = 'update';
    $method = 'POST';
}
if ($method === 'DELETE') {
    $action = 'delete';
    $method = 'POST';
}

if ($method !== 'POST') {
    json_err('Method not allowed', 405);
}

require_editor_auth(true);

if ($action === 'create') {
    $quizId = (int) ($input['quiz_id'] ?? 0);
    if ($quizId < 1) {
        json_err('Missing quiz_id');
    }
    $check = $pdo->prepare('SELECT 1 FROM quizzes WHERE id = ?');
    $check->execute([$quizId]);
    if (!$check->fetchColumn()) {
        json_err('Quiz not found', 404);
    }

    $q = normalize_question_payload($input);
    $sort = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM questions WHERE quiz_id = ?');
    $sort->execute([$quizId]);
    $sortOrder = (int) $sort->fetchColumn();

    $pdo->prepare("
        INSERT INTO questions
        (quiz_id, sort_order, prompt, option_a, option_b, option_c, option_d, correct, time_limit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ")->execute([
        $quizId, $sortOrder, $q['prompt'], $q['a'], $q['b'], $q['c'], $q['d'], $q['correct'], $q['timeLimit'],
    ]);

    json_ok(['id' => (int) $pdo->lastInsertId()]);
}

if ($action === 'update') {
    $id = (int) ($input['id'] ?? 0);
    if ($id < 1) {
        json_err('Missing question id');
    }
    $exists = $pdo->prepare('SELECT id FROM questions WHERE id = ?');
    $exists->execute([$id]);
    if (!$exists->fetch()) {
        json_err('Question not found', 404);
    }

    $q = normalize_question_payload($input);
    $pdo->prepare("
        UPDATE questions
        SET prompt = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, correct = ?, time_limit = ?
        WHERE id = ?
    ")->execute([
        $q['prompt'], $q['a'], $q['b'], $q['c'], $q['d'], $q['correct'], $q['timeLimit'], $id,
    ]);
    json_ok(['id' => $id]);
}

if ($action === 'delete') {
    $id = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
    if ($id < 1) {
        json_err('Missing question id');
    }

    try {
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM answers WHERE question_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM questions WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_err('Could not delete question: ' . $e->getMessage());
    }

    json_ok(['deleted' => $id]);
}

json_err('Unknown action');
