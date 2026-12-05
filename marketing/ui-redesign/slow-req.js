// كل طلب بيتعمل في الصفحة ومدته (عشان نلاقي اللي بيوقّف السيرفر)
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  for (const u of process.argv.slice(2)) {
    const t0 = Date.now(), log = [], st = new Map();
    p.on('request', r => st.set(r, Date.now()));
    p.on('requestfinished', r => log.push([Date.now() - st.get(r), st.get(r) - t0, r.url().replace('http://127.0.0.1:8013', '').slice(0, 70)]));
    p.on('requestfailed', r => log.push([Date.now() - st.get(r), st.get(r) - t0, 'FAILED ' + r.url().slice(0, 70)]));
    await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'load' }); await wait(6000);
    p.removeAllListeners('request'); p.removeAllListeners('requestfinished'); p.removeAllListeners('requestfailed');
    console.log('==', u); log.filter(l => l[0] > 150).sort((a, b) => a[1] - b[1]).forEach(l => console.log(String(l[0]).padStart(6) + 'ms  start+' + String(l[1]).padStart(5) + '  ' + l[2]));
  }
  await b.close();
})();
