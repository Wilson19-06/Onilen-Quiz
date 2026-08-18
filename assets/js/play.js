const playerToken = document.body.dataset.playerToken;
let selected = null;
let lastKey = '';

async function api(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
    ...options,
  });
  const data = await res.json().catch(() => ({ ok: false, error: 'Invalid response' }));
  if (!res.ok || !data.ok) throw new Error(data.error || 'Request failed');
  return data;
}

function showView(name) {
  document.querySelectorAll('[data-view]').forEach((el) => {
    el.hidden = el.dataset.view !== name;
  });
}

function setChoicesEnabled(enabled) {
  document.querySelectorAll('.choice').forEach((btn) => {
    btn.disabled = !enabled;
  });
}

function clearSelection() {
  selected = null;
  document.querySelectorAll('.choice').forEach((b) => b.classList.remove('selected'));
}

function renderBoard(el, rows) {
  el.innerHTML = '';
  (rows || []).slice(0, 5).forEach((row, i) => {
    const li = document.createElement('li');
    li.innerHTML = `<span>#${i + 1} ${escapeHtml(row.nickname)}</span><strong>${row.score}</strong>`;
    el.appendChild(li);
  });
}

function escapeHtml(s) {
  return String(s)
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

document.getElementById('choicePad').addEventListener('click', async (e) => {
  const btn = e.target.closest('.choice');
  if (!btn || btn.disabled) return;
  const choice = btn.dataset.choice;
  selected = choice;
  document.querySelectorAll('.choice').forEach((b) => b.classList.toggle('selected', b === btn));
  setChoicesEnabled(false);
  document.getElementById('playHint').textContent = 'Submitted — waiting for reveal…';
  try {
    await api('api/answer.php', {
      method: 'POST',
      body: JSON.stringify({ player_token: playerToken, choice }),
    });
  } catch (err) {
    document.getElementById('playHint').textContent = err.message;
    clearSelection();
    setChoicesEnabled(true);
  }
});

async function poll() {
  const data = await api(`api/state.php?player_token=${encodeURIComponent(playerToken)}`);
  document.getElementById('playName').textContent = data.nickname || '—';
  document.getElementById('playScore').textContent = `${data.score ?? 0} pts`;

  const key = `${data.status}:${data.question_index}`;

  if (data.status === 'lobby') {
    showView('lobby');
  }

  if (data.status === 'question') {
    showView('question');
    if (key !== lastKey) {
      clearSelection();
      document.getElementById('playHint').textContent = 'Pick your answer';
    }
    if (data.answered) {
      setChoicesEnabled(false);
      document.getElementById('playHint').textContent = 'Submitted — waiting for reveal…';
    } else if (data.can_answer) {
      setChoicesEnabled(true);
    } else {
      setChoicesEnabled(false);
      document.getElementById('playHint').textContent = "Time's up";
    }
  }

  if (data.status === 'reveal') {
    showView('reveal');
    const card = document.getElementById('resultCard');
    const title = document.getElementById('resultTitle');
    const sub = document.getElementById('resultSub');
    if (!data.answered) {
      card.className = 'result-card bad';
      title.textContent = 'No answer';
      sub.textContent = `Correct: ${(data.question?.correct || '').toUpperCase()}`;
    } else if (data.my_answer?.is_correct) {
      card.className = 'result-card good';
      title.textContent = 'Correct!';
      sub.textContent = `+${data.my_answer.points} pts`;
    } else {
      card.className = 'result-card bad';
      title.textContent = 'Wrong';
      sub.textContent = `Correct: ${(data.question?.correct || '').toUpperCase()}`;
    }
    renderBoard(document.getElementById('playBoard'), data.leaderboard);
  }

  if (data.status === 'finished') {
    showView('finished');
    const rank = (data.leaderboard || []).findIndex((r) => r.nickname === data.nickname);
    document.getElementById('finalRank').textContent =
      rank >= 0 ? `Your rank: #${rank + 1} · ${data.score} pts` : `${data.score} pts`;
    renderBoard(document.getElementById('playFinalBoard'), data.leaderboard);
  }

  lastKey = key;
}

poll().catch((e) => alert(e.message));
setInterval(() => {
  poll().catch(() => {});
}, 800);
