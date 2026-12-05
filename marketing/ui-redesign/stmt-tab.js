const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('JS ERROR', e.message.slice(0, 150)));
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  await p.goto('http://127.0.0.1:8013/customers/show?id=1', { waitUntil: 'networkidle2' }); await wait(1000);
  await p.evaluate(() => { const t = [...document.querySelectorAll('button, a, [role=tab]')].find(x => x.textContent.trim() === 'كشف الحساب'); t && t.click(); }); await wait(700);
  await p.screenshot({ path: __dirname + `/all/${process.argv[2] || 'x'}-cust-ledger.png` });
  await b.close();
})();
