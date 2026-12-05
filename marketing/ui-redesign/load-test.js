// كام ملف بيتحمّل من السيرفر في الفتحة التانية للصفحة (الباقي من الكاش)
const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  for (const u of (process.argv[2] || '/pos/archive,/pos/archive,/settings,/settings').split(',')) {
    const r = { net: 0, cache: 0, notMod: 0 }, slow = [];
    const h = res => { if (/\.(css|js|woff2|png|svg|ico)/.test(res.url())) { if (res.fromCache()) r.cache++; else if (res.status() === 304) r.notMod++; else { r.net++; slow.push(res.url().split('/').pop().slice(0, 30)); } } };
    p.on('response', h); const t = Date.now();
    await p.goto('http://127.0.0.1:8013' + u, { waitUntil: 'load' });
    const ms = Date.now() - t, fonts = await p.evaluate(() => { const n = performance.getEntriesByType('navigation')[0]; const slowR = performance.getEntriesByType('resource').filter(e => e.duration > 300).map(e => e.name.split('/').slice(3).join('/').slice(0, 40) + ':' + Math.round(e.duration)); return 'ttfb ' + Math.round(n.responseStart) + ' dcl ' + Math.round(n.domContentLoadedEventEnd) + ' ' + slowR.join(' '); });
    p.off('response', h); console.log(u, ms + 'ms', JSON.stringify(r), 'fonts', fonts, r.net ? slow.slice(0, 6).join(' ') : '');
  }
  await b.close();
})();
