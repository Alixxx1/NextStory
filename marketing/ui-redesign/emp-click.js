const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('JS ERROR', e.message.slice(0, 150)));
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  const out = process.argv[2] || 'emp';
  await p.goto('http://127.0.0.1:8013/employees/log', { waitUntil: 'networkidle2' }); await wait(800);
  await p.evaluate(() => { const r = document.querySelector('tbody tr[data-id], tbody tr'); r && r.click(); }); await wait(700);
  await p.screenshot({ path: __dirname + '/all/' + out + '-log.png' });
  await p.goto('http://127.0.0.1:8013/employees/create', { waitUntil: 'networkidle2' }); await wait(800);
  await p.screenshot({ path: __dirname + '/all/' + out + '-create.png' });
  await b.close();
})();
