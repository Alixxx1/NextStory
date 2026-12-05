// اختيار أصناف الموقع والتجهيز (محلي بـ WEB_MATCH=true): node store-pick.js
const puppeteer = require('../../node_modules/puppeteer-core'), fs = require('fs');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
const pw = fs.readFileSync(__dirname + '/../ad-video/work/demo/store-admin.txt', 'utf8').match(/كلمة المرور: (\S+)/)[1];
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 860 });
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('response', async r => { if (r.request().method() === 'POST' && r.url().includes('/api/store/')) console.log('POST', r.status(), r.request().postData(), (await r.text().catch(() => '')).slice(0, 120)); }); p.on('dialog', d => d.accept());
  await p.goto('http://localhost:8015/cloud', { waitUntil: 'networkidle2' });
  if (await p.$('input[name=username]')) { await p.type('input[name=username]', 'taqwa'); await p.type('input[name=password]', pw); await Promise.all([p.waitForNavigation(), p.click('form[action="/cloud/login"] button')]); }
  await p.goto('http://localhost:8015/cloud/store/pick', { waitUntil: 'networkidle2' }); await wait(600);
  const real = await p.$$eval('#shop option', l => (l.find(o => o.textContent.includes('الحقيقي')) || {}).value); if (real) { await p.select('#shop', real); await wait(900); }
  await p.click('[data-f=picked]'); await wait(600); await p.click('#none'); await wait(800); await p.click('[data-f=""]'); await wait(600);
  console.log('info', await p.$eval('#info', x => x.textContent), '|', await p.$eval('#chips', x => x.textContent));
  await p.screenshot({ path: out + 'pick-all.png' });
  await p.type('#q', 'شاي'); await wait(900);
  console.log('search', await p.$eval('#info', x => x.textContent));
  await p.click('#rows tr[data-i="0"]'); await p.click('#rows tr[data-i="1"] td:nth-child(3)'); await wait(600);
  console.log('foot', await p.$eval('#fnote', x => x.textContent));
  await p.screenshot({ path: out + 'pick-search.png' });
  await p.reload({ waitUntil: 'networkidle2' }); await wait(600);
  console.log('after reload: q=', await p.$eval('#q', x => x.value), 'checked', await p.$$eval('#rows tr.sel', l => l.length));
  await p.click('[data-f=picked]'); await wait(600); console.log('picked filter', await p.$eval('#info', x => x.textContent));
  await Promise.all([p.waitForNavigation(), p.click('#go')]); await wait(700);
  console.log('prepare', await p.$eval('#info', x => x.textContent), '|', await p.$eval('#go', x => x.textContent));
  await p.type('.pp-i textarea', 'وصف تجربة'); await wait(1500); console.log('desc', await p.$eval('.pp-st', x => x.textContent));
  await p.screenshot({ path: out + 'pick-prepare.png' });
  if (process.argv[2] !== 'keep') { await p.goto('http://localhost:8015/cloud/store/pick', { waitUntil: 'networkidle2' }); await wait(500); await p.click('[data-f=picked]'); await wait(500); await p.click('#none'); await wait(800); console.log('cleared', await p.$eval('#fnote', x => x.textContent)); }
  console.log('errors', errs); await b.close();
})();
