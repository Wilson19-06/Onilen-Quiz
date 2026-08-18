<?php
require __DIR__ . '/../includes/db.php';
$pdo = db();
$updated = 0;
foreach ($pdo->query('SELECT id, title FROM quizzes') as $row) {
    $title = (string) $row['title'];
    $new = $title;
    if ($title === '测试题库' || preg_match('/[\x{4e00}-\x{9fff}]/u', $title)) {
        if ($title === '测试题库') {
            $new = 'Test quiz';
        } elseif ($title === '编程常识快问') {
            $new = 'Coding basics';
        } elseif ($title === '未命名题库') {
            $new = 'Untitled quiz';
        } else {
            $new = 'Quiz #' . $row['id'];
        }
    }
    if ($new !== $title) {
        $pdo->prepare('UPDATE quizzes SET title = ? WHERE id = ?')->execute([$new, (int) $row['id']]);
        $updated++;
        echo "{$row['id']}: {$title} -> {$new}\n";
    }
}
echo "updated={$updated}\n";
