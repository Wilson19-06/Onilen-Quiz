const state = {
  quizzes: [],
  quizId: null,
  questions: [],
  editingQuestionId: null,
};

async function api(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options,
  });
  const raw = await res.text();
  let data;
  try {
    data = JSON.parse(raw);
  } catch (e) {
    const plain = raw.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
    throw new Error(plain ? plain.slice(0, 180) : `Invalid response (HTTP ${res.status})`);
  }
  if (!res.ok || !data.ok) throw new Error(data.error || 'Request failed');
  return data;
}

function escapeHtml(s) {
  return String(s)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

async function loadQuizzes() {
  const data = await api('api/quizzes.php');
  state.quizzes = data.quizzes || [];
  const list = document.getElementById('quizList');
  list.innerHTML = '';
  state.quizzes.forEach((q) => {
    const li = document.createElement('li');
    li.className = state.quizId === Number(q.id) ? 'active' : '';
    li.innerHTML = `<button type="button" data-id="${q.id}"><strong>${escapeHtml(q.title)}</strong><span>${q.question_count} Qs</span></button>`;
    list.appendChild(li);
  });
}

async function loadQuiz(id) {
  state.quizId = id;
  const data = await api(`api/quizzes.php?id=${id}`);
  document.getElementById('emptyHint').hidden = true;
  document.getElementById('editorBody').hidden = false;
  document.getElementById('quizTitle').value = data.quiz.title;
  state.questions = data.questions || [];
  renderQuestions();
  await loadQuizzes();
}

function renderQuestions() {
  document.getElementById('qCount').textContent = `${state.questions.length} questions`;
  const box = document.getElementById('questionList');
  box.innerHTML = '';
  state.questions.forEach((q, i) => {
    const card = document.createElement('article');
    card.className = 'q-card';
    card.innerHTML = `
      <header>
        <strong>Q${i + 1}</strong>
        <span>${q.time_limit}s · Answer ${q.correct.toUpperCase()}</span>
      </header>
      <p>${escapeHtml(q.prompt)}</p>
      <ul>
        <li class="${q.correct === 'a' ? 'right' : ''}">A. ${escapeHtml(q.option_a)}</li>
        <li class="${q.correct === 'b' ? 'right' : ''}">B. ${escapeHtml(q.option_b)}</li>
        <li class="${q.correct === 'c' ? 'right' : ''}">C. ${escapeHtml(q.option_c)}</li>
        <li class="${q.correct === 'd' ? 'right' : ''}">D. ${escapeHtml(q.option_d)}</li>
      </ul>
      <div class="q-card-actions">
        <button type="button" class="btn btn-ghost btn-sm" data-edit="${q.id}">Edit</button>
        <button type="button" class="btn btn-danger btn-sm" data-del="${q.id}">Delete</button>
      </div>
    `;
    box.appendChild(card);
  });
}

document.getElementById('quizList').addEventListener('click', (e) => {
  const btn = e.target.closest('button[data-id]');
  if (!btn) return;
  loadQuiz(Number(btn.dataset.id)).catch((err) => alert(err.message));
});

document.getElementById('btnNewQuiz').addEventListener('click', async () => {
  const title = prompt('New quiz title', 'Untitled quiz');
  if (!title) return;
  try {
    const data = await api('api/quizzes.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'create', title: title.trim() }),
    });
    await loadQuiz(data.id);
  } catch (err) {
    alert(err.message);
  }
});

document.getElementById('btnSaveTitle').addEventListener('click', async () => {
  try {
    await api('api/quizzes.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'update', id: state.quizId, title: document.getElementById('quizTitle').value.trim() }),
    });
    await loadQuizzes();
  } catch (err) {
    alert(err.message);
  }
});

document.getElementById('btnDeleteQuiz').addEventListener('click', async () => {
  if (!confirm('Delete this entire quiz and all of its questions?')) return;
  try {
    await api('api/quizzes.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete', id: state.quizId }),
    });
    state.quizId = null;
    document.getElementById('editorBody').hidden = true;
    document.getElementById('emptyHint').hidden = false;
    await loadQuizzes();
  } catch (err) {
    alert(err.message);
  }
});

const dialog = document.getElementById('qDialog');

function openQuestionDialog(q = null) {
  state.editingQuestionId = q ? q.id : null;
  document.getElementById('qDialogTitle').textContent = q ? 'Edit question' : 'Add question';
  document.getElementById('fPrompt').value = q?.prompt || '';
  document.getElementById('fA').value = q?.option_a || '';
  document.getElementById('fB').value = q?.option_b || '';
  document.getElementById('fC').value = q?.option_c || '';
  document.getElementById('fD').value = q?.option_d || '';
  document.getElementById('fCorrect').value = q?.correct || 'a';
  document.getElementById('fTime').value = String(q?.time_limit || 20);
  dialog.showModal();
}

document.getElementById('btnAddQuestion').addEventListener('click', () => openQuestionDialog());
document.getElementById('btnCancelQ').addEventListener('click', () => dialog.close());

document.getElementById('questionList').addEventListener('click', (e) => {
  const editId = e.target.closest('[data-edit]')?.dataset.edit;
  const delId = e.target.closest('[data-del]')?.dataset.del;
  if (editId) {
    const q = state.questions.find((x) => String(x.id) === String(editId));
    if (q) openQuestionDialog(q);
  }
  if (delId) {
    if (!confirm('Delete this question?')) return;
    api('api/questions.php', {
      method: 'POST',
      body: JSON.stringify({ action: 'delete', id: Number(delId) }),
    })
      .then(() => loadQuiz(state.quizId))
      .catch((err) => alert(err.message));
  }
});

document.getElementById('qForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    quiz_id: state.quizId,
    id: state.editingQuestionId,
    prompt: document.getElementById('fPrompt').value.trim(),
    option_a: document.getElementById('fA').value.trim(),
    option_b: document.getElementById('fB').value.trim(),
    option_c: document.getElementById('fC').value.trim(),
    option_d: document.getElementById('fD').value.trim(),
    correct: document.getElementById('fCorrect').value,
    time_limit: Number(document.getElementById('fTime').value),
  };
  try {
    if (state.editingQuestionId) {
      await api('api/questions.php', {
        method: 'POST',
        body: JSON.stringify({ ...payload, action: 'update' }),
      });
    } else {
      await api('api/questions.php', {
        method: 'POST',
        body: JSON.stringify({ ...payload, action: 'create' }),
      });
    }
    dialog.close();
    await loadQuiz(state.quizId);
  } catch (err) {
    alert(err.message);
  }
});

const genDialog = document.getElementById('genDialog');

async function refreshAiStatus() {
  const el = document.getElementById('aiStatus');
  try {
    const data = await api('api/generate.php');
    const ai = data.ai || {};
    if (ai.configured) {
      el.textContent = `AI ready: ${ai.provider} / ${ai.model}`;
      el.className = 'ai-status ok';
      document.getElementById('genNote').textContent = 'Uses your configured AI API. Review answers after generating.';
    } else {
      el.textContent = 'No API key — local templates will be used (or paste a temporary key in the dialog).';
      el.className = 'ai-status warn';
      document.getElementById('genNote').textContent = 'Without AI config, local templates are used. Paste a temporary API key to call AI.';
    }
  } catch (err) {
    el.textContent = 'Could not check AI config';
    el.className = 'ai-status warn';
  }
}

document.getElementById('btnGenerate').addEventListener('click', () => {
  if (!state.quizId) {
    alert('Select a quiz first');
    return;
  }
  genDialog.showModal();
});
document.getElementById('btnCancelGen').addEventListener('click', () => genDialog.close());

document.getElementById('genForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = document.getElementById('btnDoGenerate');
  btn.disabled = true;
  btn.textContent = 'Generating…';
  try {
    const data = await api('api/generate.php', {
      method: 'POST',
      body: JSON.stringify({
        quiz_id: state.quizId,
        topic: document.getElementById('gTopic').value.trim(),
        material: document.getElementById('gMaterial').value.trim(),
        count: Number(document.getElementById('gCount').value),
        time_limit: Number(document.getElementById('gTime').value),
        api_key: document.getElementById('gApiKey').value.trim(),
        force_local: document.getElementById('gForceLocal').checked,
        save: true,
      }),
    });
    genDialog.close();
    await loadQuiz(state.quizId);
    alert(`Generated ${data.count} questions (${data.mode})\n${data.hint || ''}`);
  } catch (err) {
    alert(err.message);
  } finally {
    btn.disabled = false;
    btn.textContent = 'Generate';
  }
});

refreshAiStatus();
loadQuizzes().catch((err) => alert(err.message));

const params = new URLSearchParams(location.search);
if (params.get('id')) {
  loadQuiz(Number(params.get('id'))).catch((err) => alert(err.message));
}
