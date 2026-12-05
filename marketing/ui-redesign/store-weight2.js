// الوزن: + بعد الكيلو بيزوّد كيلو، والوزن المكتوب بالجرام/الكيلو: node store-weight2.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 390, height: 844, isMobile: true, hasTouch: true });
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.goto('http://taqwa.localhost:8015/products?sort=high&preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  await p.evaluate(() => localStorage.clear()); await p.reload({ waitUntil: 'networkidle2' });
  const st = () => p.evaluate(() => [document.querySelector('#wsIn').value, document.querySelector('[data-u].on').textContent, document.querySelector('#wsOk').textContent.trim()].join(' | '));
  await p.$eval('.pc [data-weight="1"] [data-add]', x => x.click()); await wait(300);
  await p.click('.ws-chips [data-w="1"]'); await p.click('[data-wd="1"]'); console.log('1kg +', await st());
  await p.click('[data-wd="1"]'); console.log('+ again', await st());
  await p.click('[data-wd="-1"]'); await p.click('[data-wd="-1"]'); console.log('- -', await st());
  await p.click('[data-wd="-1"]'); console.log('-', await st());
  await p.click('#wsIn', { clickCount: 3 }); await p.type('#wsIn', '٣٥٠'); console.log('typed 350', await st());
  await p.click('[data-u="k"]'); console.log('kilo', await st());
  await p.click('#wsIn', { clickCount: 3 }); await p.type('#wsIn', '1.25'); console.log('1.25 kg', await st());
  await p.screenshot({ path: out + 'wt-type-m.png' });
  await p.click('[data-u="g"]'); await p.click('#wsIn', { clickCount: 3 }); await p.type('#wsIn', '20'); console.log('20 g', await st());
  await p.screenshot({ path: out + 'wt-low-m.png' });
  await p.click('#wsIn', { clickCount: 3 }); await p.type('#wsIn', '750'); await p.keyboard.press('Enter'); await wait(300);
  console.log('cart', await p.evaluate(() => localStorage.getItem('ns.cart.taqwa')));
  await p.$eval('.pc [data-weight="1"] [data-d="1"]', x => x.click()); await p.$eval('.pc [data-weight="1"] [data-d="1"]', x => x.click()); await p.$eval('.pc [data-weight="1"] [data-d="1"]', x => x.click());
  console.log('card +++', await p.evaluate(() => localStorage.getItem('ns.cart.taqwa')), await p.$eval('.pc [data-weight="1"] .stp span', x => x.textContent));
  console.log('errors', errs); await b.close();
})();
