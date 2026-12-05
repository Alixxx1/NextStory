// صور التقارير بعد الهوية والرسوم: ملخص الوردية على يوم فيه مبيعات + الشامل + الفترة
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms)), D = __dirname + '/after/';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  p.on('pageerror', e => console.log('JS ERROR', e.message));
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  await p.goto('http://127.0.0.1:8013/reports/shift', { waitUntil: 'networkidle2' }); await wait(800);
  await p.evaluate(() => { const i = document.getElementById('dateInput'); i.value = '2026-11-28'; i.onchange.call(i); }); await wait(1800);
  await p.screenshot({ path: D + 'shift.png' });
  await p.evaluate(() => { const i = document.getElementById('dateInput'); i.value = '2026-11-28'; }); 
  const box = await p.$('#chHours svg'); if (box) { const r = await box.boundingBox(); await p.mouse.move(r.x + r.width * .3, r.y + r.height * .5); await p.mouse.move(r.x + r.width * .32, r.y + r.height * .5, { steps: 4 }); await wait(300); console.log('tip', await p.evaluate(() => { const t = document.querySelector('#chHours .ch-tip'); return t && !t.hidden && t.innerText; })); await p.screenshot({ path: D + 'shift-tip.png', clip: { x: 0, y: 150, width: 1366, height: 260 } }); }
  for (const [n, u] of [['comprehensive', '/reports/comprehensive'], ['period', '/reports/period']]) { await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'networkidle2' }); await wait(1500); await p.screenshot({ path: D + n + '.png' }); }
  console.log('ok'); await b.close();
})();
