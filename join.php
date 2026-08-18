<?php
declare(strict_types=1);

$pin = preg_replace('/\D+/', '', (string) ($_GET['pin'] ?? ''));
if (strlen($pin) !== 6) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · Join</title>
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
      <p class="tagline">Scan successful — enter a nickname to join</p>
    </header>
    <section class="panel panel-join join-only">
      <h2>Join game</h2>
      <p>PIN <strong id="pinLabel"><?= htmlspecialchars($pin, ENT_QUOTES, 'UTF-8') ?></strong></p>
      <label class="field">
        <span>Nickname</span>
        <input id="joinName" maxlength="16" placeholder="e.g. Flash" autocomplete="nickname" autofocus>
      </label>
      <input type="hidden" id="joinPin" value="<?= htmlspecialchars($pin, ENT_QUOTES, 'UTF-8') ?>">
      <button type="button" class="btn btn-accent" id="btnJoin">Join live</button>
      <p class="home-error" id="homeError" hidden></p>
    </section>
  </main>
  <script src="assets/js/home.js"></script>
</body>
</html>
