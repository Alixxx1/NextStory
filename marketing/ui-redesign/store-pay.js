// الدفع بالتحويل: التاجر يفعّل فودافون كاش/إنستا باي ← العميل يحوّل ويرفع الوصل ← التاجر يأكد والصورة تتمسح: node store-pay.js
const puppeteer = require('../../node_modules/puppeteer-core'), fs = require('fs');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
const pw = fs.readFileSync(__dirname + '/../ad-video/work/demo/store-admin.txt', 'utf8').match(/كلمة المرور: (\S+)/)[1];
const M = { width: 390, height: 844, isMobile: true, hasTouch: true };
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const errs = [];
  // وصل تجريبي (صورة) زي اسكرين شوت فودافون كاش
  const r = await b.newPage(); await r.setViewport({ width: 360, height: 420 });
  await r.setContent('<div style="font:16px Arial;direction:rtl;padding:24px;background:#e60000;color:#fff;height:372px"><h2>Vodafone Cash</h2><p>تم تحويل 94.74 جنيه</p><p>إلى 01011112222</p><p>رقم العملية 004812337</p><p>03/12/2026 10:41 م</p></div>');
  const rcpt = __dirname + '/store/demo-receipt.png'; await r.screenshot({ path: rcpt }); await r.close();
  const p = await b.newPage(); await p.setViewport(M); p.on('pageerror', e => errs.push(e.message)); p.on('dialog', d => d.accept());
  await p.goto('http://localhost:8015/cloud', { waitUntil: 'networkidle2' });
  if (await p.$('input[name=username]')) { await p.type('input[name=username]', 'taqwa'); await p.type('input[name=password]', pw); await Promise.all([p.waitForNavigation(), p.click('form[action="/cloud/login"] button')]); }
  await p.goto('http://localhost:8015/cloud/store', { waitUntil: 'networkidle2' }); await p.click('[data-t=info]'); await wait(300);
  const set = async (sel, v) => p.$eval(sel, (x, v) => { if (x.type === 'checkbox') x.checked = v; else x.value = v; x.dispatchEvent(new Event('input', { bubbles: true })); }, v);
  await set('[data-p="wallet.on"]', true); await set('[data-p="wallet.to"]', '01011112222'); await set('[data-p="wallet.name"]', 'التقوى الحديثة');
  await set('[data-p="instapay.on"]', true); await set('[data-p="instapay.to"]', 'altaqwa@instapay'); await set('[data-p="instapay.name"]', 'التقوى الحديثة');
  await p.click('#save'); await wait(900); console.log('settings', await p.$eval('#toast', x => x.textContent));
  await p.$eval('[data-p="wallet.on"]', x => x.scrollIntoView({ block: 'center' })); await p.screenshot({ path: out + 'pay-settings.png' });
  const s = await b.newPage(); await s.setViewport(M); s.on('pageerror', e => errs.push('store: ' + e.message));
  await s.goto('http://taqwa.localhost:8015/products?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  await s.evaluate(() => { localStorage.clear(); window.__mark = 1; });
  await s.$$eval('.pc [data-weight="0"] [data-add]', l => l.slice(0, 3).forEach(x => x.click()));
  await s.click('.tabbar a[href="/cart"]'); await s.waitForSelector('#cartRows .ln'); await wait(400);
  await s.type('[name=name]', 'تجربة تحويل'); await s.type('[name=phone]', '010' + String(Math.random()).slice(2, 10)); await s.type('[name=address]', 'شارع 5 عمارة 12');
  await s.select('select[name=zone]', 'b1'); await s.select('select[name=place]', 'ع').catch(() => {});
  await s.click('.pay-o:has([value=wallet])'); await wait(200);
  await s.click('.mbar [form=orderForm]'); await wait(600); console.log('no receipt →', await s.$eval('#toast', x => x.textContent));
  await (await s.$('#rcpt')).uploadFile(rcpt); await wait(800);
  await s.$eval('#xfer', x => x.scrollIntoView({ block: 'start' })); await s.evaluate(() => scrollBy(0, -70)); await wait(200); await s.screenshot({ path: out + 'pay-cart.png' });
  await s.click('.mbar [form=orderForm]'); await s.waitForFunction(() => location.pathname.startsWith('/o/'), { timeout: 15000 }); await wait(400);
  console.log('order', await s.evaluate(() => ({ noReload: window.__mark === 1, pay: [...document.querySelectorAll('.note')].map(n => n.innerText).join(' | ') })));
  await p.bringToFront(); await p.click('[data-t=orders]'); await wait(800); await p.click('.ws-o [data-tog]'); await wait(800);
  await p.$eval('.ws-pay', x => x.scrollIntoView({ block: 'start' })); await p.evaluate(() => scrollBy(0, -110)); await wait(300); await p.screenshot({ path: out + 'pay-review.png' });
  await set('.ws-pay [data-pf=ref]', '004812337'); await set('.ws-pay [data-pf=sender]', '01098765432');
  await p.click('[data-pay=confirm]'); await wait(1000); console.log('confirm', await p.$eval('#toast', x => x.textContent));
  await wait(300); await p.$eval('.ws-pay', x => x.scrollIntoView({ block: 'center' })); await p.screenshot({ path: out + 'pay-confirmed.png' });
  await s.bringToFront(); await s.reload({ waitUntil: 'networkidle2' }); console.log('customer', await s.$$eval('.note', l => l.map(n => n.innerText).join(' | ')));
  console.log('errors', errs); await b.close();
})();
