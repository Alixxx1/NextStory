const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms)), B = 'http://127.0.0.1:8013';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('JS ERROR', p.url(), e.message.slice(0, 120)));
  await p.goto(B + '/login', { waitUntil: 'networkidle2' });
  const red = await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    const r = await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); return (await r.json()).redirect; });
  console.log('login redirect →', red);
  for (const u of [red, '/customers', '/suppliers', '/customers', '/inventory/items', '/expenses']) { await p.goto(B + u, { waitUntil: 'networkidle2' }); await wait(500); }
  console.log('stack', await p.evaluate(() => sessionStorage.getItem('ns.nav')));
  for (let i = 0; i < 4; i++) {
    const here = new URL(p.url()).pathname; if (here === '/pos/archive') break;
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2', timeout: 8000 }).catch(() => {}), p.evaluate(() => window.NextStoreNav ? NextStoreNav.requestClose() : document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true })))]);
    await wait(500); console.log('X from', here, '→', new URL(p.url()).pathname);
  }
  // المصروفات: Enter في المبلغ يحفظ
  await p.goto(B + '/expenses', { waitUntil: 'networkidle2' }); await wait(800);
  const before = await p.evaluate(() => document.querySelectorAll('#rows tr[data-id]').length);
  await p.click('#fNote'); await p.keyboard.type('تجربة'); await p.keyboard.press('Enter');
  console.log('focus after note:', await p.evaluate(() => document.activeElement.id));
  await p.keyboard.type('15'); await p.keyboard.press('Enter'); await wait(1500);
  console.log('rows', before, '→', await p.evaluate(() => document.querySelectorAll('#rows tr[data-id]').length), 'focus', await p.evaluate(() => document.activeElement.id));
  await p.screenshot({ path: __dirname + '/all/expenses-after.png' });
  await b.close();
})();
