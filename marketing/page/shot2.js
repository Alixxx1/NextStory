const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--allow-file-access-from-files'] });
  const p = await b.newPage(); await p.setViewport({ width: 1640, height: 624 });
  await p.goto(require('url').pathToFileURL(__dirname + '/cover.html').href); await p.evaluate(() => document.fonts.ready); await new Promise(r => setTimeout(r, 600));
  await p.screenshot({ path: __dirname + '/NextStore-cover.png' });
  await b.close();
})();
