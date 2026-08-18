# FlashQuiz · Live Quiz

A Kahoot-style live quiz app for classrooms and events. A host projects questions on a big screen; players answer on their phones. Includes a question editor with optional AI generation.

![FlashQuiz home page](docs/images/01-home.png)

---

## Table of contents

1. [Quick start](#quick-start)
2. [User manual](#user-manual)
   - [Overview](#overview)
   - [Host a live game](#host-a-live-game)
   - [Join a game](#join-a-game)
   - [QR code join](#qr-code-join)
   - [During the game](#during-the-game)
   - [Question editor](#question-editor)
   - [AI question generation](#ai-question-generation)
   - [Tips & troubleshooting](#tips--troubleshooting)
3. [Requirements](#requirements)
4. [Installation](#installation)
5. [Cloud deployment](#cloud-deployment)
6. [Project layout](#project-layout)

---

## Quick start

**XAMPP (Apache):** open `http://localhost/online-quiz/`

**PHP built-in server:**

```bash
cd online-quiz
php -S 127.0.0.1:8765 -t .
```

Then open `http://127.0.0.1:8765/` in your browser.

1. Choose a quiz → click **Start live game**
2. Share the **Game PIN** or **QR code** with players
3. When everyone has joined → click **Start game**

---

## User manual

### Overview

FlashQuiz has three roles:

| Role | What they do |
|------|--------------|
| **Host** | Starts the room, shows PIN/QR on a projector, controls start / next question |
| **Player** | Joins with PIN or QR, taps colored buttons to answer |
| **Editor** | Builds quiz banks; can AI-generate questions |

Points depend on **correctness** and **speed** — faster correct answers earn more.

---

### Host a live game

1. Open the home page on the computer you will project.
2. Under **Host a live game**, pick a quiz from the dropdown.
3. Click **Start live game**.
4. Share the **Game PIN** or **QR code** with players.
5. When enough players have joined, click **Start game**.

![Host lobby with PIN and QR code](docs/images/04-host-lobby.png)

> **Important:** Open the host page using your **LAN IP** (e.g. `http://192.168.1.10/online-quiz/`) or a **public HTTPS URL** — not `localhost`. Phones cannot reach `localhost` on your computer.

---

### Join a game

**Option A — PIN on the home page**

1. On a phone (same Wi‑Fi for local use), open the FlashQuiz home page.
2. Enter the 6-digit **Game PIN** and a nickname.
3. Tap **Join live**.
4. Wait in the lobby until the host starts.

**Option B — QR code or direct link**

1. Scan the QR code on the host screen, or open the join link.
2. Enter a nickname and join.

![Join page with PIN pre-filled](docs/images/05-join.png)

---

### QR code join

1. On the host lobby, players scan the QR code with their phone camera.
2. The phone opens a join page with the PIN already filled in.
3. Enter a nickname and tap join.

If the QR link shows `localhost` or `127.0.0.1`, phones on the same network **cannot** connect. Re-open the host page via your LAN IP or cloud domain instead.

---

### During the game

**Host screen**

- Shows the current question, answer count, and leaderboard.
- Click **Next question** when ready (or use **Early next** when everyone has answered).
- Final screen shows the overall leaderboard.

**Player screen**

- Four colored answer buttons appear when a question is live.
- Tap one answer before the timer runs out.
- After each question, see your score and rank.

> **Tip:** When all players have answered, the host can skip ahead without waiting for the timer.

---

### Question editor

Open **Question editor** from the home page to manage quiz banks.

![Question editor](docs/images/03-editor.png)

1. Select a quiz on the left, or click **New** to create one.
2. Add, edit, or delete questions.
3. Each question has four choices — mark the correct one.
4. Changes are saved automatically.

On a public server, set an editor password in `data/config.local.php` (see [Cloud deployment](#cloud-deployment)).

---

### AI question generation

In the editor, click **AI generate** on a quiz:

1. Enter a topic (e.g. "Solar system", "JavaScript arrays").
2. Choose how many questions to create.
3. Click **Generate** — questions are added to the quiz.

**Without an API key:** FlashQuiz falls back to built-in local templates.

**With an API key:** Add to `data/config.local.php`:

```php
return [
    'ai' => [
        'api_key' => 'sk-...',
        'base_url' => 'https://api.openai.com/v1',  // optional
        'model' => 'gpt-4o-mini',                    // optional
    ],
];
```

Or set environment variables: `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL`.

---

### Tips & troubleshooting

| Problem | Solution |
|---------|----------|
| Phone can't join via QR | Use LAN IP or public URL, not `localhost` |
| "Invalid response" on start | Refresh the host page; don't double-click Start |
| Editor asks for password | Set `editor.password` in config, or leave empty for local dev |
| No quizzes available | Open the editor and create a quiz with at least one question |
| AI generate fails | Check API key; app falls back to templates if unset |

For the full in-app manual, open **User manual** on the home page or visit `manual.php`.

![User manual page](docs/images/02-manual.png)

---

## Requirements

- PHP **8.1+**
- Extensions: `pdo_sqlite`, `mbstring`, `json` (and `curl` for AI)
- Writable `data/` directory

---

## Installation

1. Clone or download this repository into your web root (e.g. `htdocs/online-quiz`).
2. Ensure PHP can write to the `data/` folder (SQLite database is created automatically).
3. Copy the config template:

```bash
cp data/config.local.example.php data/config.local.php
```

4. Open the site in your browser.

---

## Cloud deployment

1. Upload the project; ensure `data/` is writable by PHP.
2. Copy `data/config.local.example.php` → `data/config.local.php`.
3. Set **`editor.password`** (required on a public site).
4. Set **`app.base_url`** to your HTTPS URL, e.g. `https://quiz.example.com`.
5. Optionally set AI keys in the same file or via env vars.
6. **Apache:** `.htaccess` files already block direct access to `data/`, `scripts/`, `includes/`.
7. **Nginx:** merge rules from `deploy/nginx-deny.conf`.

Environment variable overrides: `APP_BASE_URL`, `EDITOR_PASSWORD`, `AI_API_KEY`, `AI_BASE_URL`, `AI_MODEL`.

---

## Project layout

| Path | Purpose |
|------|---------|
| `index.php` | Home — host / join |
| `host.php` | Host screen (projector) |
| `play.php` | Player screen |
| `join.php` | QR / direct join |
| `editor.php` / `login.php` | Question editor + auth |
| `manual.php` | In-app user manual |
| `api/` | JSON endpoints |
| `data/quiz.db` | SQLite database (auto-created) |
| `docs/images/` | Screenshots for this README |

---

## License

MIT — use freely for education and events.
