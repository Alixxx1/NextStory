// أداة ربط منتجات الموقع (محلي، WEB_MATCH=true على 8015): node web-match.js
const puppeteer = require('../../node_modules/puppeteer-core'), fs = require('fs');
const P = (fs.readFileSync(__dirname + '/../../.env', 'utf8').match(/^HQ_PORTAL_PATH=(.*)$/m) || [, 'ns-hq-portal'])[1].trim();
const B = 'http://127.0.0.1:8015/' + P, out = __dirname + '/after/', wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new' });
  const p = await b.newPage(); const errs = []; p.on('pageerror', e => errs.push(e.message)); await p.setViewport({ width: 1366, height: 860 });
  await p.goto(B, { waitUntil: 'networkidle2' });
  await p.type('[name=login]', 'admin@nextstore.local'); await p.type('[name=password]', 'NextStore#2026'); await p.keyboard.press('Enter'); await p.waitForNavigation({ waitUntil: 'networkidle2' });
  await p.goto(B + '/web-match', { waitUntil: 'networkidle2' }); await p.waitForSelector('.r', { timeout: 30000 }); await wait(800);
  console.log(await p.evaluate(() => [...document.querySelectorAll('#chips button')].map(b => b.textContent).join(' | ')));
  await p.screenshot({ path: out + 'wm-all.png' });
  await p.click('[data-f=guess]'); await wait(400); await p.screenshot({ path: out + 'wm-guess.png' });
  await p.click('[data-f=none]'); await wait(400); await p.screenshot({ path: out + 'wm-none.png' });
  if (process.argv[2] === 'save') { // تجربة: تأكيد أول 3 بالباركود + تغيير واحد بالبحث + ريفرش (التحديد بيفضل) + حفظ
    await p.click('[data-f=bc]'); await wait(300);
    const ids = await p.evaluate(() => [...document.querySelectorAll('.r')].slice(0, 3).map(r => r.dataset.id));
    for (const id of ids) await p.click(`.r[data-id="${id}"] [data-ck]`);
    await p.click('[data-f=none]'); await wait(300); const nid = await p.evaluate(() => document.querySelector('.r').dataset.id);
    await p.click(`.r[data-id="${nid}"] [data-chg]`); await wait(300); await p.screenshot({ path: out + 'wm-pick.png' });
    await p.evaluate(() => document.querySelector('.pick li[data-to]') && document.querySelector('.pick li[data-to]').click()); await wait(300);
    await p.reload({ waitUntil: 'networkidle2' }); await p.waitForSelector('.r'); await wait(500);
    console.log('after reload:', await p.evaluate(() => document.querySelector('#save').textContent));
    p.on('dialog', d => d.accept()); await p.click('#save'); await wait(2500);
    console.log('after save:', await p.evaluate(() => [document.querySelector('#msg').textContent, document.querySelector('#save').textContent]));
    await p.click('[data-f=ok]'); await wait(300); await p.screenshot({ path: out + 'wm-saved.png' });
  }
  console.log('errors', errs); await b.close();
})();
