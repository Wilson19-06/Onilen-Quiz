<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · User Manual</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-manual">
  <header class="editor-top">
    <a class="brand-mini" href="index.php">FlashQuiz</a>
    <h1>User Manual</h1>
    <a class="btn btn-ghost" href="index.php">Home</a>
  </header>

  <main class="manual-shell">
    <nav class="manual-toc panel">
      <h2>Contents</h2>
      <ol>
        <li><a href="#overview">Overview</a></li>
        <li><a href="#host">Host a live game</a></li>
        <li><a href="#join">Join a game</a></li>
        <li><a href="#qr">QR code join</a></li>
        <li><a href="#play">During the game</a></li>
        <li><a href="#editor">Question editor</a></li>
        <li><a href="#ai">AI generate</a></li>
        <li><a href="#tips">Tips &amp; troubleshooting</a></li>
      </ol>
    </nav>

    <article class="manual-body panel">
      <section id="overview">
        <h2>1. Overview</h2>
        <p>FlashQuiz is a live classroom-style quiz app. A host shows questions on a big screen; players answer on their phones. Points depend on correctness and speed.</p>
        <ul>
          <li><strong>Host</strong> — starts the room, shows PIN/QR, controls start / next question</li>
          <li><strong>Player</strong> — joins with PIN or QR, taps colored buttons to answer</li>
          <li><strong>Editor</strong> — builds quiz banks and can AI-generate questions</li>
        </ul>
      </section>

      <section id="host">
        <h2>2. Host a live game</h2>
        <ol>
          <li>Open the home page on the computer you will project.</li>
          <li>Under <em>Host a live game</em>, choose a quiz.</li>
          <li>Click <strong>Start live game</strong>.</li>
          <li>Share the <strong>Game PIN</strong> or the <strong>QR code</strong> with players.</li>
          <li>When enough players have joined, click <strong>Start game</strong>.</li>
        </ol>
        <p class="manual-note">Prefer opening the host page with your LAN IP or public HTTPS URL (not <code>localhost</code>) so phones can reach the join link.</p>
      </section>

      <section id="join">
        <h2>3. Join a game</h2>
        <ol>
          <li>On a phone (same Wi‑Fi for local use), open the FlashQuiz home page.</li>
          <li>Enter the 6-digit <strong>Game PIN</strong> and a nickname.</li>
          <li>Tap <strong>Join live</strong>.</li>
          <li>Wait on the lobby screen until the host starts.</li>
        </ol>
      </section>

      <section id="qr">
        <h2>4. QR code join</h2>
        <ol>
          <li>On the host lobby, scan the QR code with a phone camera.</li>
          <li>The phone opens a join page with the PIN filled in.</li>
          <li>Enter a nickname and join.</li>
        </ol>
        <p class="manual-note">If the QR contains <code>localhost</code>, phones cannot join. Open the host page via <code>http://192.168.x.x/...</code> (LAN) or your cloud domain instead.</p>
      </section>

      <section id="play">
        <h2>5. During the game</h2>
        <h3>Host screen</h3>
        <ul>
          <li>Shows the question, timer, options, and how many players answered.</li>
          <li>When <strong>everyone has answered</strong>, click <strong>Everyone answered · Next</strong> to reveal and move on without waiting for the timer.</li>
          <li>On the reveal screen, click <strong>Next question</strong> (or <strong>Final results</strong> on the last question).</li>
        </ul>
        <h3>Player screen</h3>
        <ul>
          <li>During a question, only colored shape buttons are shown (options appear on the big screen).</li>
          <li>Tap once to lock in an answer. You cannot change it afterward.</li>
          <li>After reveal, you see correct/wrong, points, and a short leaderboard.</li>
        </ul>
        <h3>Scoring</h3>
        <p>Wrong answers score <strong>0</strong>. Correct answers score about <strong>500–1000</strong> points — faster answers score higher.</p>
      </section>

      <section id="editor">
        <h2>6. Question editor</h2>
        <ol>
          <li>From home, open <strong>Question editor</strong> (may ask for a password on public servers).</li>
          <li>Click <strong>New</strong> to create a quiz, or select an existing one.</li>
          <li>Use <strong>Add manually</strong> to write a 4-option question, set the correct answer and time limit.</li>
          <li>Edit or delete questions anytime. Save the quiz title if you rename it.</li>
        </ol>
        <p>Quizzes with at least one question can be used for live games on the home page.</p>
      </section>

      <section id="ai">
        <h2>7. AI generate</h2>
        <ol>
          <li>In the editor, select a quiz and click <strong>AI generate</strong>.</li>
          <li>Enter a topic and/or paste study material; choose how many questions to create.</li>
          <li>Generated questions are saved into the current quiz — <strong>always review</strong> answers.</li>
        </ol>
        <p class="manual-note">If no API key is configured, FlashQuiz uses local templates (lower quality). For real AI output, set a key in <code>data/config.local.php</code> (see README).</p>
      </section>

      <section id="tips">
        <h2>8. Tips &amp; troubleshooting</h2>
        <table class="manual-table">
          <thead>
            <tr><th>Issue</th><th>What to try</th></tr>
          </thead>
          <tbody>
            <tr>
              <td>QR scan fails</td>
              <td>Host via LAN IP or HTTPS domain, not localhost.</td>
            </tr>
            <tr>
              <td>“Reveal this question first”</td>
              <td>Game already started — wait for answers or use Everyone answered · Next. Avoid double-clicking Start.</td>
            </tr>
            <tr>
              <td>Cannot start live game</td>
              <td>Quiz must contain at least one question.</td>
            </tr>
            <tr>
              <td>Editor asks for password</td>
              <td>Use the password from server config, or ask your admin.</td>
            </tr>
            <tr>
              <td>Phone cannot scroll / button cut off</td>
              <td>Hard-refresh the page; content should scroll on mobile.</td>
            </tr>
            <tr>
              <td>Players on different networks</td>
              <td>Deploy FlashQuiz to a public URL (cloud) so everyone can reach it.</td>
            </tr>
          </tbody>
        </table>
      </section>

      <p class="manual-foot">
        <a class="btn btn-primary" href="index.php">Back to FlashQuiz</a>
        <a class="btn btn-ghost" href="editor.php">Open editor</a>
      </p>
    </article>
  </main>
</body>
</html>
