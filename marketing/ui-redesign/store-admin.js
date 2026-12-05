// صفحة المتجر في موقع التاجر + مناطق التوصيل بأماكن + طلب من المتجر يوصل للطلبات: node store-admin.js
const puppeteer = require('../../node_modules/puppeteer-core'), fs = require('fs');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
const pw = fs.readFileSync(__dirname + '/../ad-video/work/demo/store-admin.txt', 'utf8').match(/كلمة المرور: (\S+)/)[1];
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('dialog', d => d.accept());
  await p.goto('http://localhost:8015/cloud', { waitUntil: 'networkidle2' });
  if (await p.$('input[name=username]')) { await p.type('input[name=username]', 'taqwa'); await p.type('input[name=password]', pw); await Promise.all([p.waitForNavigation(), p.click('form[action="/cloud/login"] button')]); }
  await p.goto('http://localhost:8015/cloud/store', { waitUntil: 'networkidle2' }); await wait(500);
  await p.click('[data-t=zones]'); await wait(300);
  const z = async name => (await p.$$eval('[data-z]', (l, n) => l.findIndex(x => x.querySelector('b') && x.querySelector('b').textContent === n), name));
  for (const pl of ['ل', 'ع', 'م', 'البوابة الرابعة']) { await p.type(`[data-z="${await z('حدائق الأهرام')}"] [data-padd]`, pl); await p.keyboard.press('Enter'); await wait(100); }
  await p.click(`[data-z="${await z('الشيخ زايد')}"] [data-zk=on]`); // الشيخ زايد مقفولة على الموقع
  await p.$eval(`[data-z="${await z('الهرم')}"] [data-zk=fee]`, x => { x.value = '20'; x.dispatchEvent(new Event('input', { bubbles: true })); });
  await p.screenshot({ path: out + 'admin-zones.png', fullPage: true });
  await p.click('#save'); await wait(900); console.log('saved', await p.$eval('#toast', x => x.textContent));
  await p.click('[data-t=info]'); await wait(200); await p.screenshot({ path: out + 'admin-info.png', fullPage: true });
  await p.click('[data-t=look]'); await wait(300); await p.screenshot({ path: out + 'admin-look.png', fullPage: true });
  // طلب من المتجر
  const s = await b.newPage(); await s.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true }); s.on('pageerror', e => errs.push('store: ' + e.message));
  await s.goto('http://taqwa.localhost:8015/products?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  await s.evaluate(() => { localStorage.clear(); window.__mark = 1; });
  await s.$$eval('.pc [data-weight="0"] [data-add]', l => l.slice(0, 3).forEach(x => x.click()));
  await s.click('.tabbar a[href="/cart"]'); await s.waitForSelector('#cartRows .ln'); await wait(500);
  console.log('zones', await s.$$eval('select[name=zone] option', l => l.map(o => o.textContent)));
  await s.type('[name=name]', 'تجربة الديمو'); await s.type('[name=phone]', '01012345678'); await s.type('[name=address]', 'شارع 5 عمارة 12 الدور 3');
  await s.select('select[name=zone]', 'b1'); await wait(200);
  console.log('places', await s.$$eval('select[name=place] option', l => l.map(o => o.textContent)));
  await s.$eval('#placeBox', x => x.scrollIntoView({ block: 'center' })); await s.screenshot({ path: out + 'cart-zone-place.png' });
  await s.click('.mbar [form=orderForm]'); await wait(800);
  console.log('no place →', await s.$eval('#toast', x => x.textContent));
  await s.select('select[name=place]', 'ع'); await s.click('.mbar [form=orderForm]');
  await s.waitForFunction(() => location.pathname.startsWith('/o/'), { timeout: 15000 }); await wait(500);
  console.log('order page', await s.evaluate(() => ({ url: location.pathname, noReload: window.__mark === 1, zone: document.querySelector('.tbl tfoot').innerText.replace(/\s+/g, ' ') })));
  await s.screenshot({ path: out + 'order-placed.png', fullPage: true });
  await p.bringToFront(); await p.click('[data-t=orders]'); await wait(800);
  await p.click('.ws-o [data-tog]'); await wait(200); await p.screenshot({ path: out + 'admin-orders.png', fullPage: true });
  await p.click('.ws-o [data-st=seen]'); await wait(900); console.log('status', await p.$eval('.ws-o .ws-st', x => x.textContent));
  await s.bringToFront(); await s.reload({ waitUntil: 'networkidle2' }); console.log('customer sees', await s.$eval('.steps .now', x => x.textContent.trim()));
  console.log('errors', errs); await b.close();
})();
