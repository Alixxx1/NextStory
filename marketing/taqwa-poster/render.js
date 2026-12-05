// node render.js [order]  ← بيرسم البوسترات 1080×1350 من poster.html (و order: يصوّر صفحة الطلب تاني)
const puppeteer = require('../../node_modules/puppeteer-core'), wait = ms => new Promise(r => setTimeout(r, ms));
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--allow-file-access-from-files'] });
  if (process.argv[2]) { const m = await b.newPage(); await m.setViewport({ width: 390, height: 844, isMobile: true, deviceScaleFactor: 3 });
    await m.goto('http://taqwa.localhost:8015/?preview=b9e55c70c7bf4eff1c51812c', { waitUntil: 'networkidle2' }); await m.goto('http://taqwa.localhost:8015/o/' + process.argv[2], { waitUntil: 'networkidle2' }); await m.addStyleTag({ content: '.sp-preview{display:none!important}' }); await wait(900); await m.screenshot({ path: __dirname + '/shots/m-order.png' }); await m.close(); }
  const p = await b.newPage(); await p.setViewport({ width: 1080, height: 1350, deviceScaleFactor: 2 });
  await p.goto(require('url').pathToFileURL(__dirname + '/poster.html').href, { waitUntil: 'networkidle0' }); await p.evaluate(() => document.fonts.ready); await wait(500);
  for (const id of ['p1', 'p2', 'p3']) await (await p.$('#' + id)).screenshot({ path: `${__dirname}/taqwa-${id}.png` });
  await b.close(); console.log('ok');
})();
