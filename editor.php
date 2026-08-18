<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_editor_auth(false);
$authOn = editor_auth_required();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>FlashQuiz · Editor</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=ZCOOL+KuaiLe&family=DM+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="page-editor">
  <header class="editor-top">
    <a class="brand-mini" href="index.php">FlashQuiz</a>
    <h1>Question editor</h1>
    <div class="editor-top-actions">
      <a class="btn btn-ghost btn-sm" href="manual.php">Manual</a>
      <?php if ($authOn): ?>
        <a class="btn btn-ghost btn-sm" href="logout.php">Log out</a>
      <?php endif; ?>
      <a class="btn btn-ghost" href="index.php">Home</a>
    </div>
  </header>

  <main class="editor-shell">
    <aside class="editor-side panel">
      <div class="side-head">
        <h2>My quizzes</h2>
        <button type="button" class="btn btn-primary btn-sm" id="btnNewQuiz">New</button>
      </div>
      <ul class="quiz-list" id="quizList"></ul>
    </aside>

    <section class="editor-main panel" id="editorMain">
      <p class="empty-hint" id="emptyHint">Select a quiz on the left, or create a new one.</p>
      <div id="editorBody" hidden>
        <div class="editor-title-row">
          <input id="quizTitle" maxlength="80" placeholder="Quiz title">
          <button type="button" class="btn btn-primary btn-sm" id="btnSaveTitle">Save title</button>
          <button type="button" class="btn btn-danger btn-sm" id="btnDeleteQuiz">Delete quiz</button>
        </div>
        <div class="q-toolbar">
          <strong id="qCount">0 questions</strong>
          <div class="q-toolbar-actions">
            <button type="button" class="btn btn-accent btn-sm" id="btnGenerate">AI generate</button>
            <button type="button" class="btn btn-primary btn-sm" id="btnAddQuestion">Add manually</button>
          </div>
        </div>
        <p class="ai-status" id="aiStatus">Checking AI config…</p>
        <div id="questionList" class="question-list"></div>
      </div>
    </section>
  </main>

  <dialog class="q-dialog" id="qDialog">
    <form method="dialog" id="qForm" class="q-form">
      <h3 id="qDialogTitle">Edit question</h3>
      <label class="field"><span>Prompt</span><textarea id="fPrompt" rows="3" required></textarea></label>
      <label class="field"><span>Option A</span><input id="fA" required></label>
      <label class="field"><span>Option B</span><input id="fB" required></label>
      <label class="field"><span>Option C</span><input id="fC" required></label>
      <label class="field"><span>Option D</span><input id="fD" required></label>
      <div class="field-row">
        <label class="field"><span>Correct answer</span>
          <select id="fCorrect">
            <option value="a">A</option>
            <option value="b">B</option>
            <option value="c">C</option>
            <option value="d">D</option>
          </select>
        </label>
        <label class="field"><span>Time limit (sec)</span>
          <input id="fTime" type="number" min="5" max="120" value="20">
        </label>
      </div>
      <div class="dialog-actions">
        <button type="submit" class="btn btn-primary" value="save" id="btnSaveQ">Save</button>
        <button type="button" class="btn btn-ghost" id="btnCancelQ">Cancel</button>
      </div>
    </form>
  </dialog>

  <dialog class="q-dialog" id="genDialog">
    <form method="dialog" id="genForm" class="q-form">
      <h3>Generate questions</h3>
      <p class="dialog-note" id="genNote">Enter a topic, or paste study material.</p>
      <label class="field"><span>Topic</span><input id="gTopic" placeholder="e.g. Intro to buoyancy" maxlength="80"></label>
      <label class="field"><span>Study material (optional)</span><textarea id="gMaterial" rows="5" placeholder="Paste notes, slides, or textbook excerpts…"></textarea></label>
      <div class="field-row">
        <label class="field"><span>Count</span><input id="gCount" type="number" min="1" max="15" value="5"></label>
        <label class="field"><span>Default time (sec)</span><input id="gTime" type="number" min="5" max="120" value="20"></label>
      </div>
      <label class="field"><span>Temporary API key (optional)</span><input id="gApiKey" type="password" placeholder="Use if config.local.php is not set" autocomplete="off"></label>
      <label class="check-row">
        <input type="checkbox" id="gForceLocal">
        <span>Force local templates (no AI call)</span>
      </label>
      <div class="dialog-actions">
        <button type="submit" class="btn btn-accent" id="btnDoGenerate">Generate</button>
        <button type="button" class="btn btn-ghost" id="btnCancelGen">Cancel</button>
      </div>
    </form>
  </dialog>

  <script src="assets/js/editor.js"></script>
</body>
</html>
