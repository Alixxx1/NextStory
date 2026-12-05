const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage();
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  await p.goto('http://127.0.0.1:8013' + process.argv[2], { waitUntil: 'networkidle2' });
  console.log(await p.evaluate(sel => { const e = document.querySelector(sel); const c = getComputedStyle(e); return [e.className, c.backgroundColor, c.fontFamily, [...document.styleSheets].map(s => (s.href || '').split('/').pop()).join(',')]; }, process.argv[3]));
  await b.close();
})();
