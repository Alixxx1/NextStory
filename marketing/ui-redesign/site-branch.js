// برنامج الفرع ← الموقع: دخول، صفحة الطلبات، فتح طلب، تعديل، رسالة، فاتورة
const puppeteer = require('../../node_modules/puppeteer-core');
const out = __dirname + '/after/'; const wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', defaultViewport: { width: 1440, height: 860 } });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('console', m => m.type() === 'error' && errs.push(m.text()));
  await p.goto('http://127.0.0.1:8016/login', { waitUntil: 'networkidle2' });
  const lg = await p.evaluate(async pw => { const t = document.querySelector('meta[name=csrf-token]').content;
    const r = await fetch('/api/auth/login', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ username: 'admin', password: pw }) }); return r.status + ' ' + (await r.text()).slice(0, 200); }, process.env.PW);
  console.log('login', lg);
  await p.goto('http://127.0.0.1:8016/site', { waitUntil: 'networkidle2' }); await wait(1200);
  await p.screenshot({ path: out + 'site-list.png' });
  console.log('rows', await p.$$eval('tbody tr[data-id]', r => r.length));
  await p.click('tbody tr[data-id]'); await wait(1500);
  await p.screenshot({ path: out + 'site-order.png' });
  await p.click('[data-del="0"]'); await wait(300);
  await p.click('[data-a="auto"]'); await wait(300);
  console.log('msg', await p.$eval('.od-msg textarea', t => t.value));
  await p.click('[data-a="send"]'); await wait(2500);
  console.log('toast', await p.$eval('#toast', t => t.textContent));
  await p.screenshot({ path: out + 'site-order-msg.png' });
  p.on('dialog', d => d.accept());
  await p.click('[data-a="invoice"]'); await wait(4000);
  console.log('toast2', await p.$eval('#toast', t => t.textContent), '|', await p.$eval('.od-inv', t => t.textContent));
  await p.screenshot({ path: out + 'site-order-inv.png' });
  for (const v of ['info', 'zones', 'pay', 'arrival']) { await p.click('[data-v="' + v + '"]'); await wait(1500); await p.screenshot({ path: out + 'site-' + v + '.png' }); }
  console.log('errors', errs);
  await b.close();
})();
