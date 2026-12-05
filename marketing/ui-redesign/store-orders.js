// طلباتي السابقة: طلبين من الجهاز ← الصفحة ← اطلبه تاني: node store-orders.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/after/', wait = ms => new Promise(r => setTimeout(r, ms)), BASE = 'http://taqwa.localhost:8015';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const m = await b.newPage(); const errs = []; m.on('pageerror', e => errs.push(e.message));
  await m.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  await m.goto(BASE + '/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' }); await m.evaluate(() => localStorage.clear());
  await m.goto(BASE + '/orders', { waitUntil: 'networkidle2' }); await wait(600); console.log('empty:', await m.$eval('#myOrders', x => x.innerText.slice(0, 40)));
  for (const s of [[0, 6], [10, 14]]) {
    await m.goto(BASE + '/products', { waitUntil: 'networkidle2' });
    await m.$$eval('.pc [data-weight="0"] [data-add]', (l, s) => l.slice(s[0], s[1]).forEach(x => x.click()), s);
    await m.goto(BASE + '/cart', { waitUntil: 'networkidle2' }); await wait(400);
    await m.type('[name=name]', 'عميل تجربة'); await m.type('[name=phone]', '010' + String(Math.random()).slice(2, 10)); await m.type('[name=address]', 'شارع النخيل');
    await m.select('select[name=zone]', 'b1'); await m.select('select[name=place]', 'ل').catch(() => {});
    await m.click('.mbar [form=orderForm]'); await m.waitForFunction(() => location.pathname.startsWith('/o/'), { timeout: 15000 }); await wait(800);
  }
  await m.click('.tabbar a[href="/"]').catch(() => {}); await wait(300);
  await m.goto(BASE + '/orders', { waitUntil: 'networkidle2' }); await wait(800);
  console.log('cards:', await m.$$eval('.mo', l => l.map(x => x.querySelector('.mo-h').innerText.replace(/\n/g, ' '))));
  await m.screenshot({ path: out + 'store-orders.png' });
  await m.click('[data-again]'); await wait(1500); console.log('again →', m.url(), 'lines', await m.$$eval('#cartRows .ln', l => l.length));
  const pc = await b.newPage(); await pc.setViewport({ width: 1366, height: 800 });
  await pc.goto(BASE + '/', { waitUntil: 'networkidle2' }); await pc.evaluate(c => localStorage.setItem('ns.orders.' + document.body.dataset.shop, c), await m.evaluate(() => localStorage.getItem('ns.orders.' + document.body.dataset.shop)));
  await pc.click('.sh-nav a[href="/orders"]'); await wait(1500); await pc.screenshot({ path: out + 'store-orders-pc.png' });
  console.log('errors', errs); await b.close();
})();
