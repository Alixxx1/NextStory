const puppeteer = require('../../node_modules/puppeteer-core'); const fs = require('fs');
const css = fs.readFileSync(__dirname + '/mock.css', 'utf8'), out = __dirname + '/mock/', wait = ms => new Promise(r => setTimeout(r, ms));
fs.mkdirSync(out, { recursive: true });
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  for (const [n, u] of [['archive', '/pos/archive'], ['sales', '/pos/sales'], ['items', '/inventory/items'], ['shift', '/reports/shift']]) {
    await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'networkidle2' }); await wait(1200);
    await p.addStyleTag({ content: css }); await wait(500); await p.screenshot({ path: out + n + '.png' }); console.log('ok', n);
  }
  await b.close();
})();
