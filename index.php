<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pdo = db();
$quizzes = $pdo->query('SELECT id, title FROM quizzes ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · Live Quiz</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-home">
  <div class="home-bg" aria-hidden="true"></div>
  <main class="home-shell">
    <header class="brand-block">
      <p class="brand">FlashQuiz</p>
      <p class="tagline">Live quiz battles · Build your own question banks</p>
      <p class="home-links">
        <a href="editor.php">Question editor</a>
        <a href="manual.php">User manual</a>
      </p>
    </header>

    <div class="home-actions">
      <section class="panel panel-host">
        <h2>Host a live game</h2>
        <p>Project on a big screen and race in real time</p>
        <label class="field">
          <span>Quiz</span>
          <select id="quizSelect">
            <?php foreach ($quizzes as $q): ?>
              <option value="<?= (int) $q['id'] ?>"><?= htmlspecialchars($q['title'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="button" class="btn btn-primary" id="btnHost">Start live game</button>
      </section>

      <section class="panel panel-join">
        <h2>Join a game</h2>
        <p>Enter the 6-digit PIN and a nickname</p>
        <label class="field">
          <span>Game PIN</span>
          <input id="joinPin" inputmode="numeric" maxlength="6" placeholder="6-digit code" autocomplete="off">
        </label>
        <label class="field">
          <span>Nickname</span>
          <input id="joinName" maxlength="16" placeholder="e.g. Flash" autocomplete="nickname">
        </label>
        <button type="button" class="btn btn-accent" id="btnJoin">Join live</button>
      </section>
    </div>

    <p class="home-hint">Tip: when everyone has answered, the host can skip ahead without waiting for the timer.</p>
    <p class="home-error" id="homeError" hidden></p>
  </main>
  <script src="assets/js/home.js"></script>
</body>
</html>
