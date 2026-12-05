// بحث صور الأصناف في صفحة التجهيز (محلي بـ WEB_MATCH=true): node store-ai.js [باركود...]
const puppeteer = require('../../node_modules/puppeteer-core'), fs = require('fs');
const out = __dirname + '/store/', wait = ms => new Promise(r => setTimeout(r, ms));
const pw = fs.readFileSync(__dirname + '/../ad-video/work/demo/store-admin.txt', 'utf8').match(/كلمة المرور: (\S+)/)[1];
const codes = process.argv.slice(2).length ? process.argv.slice(2) : ['6225000047716', '6224008245018'];
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); await p.setViewport({ width: 1366, height: 900 });
  const errs = []; p.on('pageerror', e => errs.push(e.message)); p.on('dialog', d => d.accept());
  await p.goto('http://localhost:8015/cloud', { waitUntil: 'networkidle2' });
  if (await p.$('input[name=username]')) { await p.type('input[name=username]', 'taqwa'); await p.type('input[name=password]', pw); await Promise.all([p.waitForNavigation(), p.click('form[action="/cloud/login"] button')]); }
  await p.goto('http://localhost:8015/cloud/store/pick', { waitUntil: 'networkidle2' }); await wait(600);
  const real = await p.$$eval('#shop option', l => (l.find(o => o.textContent.includes('الحقيقي')) || {}).value); if (real) { await p.select('#shop', real); await wait(900); }
  await p.click('[data-f=picked]'); await wait(600); await p.click('#none'); await wait(800); await p.click('[data-f=""]'); await wait(500);
  for (const c of codes) { await p.$eval('#q', x => x.value = ''); await p.type('#q', c); await wait(900); await p.click('#rows tr[data-i="0"]'); await wait(400); }
  await Promise.all([p.waitForNavigation(), p.click('#go')]); await wait(800);
  console.log('prepare', await p.$eval('#info', x => x.textContent), '|', await p.$eval('#aiUse', x => x.textContent));
  const t = Date.now(); await p.click('#aiRun'); await p.waitForFunction(() => !document.getElementById('aiRun').disabled, { timeout: 300000 }); console.log('ai took', Date.now() - t, 'ms');
  console.log(await p.$$eval('.pp-i', l => l.map(x => x.querySelector('b').textContent + ' → ' + x.querySelectorAll('.ai-c button').length + ' صور, ' + [...x.querySelectorAll('.ai-c small')].map(s => s.textContent).join('/') + ' | ' + [...x.querySelectorAll('small[style]')].map(s => s.textContent).join(' '))));
  await p.waitForFunction(() => [...document.images].every(i => i.complete), { timeout: 30000 }); await p.screenshot({ path: out + 'ai-suggest.png', fullPage: true });
  await p.click('.pp-i .ai-c button'); await wait(900); console.log('chosen', await p.$eval('.pp-i .pp-img img', x => x.getAttribute('src')), '|', await p.$eval('#go', x => x.textContent));
  await p.screenshot({ path: out + 'ai-chosen.png', fullPage: true });
  console.log('usage', await p.$eval('#aiUse', x => x.textContent), 'errors', errs); await b.close();
})();
