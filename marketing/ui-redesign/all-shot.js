// كل الصفحات: صورة من غير nextstore-identity.css (all/X-0.png) وبيه (all/X-1.png) + أخطاء JS
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms)), D = __dirname + '/all/';
require('fs').mkdirSync(D, { recursive: true });
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('  JS ERROR', e.message.slice(0, 120)));
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  for (const a of process.argv.slice(2)) {
    const [n, u] = a.split('=');
    try {
      await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'networkidle2', timeout: 20000 }); await wait(1200);
      for (const on of [0, 1]) { await p.evaluate(on => document.querySelectorAll('link[href*="nextstore-identity"]').forEach(l => l.sheet && (l.sheet.disabled = !on)), on); await wait(250); await p.screenshot({ path: D + n + '-' + on + '.png' }); }
      console.log('ok', n);
    } catch (e) { console.log('fail', n, e.message.slice(0, 80)); }
  }
  await b.close();
})();
