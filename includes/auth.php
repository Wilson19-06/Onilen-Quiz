<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('flashquiz_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function editor_logged_in(): bool
{
    if (!editor_auth_required()) {
        return true;
    }
    start_app_session();
    return !empty($_SESSION['editor_ok']);
}

function require_editor_auth(bool $json = false): void
{
    if (editor_logged_in()) {
        return;
    }
    if ($json) {
        require_once __DIR__ . '/helpers.php';
        json_err('Editor login required', 401);
    }
    $next = (string) ($_SERVER['REQUEST_URI'] ?? 'editor.php');
    header('Location: login.php?next=' . rawurlencode($next));
    exit;
}

function try_editor_login(string $password): bool
{
    if (!editor_auth_required()) {
        return true;
    }
    $expected = editor_password();
    if (!hash_equals($expected, $password)) {
        return false;
    }
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['editor_ok'] = true;
    return true;
}

function editor_logout(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
}
