// الأصناف السايبة: سعر أقل كمية على الكارت ونافذة اختيار الوزن: node store-weight.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
const BASE = 'http://taqwa.localhost:8015';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  for (const [dev, vp] of [['pc', { width: 1366, height: 900 }], ['m', { width: 390, height: 844, isMobile: true, hasTouch: true }]]) {
    const p = await b.newPage(); await p.setViewport(vp);
    const errs = []; p.on('pageerror', e => errs.push(e.message));
    await p.goto(BASE + '/products?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
    await p.evaluate(() => localStorage.clear());
    await p.goto(BASE + '/products?sort=high', { waitUntil: 'networkidle2' });
    const card = await p.$('.pc:has([data-weight="1"])'); await card.scrollIntoView(); await wait(400);
    await card.screenshot({ path: out + `wt-card-${dev}.png` });
    await card.$eval('[data-add]', x => x.click()); await wait(400);
    await p.screenshot({ path: out + `wt-sheet-${dev}.png` });
    await p.click('.ws-chips [data-w="0.1"]'); await p.click('[data-wd="1"]'); await wait(100);
    console.log(dev, 'ok text', await p.$eval('#wsOk', x => x.textContent));
    await p.click('#wsOk'); await wait(300);
    console.log(dev, 'cart', await p.evaluate(() => localStorage.getItem('ns.cart.taqwa')), await card.$eval('.pc-act', x => x.textContent.trim()));
    await card.screenshot({ path: out + `wt-card-added-${dev}.png` });
    await card.$eval('.pc-name', x => x.click()); await p.waitForSelector('.pd-wt', { timeout: 15000 }); await wait(500);
    await p.screenshot({ path: out + `wt-item-${dev}.png` });
    await p.click('.tabbar a[href="/cart"], .sh a[href="/cart"]').catch(() => p.goto(BASE + '/cart'));
    await p.waitForSelector('#cartRows .ln', { timeout: 15000 }); await wait(400);
    await p.click('#cartRows [data-pick]'); await wait(300); await p.click('.ws-chips [data-w="0.5"]'); await p.click('#wsOk'); await wait(300);
    console.log(dev, 'cart line', await p.$eval('#cartRows .ln', x => x.innerText.replace(/\s+/g, ' ')), await p.$eval('#sumSub', x => x.textContent));
    await p.screenshot({ path: out + `wt-cart-${dev}.png` });
    console.log(dev, 'errors', errs); await p.close();
  }
  await b.close();
})();
