<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data';
    if (!is_dir($dir)) {
        if (!@mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create data directory. Make sure data/ is writable by PHP.');
        }
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('data/ is not writable by PHP. Fix folder permissions before deploying.');
    }

    $path = $dir . DIRECTORY_SEPARATOR . 'quiz.db';
    $needsSeed = !file_exists($path);

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    try {
        $pdo->exec('PRAGMA journal_mode = WAL');
    } catch (Throwable $e) {
        // Some hosts disallow WAL; continue with default journal.
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS quizzes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT (datetime('now'))
        );

        CREATE TABLE IF NOT EXISTS questions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            quiz_id INTEGER NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            prompt TEXT NOT NULL,
            option_a TEXT NOT NULL,
            option_b TEXT NOT NULL,
            option_c TEXT NOT NULL,
            option_d TEXT NOT NULL,
            correct TEXT NOT NULL CHECK(correct IN ('a','b','c','d')),
            time_limit INTEGER NOT NULL DEFAULT 20,
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            quiz_id INTEGER NOT NULL,
            pin TEXT NOT NULL UNIQUE,
            host_token TEXT NOT NULL UNIQUE,
            status TEXT NOT NULL DEFAULT 'lobby'
                CHECK(status IN ('lobby','question','reveal','finished')),
            question_index INTEGER NOT NULL DEFAULT -1,
            question_ends_at INTEGER,
            created_at TEXT NOT NULL DEFAULT (datetime('now')),
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id)
        );

        CREATE TABLE IF NOT EXISTS players (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_id INTEGER NOT NULL,
            nickname TEXT NOT NULL,
            token TEXT NOT NULL UNIQUE,
            score INTEGER NOT NULL DEFAULT 0,
            joined_at TEXT NOT NULL DEFAULT (datetime('now')),
            UNIQUE(session_id, nickname),
            FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS answers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            session_id INTEGER NOT NULL,
            player_id INTEGER NOT NULL,
            question_id INTEGER NOT NULL,
            choice TEXT NOT NULL CHECK(choice IN ('a','b','c','d')),
            is_correct INTEGER NOT NULL DEFAULT 0,
            points INTEGER NOT NULL DEFAULT 0,
            answered_at INTEGER NOT NULL,
            UNIQUE(session_id, player_id, question_id),
            FOREIGN KEY (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
            FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
            FOREIGN KEY (question_id) REFERENCES questions(id)
        );
    ");

    if ($needsSeed) {
        seedDemoQuiz($pdo);
    }

    return $pdo;
}

function seedDemoQuiz(PDO $pdo): void
{
    $pdo->exec("INSERT INTO quizzes (title) VALUES ('Coding basics')");
    $quizId = (int) $pdo->lastInsertId();

    $questions = [
        ['What does HTML stand for?', 'HyperText Markup Language', 'Home Tool Markup Language', 'Hyperlink Text Language', 'High-speed Transfer Markup Language', 'a', 20],
        ['Which is NOT one of the three core front-end technologies?', 'HTML', 'CSS', 'JavaScript', 'Python', 'd', 15],
        ['What is the default HTTP port?', '21', '22', '80', '443', 'c', 15],
        ['In CSS, which is commonly used to center a block horizontally?', 'margin: auto', 'float: center', 'align: middle', 'center: true', 'a', 20],
        ['Which Git command creates a new commit?', 'git push', 'git commit', 'git clone', 'git pull', 'b', 15],
    ];

    $stmt = $pdo->prepare("
        INSERT INTO questions
        (quiz_id, sort_order, prompt, option_a, option_b, option_c, option_d, correct, time_limit)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($questions as $i => $q) {
        $stmt->execute([$quizId, $i, $q[0], $q[1], $q[2], $q[3], $q[4], $q[5], $q[6]]);
    }
}
