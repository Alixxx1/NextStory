// المشابه في البحث + حركة السلة + الدفع والوصل: node store-cartfx.js
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/after/', wait = ms => new Promise(r => setTimeout(r, ms)), BASE = 'http://taqwa.localhost:8015';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const motion = x => x.emulateMediaFeatures([{ name: 'prefers-reduced-motion', value: 'no-preference' }]);
  const p = await b.newPage(); await motion(p); const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: 1366, height: 800 });
  await p.goto(BASE + '/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  await p.type('.sh .search input', 'كركدية'); await wait(1200);
  await p.screenshot({ path: out + 'fx-suggest.png' });
  await p.goto(BASE + '/products?q=' + encodeURIComponent('كركديه'), { waitUntil: 'networkidle2' });
  await p.evaluate(() => document.querySelector('.sim') && document.querySelector('.sim').scrollIntoView({ block: 'center' })); await wait(800);
  await p.screenshot({ path: out + 'fx-similar.png' });
  await p.evaluate(() => scrollTo(0, 0)); await wait(300);
  await p.evaluate(() => [...document.querySelectorAll('[data-act][data-weight="0"] [data-add]')][0].click()); await wait(200);
  await p.screenshot({ path: out + 'fx-fly.png' }); await wait(300); await p.screenshot({ path: out + 'fx-fly2.png' });
  const m = await b.newPage(); await motion(m); m.on('pageerror', e => errs.push(e.message)); await m.setViewport({ width: 360, height: 780, isMobile: true, hasTouch: true });
  await m.goto(BASE + '/products', { waitUntil: 'networkidle2' });
  await m.evaluate(() => { const ids = [...document.querySelectorAll('[data-act]')].slice(0, 4).map(a => a.dataset.act); localStorage.setItem('ns.cart.' + document.body.dataset.shop, JSON.stringify(Object.fromEntries(ids.map(i => [i, 2])))); });
  await m.goto(BASE + '/cart', { waitUntil: 'domcontentloaded' }); await m.waitForSelector('#cartRows .ln'); await wait(90);
  await m.screenshot({ path: out + 'fx-cart-enter.png' }); await wait(900);
  await m.screenshot({ path: out + 'fx-cart.png' });
  await m.evaluate(() => { const r = document.querySelector('[name=pay][value=wallet]') || document.querySelector('[name=pay]:not([value=cash])'); r && r.click(); r && r.dispatchEvent(new Event('change', { bubbles: true })); });
  await wait(300);
  const up = await m.$('#rcpt'); up && await up.uploadFile(__dirname + '/after/fx-cart.png'); await wait(800);
  await m.evaluate(() => { const f = document.querySelector('[name=payer]'); f && (f.value = '01012345678'); document.querySelector('.pays').scrollIntoView({ block: 'start' }); scrollBy(0, 230); }); await wait(300);
  await m.screenshot({ path: out + 'fx-pay-m.png' });
  for (const w of [320, 360, 390]) { await m.setViewport({ width: w, height: 780, isMobile: true, hasTouch: true }); await wait(200);
    console.log(w, 'overflow', await m.evaluate(() => [document.documentElement.scrollWidth, innerWidth, scrollX])); }
  await m.evaluate(() => { scrollTo(500, 0); }); console.log('after scrollTo 500 →', await m.evaluate(() => scrollX));
  console.log('errors', errs); await b.close();
})();
