const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('JS ERROR', e.message.slice(0, 150)));
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  const tag = process.argv[2] || 'x';
  for (const [n, u] of [['cust', process.argv[3] || '/customers/show?id=1'], ['sup', process.argv[4] || '/suppliers/show?supplier=2']]) {
    await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'networkidle2' }); await wait(1200);
    await p.screenshot({ path: __dirname + `/all/${tag}-${n}.png` });
  }
  await b.close();
})();
