// صور الشاشات (قبل/بعد) من نسخة الديمو 8013: node shoot.js before|after
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/' + (process.argv[2] || 'before') + '/', wait = ms => new Promise(r => setTimeout(r, ms));
require('fs').mkdirSync(out, { recursive: true });
const PAGES = process.argv[3] ? process.argv.slice(3).map(x => x.split('=')) : [['login', '/login', 0], ['archive', '/pos/archive'], ['sales', '/pos/sales'], ['items', '/inventory/items'], ['customers', '/customers'],
  ['purchases', '/purchases/create'], ['shift', '/reports/shift'], ['comprehensive', '/reports/comprehensive'], ['settings', '/settings']];
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768, deviceScaleFactor: 1 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' }); await wait(800);
  await p.screenshot({ path: out + 'login.png' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  for (const [n, u] of PAGES.slice(1)) {
    try { await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'networkidle2', timeout: 20000 }); await wait(1500); await p.screenshot({ path: out + n + '.png' }); console.log('ok', n); }
    catch (e) { console.log('fail', n, e.message); }
  }
  await b.close();
})();
