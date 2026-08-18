import { chromium } from 'playwright';
import { mkdir, writeFile } from 'fs/promises';
import path from 'path';
import { fileURLToPath } from 'url';

const BASE = 'http://127.0.0.1:8765';
const __dirname = path.dirname(fileURLToPath(import.meta.url));
const OUT = path.join(__dirname, '..', 'docs', 'images');

async function shot(page, name, url, opts = {}) {
  await page.goto(url, { waitUntil: 'networkidle' });
  if (opts.waitMs) await page.waitForTimeout(opts.waitMs);
  if (opts.selector) await page.waitForSelector(opts.selector, { timeout: 15000 });
  const file = path.join(OUT, `${name}.png`);
  await page.screenshot({ path: file, fullPage: !!opts.fullPage });
  console.log('saved', file);
}

async function main() {
  await mkdir(OUT, { recursive: true });

  const res = await fetch(`${BASE}/api/create.php`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ quiz_id: 1 }),
  });
  const session = await res.json();
  if (!session.ok) throw new Error(JSON.stringify(session));

  const browser = await chromium.launch();
  const page = await browser.newPage({ viewport: { width: 1280, height: 800 } });

  await shot(page, '01-home', `${BASE}/index.php`);
  await shot(page, '02-manual', `${BASE}/manual.php`, { fullPage: true });
  await shot(page, '03-editor', `${BASE}/editor.php`, { waitMs: 1500 });
  await shot(
    page,
    '04-host-lobby',
    `${BASE}/host.php?token=${encodeURIComponent(session.host_token)}`,
    { waitMs: 2000, selector: '#hostPin' }
  );
  await shot(page, '05-join', `${BASE}/join.php?pin=${session.pin}`);

  await browser.close();
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
