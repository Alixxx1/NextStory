// شاشة البيع بأصناف في الفاتورة: قبل (من غير nextstore-sales.css) وبعد، ونتايج البحث
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms)), D = __dirname + '/';
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 768 });
  await p.goto('http://127.0.0.1:8013/login', { waitUntil: 'networkidle2' });
  await p.evaluate(async () => { const t = document.querySelector('meta[name=csrf-token]').content;
    await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: '1234' }) }); });
  await p.goto('http://127.0.0.1:8013/pos/sales', { waitUntil: 'networkidle2' }); await wait(1500);
  for (const c of ['6221000000035', '6221000000080', '6221000000073', '6221000000011', '6221000000059']) {
    await p.focus('#item-search-input').catch(() => {}); await p.keyboard.type(c, { delay: 5 }); await p.keyboard.press('Enter'); await wait(700);
  }
  const css = on => p.evaluate(on => document.querySelectorAll('link[href*="nextstore-sales"]').forEach(l => l.sheet.disabled = !on), on);
  console.log(await p.evaluate(() => [document.body.className, document.querySelectorAll('link[href*="nextstore-sales"]').length, [...document.styleSheets].filter(s=>s.href&&s.href.includes('sales')).map(s=>{try{return s.href+' '+s.cssRules.length}catch(e){return 'err '+e.message}}), getComputedStyle(document.querySelector('.cart-table th')).backgroundColor, getComputedStyle(document.querySelector('.cart-table th')).fontFamily]));
  for (const [n, on] of [['after/sales-cart.png', true], ['before/sales-cart.png', false]]) { await css(on); await wait(400); await p.screenshot({ path: D + n }); }
  await p.focus('#item-search-input').catch(() => {}); await p.keyboard.type('شاي'); await wait(900);
  for (const [n, on] of [['before/sales-search.png', false], ['after/sales-search.png', true]]) { await css(on); await wait(400); await p.screenshot({ path: D + n }); }
  await p.keyboard.down('Control'); await p.keyboard.press('a'); await p.keyboard.up('Control'); await p.keyboard.press('Backspace'); await wait(300);
  await p.keyboard.press('F12'); await wait(900); await p.screenshot({ path: D + 'after/sales-pay.png' });
  console.log('ok'); await b.close();
})();
