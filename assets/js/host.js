const hostToken = document.body.dataset.hostToken;
const joinBase = (document.body.dataset.joinBase || '').replace(/\/$/, '');
const SHAPES = { a: '△', b: '◇', c: '○', d: '□' };
const LABELS = ['a', 'b', 'c', 'd'];

let timerHandle = null;
let timerEndsAt = null;
let lastQrPin = '';
let qrcode = null;
let hostBusy = false;

function joinUrlForPin(pin) {
  return `${joinBase}/join.php?pin=${encodeURIComponent(pin)}`;
}

function renderJoinQr(pin) {
  if (!pin || pin === lastQrPin || typeof QRCode === 'undefined') return;
  lastQrPin = pin;
  const box = document.getElementById('joinQr');
  const hint = document.getElementById('qrHint');
  const warn = document.getElementById('qrWarn');
  const url = joinUrlForPin(pin);
  box.innerHTML = '';
  qrcode = new QRCode(box, {
    text: url,
    width: 200,
    height: 200,
    colorDark: '#1a1f16',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.M,
  });
  hint.textContent = url;
  const host = location.hostname;
  const isLocal = host === 'localhost' || host === '127.0.0.1';
  warn.hidden = !isLocal;
}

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

function renderOptions(target, question, { reveal = false, stats = null } = {}) {
  target.innerHTML = '';
  if (!question) return;
  LABELS.forEach((key) => {
    const div = document.createElement('div');
    div.className = `opt opt-${key}`;
    if (reveal) {
      if (question.correct === key) div.classList.add('correct');
      else div.classList.add('dim');
    }
    const count = stats ? (stats[key] || 0) : null;
    div.innerHTML = `
      <span class="shape">${SHAPES[key]}</span>
      <span>${question.options[key]}${count !== null ? ` · ${count}` : ''}</span>
    `;
    target.appendChild(div);
  });
}

function renderBoard(el, rows) {
  el.innerHTML = '';
  (rows || []).forEach((row, i) => {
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

function tickTimer(endsAt, serverSkew) {
  if (timerEndsAt === endsAt) return;
  timerEndsAt = endsAt;
  clearInterval(timerHandle);
  const el = document.getElementById('timerNum');
  const update = () => {
    const left = Math.max(0, endsAt - (Math.floor(Date.now() / 1000) + serverSkew));
    el.textContent = String(left);
    if (left <= 0) clearInterval(timerHandle);
  };
  update();
  timerHandle = setInterval(update, 250);
}

async function hostAction(action) {
  return api('api/host.php', {
    method: 'POST',
    body: JSON.stringify({ host_token: hostToken, action }),
  });
}

document.getElementById('btnStart').addEventListener('click', async () => {
  if (hostBusy) return;
  const btn = document.getElementById('btnStart');
  hostBusy = true;
  btn.disabled = true;
  try {
    await hostAction('start');
    await poll();
  } catch (e) {
    alert(e.message);
    btn.disabled = false;
  } finally {
    hostBusy = false;
  }
});

async function goNext(btn) {
  if (hostBusy) return;
  hostBusy = true;
  btn.disabled = true;
  try {
    await hostAction('next');
    timerEndsAt = null;
    await poll();
  } catch (e) {
    alert(e.message);
  } finally {
    btn.disabled = false;
    hostBusy = false;
  }
}

document.getElementById('btnNext').addEventListener('click', (e) => goNext(e.currentTarget));
document.getElementById('btnEarlyNext').addEventListener('click', async (e) => {
  if (hostBusy) return;
  const btn = e.currentTarget;
  hostBusy = true;
  btn.disabled = true;
  try {
    // Reveal first so players see the result, then advance
    await hostAction('early_next');
    timerEndsAt = null;
    await poll();
    await new Promise((r) => setTimeout(r, 1200));
    await hostAction('next');
    await poll();
  } catch (err) {
    alert(err.message);
  } finally {
    btn.disabled = false;
    hostBusy = false;
  }
});

async function poll() {
  const data = await api(`api/state.php?host_token=${encodeURIComponent(hostToken)}`);
  const skew = data.server_time - Math.floor(Date.now() / 1000);

  document.getElementById('hostPin').textContent = data.pin;
  document.getElementById('hostQuizTitle').textContent = data.quiz_title;
  document.getElementById('hostPlayers').textContent = `${data.player_count} players`;
  if (data.pin) renderJoinQr(data.pin);

  const earlyBtn = document.getElementById('btnEarlyNext');

  if (data.status === 'lobby') {
    showView('lobby');
    earlyBtn.hidden = true;
    const list = document.getElementById('lobbyList');
    list.innerHTML = '';
    (data.players || []).forEach((p) => {
      const li = document.createElement('li');
      li.textContent = p.nickname;
      list.appendChild(li);
    });
    document.getElementById('btnStart').disabled = data.player_count < 1;
  }

  if (data.status === 'question') {
    showView('question');
    const q = data.question;
    document.getElementById('qIndex').textContent = String(data.question_index + 1);
    document.getElementById('qTotal').textContent = String(data.total);
    document.getElementById('qPrompt').textContent = q?.prompt || '';
    renderOptions(document.getElementById('hostOptions'), q, { reveal: false });
    if (data.ends_at) tickTimer(data.ends_at, skew);
    const answered = data.answered_count ?? 0;
    document.getElementById('answerCount').textContent = `Answered ${answered} / ${data.player_count}`;
    earlyBtn.hidden = !data.all_answered;
    const isLast = data.question_index + 1 >= data.total;
    earlyBtn.textContent = isLast ? 'Everyone answered · Final results' : 'Everyone answered · Next';
  } else {
    earlyBtn.hidden = true;
  }

  if (data.status === 'reveal') {
    showView('reveal');
    const q = data.question;
    document.getElementById('rIndex').textContent = String(data.question_index + 1);
    document.getElementById('rTotal').textContent = String(data.total);
    document.getElementById('rPrompt').textContent = q?.prompt || '';
    renderOptions(document.getElementById('revealOptions'), q, { reveal: true, stats: data.stats });
    renderBoard(document.getElementById('revealBoard'), data.leaderboard);
    const isLast = data.question_index + 1 >= data.total;
    document.getElementById('btnNext').textContent = isLast ? 'Final results' : 'Next question';
  }

  if (data.status === 'finished') {
    showView('finished');
    renderBoard(document.getElementById('finalBoard'), data.leaderboard);
  }
}

poll().catch((e) => alert(e.message));
setInterval(() => {
  poll().catch(() => {});
}, 800);
