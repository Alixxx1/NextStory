// فحص صفحات المتجر على الموبايل: أي عنصر خارج الشاشة + صور: node store-mobile-audit.js [width]
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/after/', wait = ms => new Promise(r => setTimeout(r, ms)), BASE = 'http://taqwa.localhost:8015', W = +process.argv[2] || 360;
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message));
  await p.setViewport({ width: W, height: 780, isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
  await p.goto(BASE + '/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
  const first = await p.evaluate(() => [document.querySelector('[data-act]').dataset.act, (document.querySelector('a[href^="/c/"]') || {}).getAttribute('href')]);
  await p.evaluate(ids => localStorage.setItem('ns.cart.' + document.body.dataset.shop, JSON.stringify({ [ids[0]]: 2 })), first);
  const pages = { home: '/', products: '/products', cat: first[1], item: '/p/' + first[0], offers: '/offers', cart: '/cart', orders: '/orders', support: '/support', search: '/products?q=' + encodeURIComponent('زيت') };
  for (const [k, u] of Object.entries(pages)) {
    await p.goto(BASE + u, { waitUntil: 'networkidle2' }); await wait(500);
    const bad = await p.evaluate(() => {
      const vw = innerWidth, r = [];
      const scroller = el => { for (let e = el.parentElement; e && e !== document.body; e = e.parentElement) { const s = getComputedStyle(e); if (/(auto|scroll|hidden|clip)/.test(s.overflowX)) return true; } return false; };
      document.querySelectorAll('body *').forEach(el => {
        const s = getComputedStyle(el); if (s.position === 'fixed' && el.hidden) return; const q = el.getBoundingClientRect();
        if (!q.width || !q.height || s.visibility === 'hidden') return;
        const mr = document.querySelector('main').getBoundingClientRect(), inMain = el.closest('main') && !el.closest('.chips,.hero,.slide,.sugg');
        if (((q.right > vw + 1 || q.left < -1) || (inMain && (q.right > mr.right + 1 || q.left < mr.left - 1))) && !scroller(el)) r.push(el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).join('.') : '') + ` [${Math.round(q.left)}..${Math.round(q.right)}]`);
      });
      return r.slice(0, 12);
    });
    console.log(k, bad.length ? bad : 'ok');
    await p.screenshot({ path: out + `m${W}-${k}.png`, fullPage: false });
  }
  console.log('errors', errs); await b.close();
})();
