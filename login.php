<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

start_app_session();

if (!editor_auth_required()) {
    header('Location: editor.php');
    exit;
}

$error = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? 'editor.php');
if ($next === '' || !str_starts_with($next, '/') && !preg_match('#^[a-z0-9_\-./]+\.php#i', $next)) {
    $next = 'editor.php';
}
// Only allow relative local paths
if (str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'editor.php';
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if (try_editor_login($password)) {
        header('Location: ' . $next);
        exit;
    }
    $error = 'Incorrect password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · Editor login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-home page-join-qr">
  <div class="home-bg" aria-hidden="true"></div>
  <main class="home-shell join-shell">
    <header class="brand-block">
      <p class="brand">FlashQuiz</p>
      <p class="tagline">Editor access</p>
    </header>
    <section class="panel join-only">
      <h2>Sign in</h2>
      <p>Enter the editor password to manage quizzes.</p>
      <?php if ($error !== ''): ?>
        <p class="home-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>
      <form method="post" action="login.php">
        <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">
        <label class="field">
          <span>Password</span>
          <input type="password" name="password" required autofocus autocomplete="current-password">
        </label>
        <button type="submit" class="btn btn-primary" style="width:100%">Sign in</button>
      </form>
      <p style="margin-top:1rem"><a href="index.php">Back home</a></p>
    </section>
  </main>
</body>
</html>
