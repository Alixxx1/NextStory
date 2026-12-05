// كل الروابط في المتجر لازم تفتح من غير إعادة تحميل: node store-reload.js
const puppeteer = require('../../node_modules/puppeteer-core');
const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  for (const vp of [{ width: 390, height: 844, isMobile: true, hasTouch: true }, { width: 1366, height: 900 }]) {
    const p = await b.newPage(); await p.setViewport(vp);
    await p.goto('http://taqwa.localhost:8015/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' });
    await p.evaluate(() => window.__mark = 1);
    const seen = new Set(), bad = [];
    for (let i = 0; i < 40; i++) {
      const links = await p.$$eval('a[href]', l => l.filter(a => a.offsetParent && a.origin === location.origin && !a.target).map(a => a.getAttribute('href')));
      const fresh = links.filter(h => !seen.has(h)); const h = fresh[Math.floor(Math.random() * fresh.length)] || links[i % links.length];
      seen.add(h);
      const before = await p.evaluate(() => location.href);
      await p.$$eval('a[href]', (l, h) => { const a = l.find(a => a.getAttribute('href') === h && a.offsetParent); a && a.click(); }, h);
      await wait(900);
      const st = await p.evaluate(() => ({ mark: window.__mark, url: location.pathname + location.search }));
      if (st.mark !== 1) { bad.push(before + ' -> ' + h + ' => ' + st.url); await p.evaluate(() => window.__mark = 1); }
    }
    console.log(vp.width, 'visited', seen.size, 'reloads', bad);
    await p.close();
  }
  await b.close();
})();
