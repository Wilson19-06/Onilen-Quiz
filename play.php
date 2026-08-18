<?php
declare(strict_types=1);
$token = (string) ($_GET['token'] ?? '');
if ($token === '') {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · Player</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-play" data-player-token="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
  <header class="play-top">
    <div class="brand-mini">FlashQuiz</div>
    <div class="play-user">
      <strong id="playName">—</strong>
      <span id="playScore">0 pts</span>
    </div>
  </header>

  <main class="play-stage" id="playStage">
    <section data-view="lobby">
      <div class="wait-card">
        <p class="wait-title">You're in</p>
        <p class="wait-sub">Watch the big screen and wait for the host</p>
        <div class="pulse"></div>
      </div>
    </section>

    <section data-view="question" hidden>
      <p class="play-hint" id="playHint">Pick your answer</p>
      <div class="choice-pad" id="choicePad">
        <button type="button" class="choice choice-a" data-choice="a"><span>△</span></button>
        <button type="button" class="choice choice-b" data-choice="b"><span>◇</span></button>
        <button type="button" class="choice choice-c" data-choice="c"><span>○</span></button>
        <button type="button" class="choice choice-d" data-choice="d"><span>□</span></button>
      </div>
    </section>

    <section data-view="reveal" hidden>
      <div class="result-card" id="resultCard">
        <p class="result-title" id="resultTitle">—</p>
        <p class="result-sub" id="resultSub"></p>
      </div>
      <ol class="board compact" id="playBoard"></ol>
    </section>

    <section data-view="finished" hidden>
      <div class="result-card">
        <p class="result-title">Game over</p>
        <p class="result-sub" id="finalRank"></p>
      </div>
      <ol class="board compact" id="playFinalBoard"></ol>
      <a class="btn btn-accent" href="index.php">Back home</a>
    </section>
  </main>

  <script src="assets/js/play.js"></script>
</body>
</html>
