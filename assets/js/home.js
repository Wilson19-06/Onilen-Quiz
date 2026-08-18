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
  if (!res.ok || !data.ok) {
    throw new Error(data.error || 'Request failed');
  }
  return data;
}

function showError(msg) {
  const el = document.getElementById('homeError');
  if (!el) {
    alert(msg);
    return;
  }
  el.hidden = false;
  el.textContent = msg;
}

const btnHost = document.getElementById('btnHost');
if (btnHost) {
  btnHost.addEventListener('click', async () => {
    btnHost.disabled = true;
    try {
      const quizId = Number(document.getElementById('quizSelect').value);
      if (!quizId) throw new Error('Create a quiz in the editor first');
      const data = await api('api/create.php', {
        method: 'POST',
        body: JSON.stringify({ quiz_id: quizId }),
      });
      location.href = `host.php?token=${encodeURIComponent(data.host_token)}`;
    } catch (e) {
      showError(e.message);
      btnHost.disabled = false;
    }
  });
}

const btnJoin = document.getElementById('btnJoin');
if (btnJoin) {
  btnJoin.addEventListener('click', async () => {
    btnJoin.disabled = true;
    try {
      const pin = document.getElementById('joinPin').value.trim();
      const nickname = document.getElementById('joinName').value.trim();
      const data = await api('api/join.php', {
        method: 'POST',
        body: JSON.stringify({ pin, nickname }),
      });
      location.href = `play.php?token=${encodeURIComponent(data.player_token)}`;
    } catch (e) {
      showError(e.message);
      btnJoin.disabled = false;
    }
  });
}

const joinPin = document.getElementById('joinPin');
if (joinPin) {
  joinPin.addEventListener('input', (e) => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 6);
  });

  const params = new URLSearchParams(location.search);
  const pinFromUrl = (params.get('pin') || '').replace(/\D/g, '').slice(0, 6);
  if (pinFromUrl.length === 6 && !joinPin.value) {
    joinPin.value = pinFromUrl;
  }
}
