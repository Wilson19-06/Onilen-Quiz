<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$input = $method === 'GET' ? [] : body_json();

// Shared hosts may block PUT/DELETE — prefer POST + action=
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

if ($method === 'GET') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id > 0) {
        // Full quiz with answers — editor only
        require_editor_auth(true);
        $stmt = $pdo->prepare('SELECT id, title, created_at FROM quizzes WHERE id = ?');
        $stmt->execute([$id]);
        $quiz = $stmt->fetch();
        if (!$quiz) {
            json_err('Quiz not found', 404);
        }
        $questions = session_questions($pdo, $id);
        $out = [];
        foreach ($questions as $q) {
            $out[] = [
                'id' => (int) $q['id'],
                'sort_order' => (int) $q['sort_order'],
                'prompt' => $q['prompt'],
                'option_a' => $q['option_a'],
                'option_b' => $q['option_b'],
                'option_c' => $q['option_c'],
                'option_d' => $q['option_d'],
                'correct' => $q['correct'],
                'time_limit' => (int) $q['time_limit'],
            ];
        }
        json_ok(['quiz' => $quiz, 'questions' => $out]);
    }

    // Public list for home page (titles only)
    $rows = $pdo->query("
        SELECT q.id, q.title, q.created_at,
               (SELECT COUNT(*) FROM questions qq WHERE qq.quiz_id = q.id) AS question_count
        FROM quizzes q
        ORDER BY q.id DESC
    ")->fetchAll();
    json_ok(['quizzes' => $rows]);
}

if ($method !== 'POST') {
    json_err('Method not allowed', 405);
}

require_editor_auth(true);

if ($action === 'create') {
    $title = trim((string) ($input['title'] ?? ''));
    if ($title === '' || mb_strlen($title) > 80) {
        json_err('Quiz title must be 1–80 characters');
    }
    $pdo->prepare('INSERT INTO quizzes (title) VALUES (?)')->execute([$title]);
    json_ok(['id' => (int) $pdo->lastInsertId(), 'title' => $title]);
}

if ($action === 'update') {
    $id = (int) ($input['id'] ?? 0);
    $title = trim((string) ($input['title'] ?? ''));
    if ($id < 1) {
        json_err('Missing quiz id');
    }
    if ($title === '' || mb_strlen($title) > 80) {
        json_err('Quiz title must be 1–80 characters');
    }
    $stmt = $pdo->prepare('UPDATE quizzes SET title = ? WHERE id = ?');
    $stmt->execute([$title, $id]);
    if ($stmt->rowCount() < 1) {
        $check = $pdo->prepare('SELECT 1 FROM quizzes WHERE id = ?');
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            json_err('Quiz not found', 404);
        }
    }
    json_ok(['id' => $id, 'title' => $title]);
}

if ($action === 'delete') {
    $id = (int) ($input['id'] ?? ($_GET['id'] ?? 0));
    if ($id < 1) {
        json_err('Missing quiz id');
    }

    try {
        $pdo->beginTransaction();
        $sessionIds = $pdo->prepare('SELECT id FROM sessions WHERE quiz_id = ?');
        $sessionIds->execute([$id]);
        $ids = array_map('intval', array_column($sessionIds->fetchAll(), 'id'));
        foreach ($ids as $sid) {
            $pdo->prepare('DELETE FROM answers WHERE session_id = ?')->execute([$sid]);
            $pdo->prepare('DELETE FROM players WHERE session_id = ?')->execute([$sid]);
            $pdo->prepare('DELETE FROM sessions WHERE id = ?')->execute([$sid]);
        }
        $pdo->prepare('DELETE FROM questions WHERE quiz_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$id]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        json_err('Could not delete quiz: ' . $e->getMessage());
    }

    json_ok(['deleted' => $id]);
}

json_err('Unknown action');
