<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$hostToken = (string) ($_GET['token'] ?? '');
if ($hostToken === '') {
    header('Location: index.php');
    exit;
}

$joinBase = public_base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FlashQuiz · Host</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body
  class="page-host"
  data-host-token="<?= htmlspecialchars($hostToken, ENT_QUOTES, 'UTF-8') ?>"
  data-join-base="<?= htmlspecialchars($joinBase, ENT_QUOTES, 'UTF-8') ?>"
>
  <div class="host-top">
    <div class="brand-mini">FlashQuiz</div>
    <div class="pin-board">
      <span>Game PIN</span>
      <strong id="hostPin">------</strong>
      <em>Scan the QR code or enter the PIN on phones</em>
    </div>
    <div class="host-meta">
      <span id="hostQuizTitle">—</span>
      <span id="hostPlayers">0 players</span>
    </div>
  </div>

  <main class="host-stage" id="hostStage">
    <section class="stage-lobby" data-view="lobby">
      <h1>Waiting for players</h1>
      <p>Project this page — students can scan to join</p>
      <div class="lobby-join-row">
        <div class="qr-wrap">
          <div id="joinQr" class="join-qr"></div>
          <p class="qr-hint" id="qrHint">Join link loading…</p>
          <p class="qr-warn" id="qrWarn" hidden>
            Open this host page via your LAN IP (e.g. http://192.168.x.x/…) so phones can scan successfully.
          </p>
        </div>
        <div class="lobby-side">
          <ul class="lobby-list" id="lobbyList"></ul>
          <button type="button" class="btn btn-primary btn-xl" id="btnStart" disabled>Start game</button>
        </div>
      </div>
    </section>

    <section class="stage-question" data-view="question" hidden>
      <div class="q-progress"><span id="qIndex">1</span> / <span id="qTotal">5</span></div>
      <div class="timer-ring"><span id="timerNum">20</span></div>
      <h1 class="q-prompt" id="qPrompt"></h1>
      <div class="option-grid host-options" id="hostOptions"></div>
      <p class="answer-count" id="answerCount">Answered 0</p>
      <button type="button" class="btn btn-accent btn-xl" id="btnEarlyNext" hidden>Everyone answered · Next</button>
    </section>

    <section class="stage-reveal" data-view="reveal" hidden>
      <div class="q-progress"><span id="rIndex">1</span> / <span id="rTotal">5</span></div>
      <h1 class="q-prompt" id="rPrompt"></h1>
      <div class="option-grid host-options" id="revealOptions"></div>
      <ol class="board" id="revealBoard"></ol>
      <button type="button" class="btn btn-primary btn-xl" id="btnNext">Next question</button>
    </section>

    <section class="stage-finished" data-view="finished" hidden>
      <h1>Game over</h1>
      <ol class="board board-final" id="finalBoard"></ol>
      <a class="btn btn-accent" href="index.php">Play again</a>
    </section>
  </main>

  <script src="assets/js/vendor/qrcode.min.js"></script>
  <script src="assets/js/host.js"></script>
</body>
</html>
