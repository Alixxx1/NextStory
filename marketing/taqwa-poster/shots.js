// صور المتجر للبوستر (ديمو التقوى 8015): node marketing/taqwa-poster/shots.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/shots/', wait = ms => new Promise(r => setTimeout(r, ms));
const BASE = 'http://taqwa.localhost:8015', KEY = 'b9e55c70c7bf4eff1c51812c';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const clean = p => p.addStyleTag({ content: '.sp-preview,.toast,#toast{display:none!important}' });
  const go = async (p, u) => { await p.goto(BASE + u, { waitUntil: 'networkidle2' }); await clean(p); await wait(900); };
  const pc = await b.newPage(); await pc.setViewport({ width: 1440, height: 900, deviceScaleFactor: 1.5 });
  await go(pc, '/?preview=' + KEY); await pc.screenshot({ path: out + 'pc-home.png' });
  const m = await b.newPage(); await m.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true, deviceScaleFactor: 3 });
  await go(m, '/?preview=' + KEY); await m.evaluate(() => localStorage.clear()); await go(m, '/'); await m.screenshot({ path: out + 'm-home.png' });
  await go(m, '/offers'); await m.screenshot({ path: out + 'm-offers.png' });
  await go(m, '/products'); await m.$$eval('.pc [data-weight="0"] [data-add]', l => l.slice(0, 6).forEach(x => x.click())); await wait(500);
  await m.$eval('.pc [data-weight="1"] [data-add]', x => x.click()); await wait(700); await m.screenshot({ path: out + 'm-weight.png' }); await m.click('#wsOk').catch(() => {});
  await go(m, '/cart'); await m.type('[name=name]', 'عميل التقوى'); await m.type('[name=phone]', '010' + String(Math.random()).slice(2, 10)); await m.type('[name=address]', 'شارع النخيل');
  await m.select('select[name=zone]', 'b1'); await m.select('select[name=place]', 'ل').catch(() => {});
  await m.click('.mbar [form=orderForm]'); await m.waitForFunction(() => location.pathname.startsWith('/o/'), { timeout: 15000 }); await clean(m); await wait(1200);
  await m.screenshot({ path: out + 'm-order.png' });
  await b.close(); console.log('ok');
})();
