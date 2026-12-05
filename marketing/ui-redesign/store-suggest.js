// اقتراحات البحث في المتجر + توحيد الحروف: node store-suggest.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/after/', wait = ms => new Promise(r => setTimeout(r, ms)), BASE = 'http://taqwa.localhost:8015';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: 1366, height: 800 });
  await p.goto(BASE + '/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  for (const q of ['ارز', 'اعشاب', 'كركديه', 'زيت زيتون', 'حبه البركه', 'قرفة', 'xyzz']) {
    const d = await p.evaluate(async q => (await fetch('/suggest?q=' + encodeURIComponent(q))).json(), q);
    console.log(q, '→', d.cats.join('/'), '|', d.items.map(i => i.name).slice(0, 5).join(' · '));
  }
  await p.type('.sh .search input', 'كركدية'); await wait(900);
  await p.screenshot({ path: out + 'store-suggest.png' });
  await p.keyboard.press('ArrowDown'); await p.keyboard.press('ArrowDown'); await p.keyboard.press('Enter'); await wait(1500);
  console.log('enter →', p.url());
  const m = await b.newPage(); await m.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await m.goto(BASE + '/', { waitUntil: 'networkidle2' }); await m.click('[data-toggle-search]'); await m.type('.sh .search input', 'حبة'); await wait(900);
  await m.screenshot({ path: out + 'store-suggest-m.png' });
  console.log('errors', errs); await b.close();
})();
