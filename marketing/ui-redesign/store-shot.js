// صور المتجر الإلكتروني (ديمو التقوى على 8015) كمبيوتر وموبايل: node store-shot.js [prefix]
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms)), pre = process.argv[2] || '';
const BASE = 'http://taqwa.localhost:8015', KEY = 'b9e55c70c7bf4eff1c51812c';
require('fs').mkdirSync(out, { recursive: true });
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  for (const [dev, vp] of [['pc', { width: 1366, height: 800 }], ['m', { width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 1 }]]) {
    const p = await b.newPage(); await p.setViewport(vp);
    const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('console', m => m.type() === 'error' && errs.push(m.text()));
    const shot = async (n, full = true) => { await wait(700); await p.screenshot({ path: `${out}${pre}${dev}-${n}.png`, fullPage: full }); console.log(dev, n); };
    await p.goto(BASE + '/?preview=' + KEY, { waitUntil: 'networkidle2' }); await p.evaluate(() => localStorage.clear()); await shot('home'); for (const y of [0, 700, 1500]) { await p.evaluate(y => scrollTo(0, y), y); await shot('home-' + y, false); }
    await p.goto(BASE + '/c/' + encodeURIComponent('عطاره'), { waitUntil: 'networkidle2' });
    const btns = await p.$$('[data-weight="0"] [data-add]'); for (const i of [0, 1, 3]) await btns[i].click();
    await p.click('[data-weight="0"] [data-d="1"]'); await shot('list', false);
    await p.$eval('[data-weight="1"] [data-add]', x => x.click()); await shot('weight', false); await p.click('#wsOk');
    await p.goto(BASE + '/p/8', { waitUntil: 'networkidle2' }); await p.$eval('.pd-buy [data-add]', x => x.click()); await p.click('#wsOk').catch(() => {}); await shot('item');
    await p.goto(BASE + '/cart', { waitUntil: 'networkidle2' }); await shot('cart');
    await p.click(dev === 'pc' ? '#sendOrder' : '.mbar .btn'); await shot('cart-invalid', false);
    await p.type('[name=name]', 'محمد أحمد'); await p.type('[name=phone]', '010' + String(Math.random()).slice(2, 10)); await p.select('[name=zone]', 'b1'); await p.select('[name=place]', 'ل').catch(() => {}); await p.type('[name=address]', 'شارع 9 عمارة 4 الدور التالت');
    await p.click(dev === 'pc' ? '#sendOrder' : '.mbar .btn'); await p.waitForFunction(() => location.pathname.startsWith('/o/'), { timeout: 15000 }); await shot('order');
    if (errs.length) console.log('errors', dev, errs);
    await p.close();
  }
  await b.close();
})();
