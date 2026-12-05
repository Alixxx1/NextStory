// الشريط العلوي بقايمة مفتوحة (المبيعات)
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  await p.goto('http://127.0.0.1:8013/pos/archive', { waitUntil: 'networkidle2' }); await wait(1000);
  await p.hover('.nav-item-wrapper .nav-item-title'); await wait(500);
  await p.screenshot({ path: __dirname + '/' + (process.argv[2] || 'after') + '/menu.png', clip: { x: 0, y: 0, width: 1366, height: 520 } });
  await b.close();
})();
