const puppeteer = require('../../node_modules/puppeteer-core');
(async () => {
  const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: 'new', args: ['--allow-file-access-from-files'] });
  const p = await b.newPage(); await p.setViewport({ width: 1080, height: 1080 });
  await p.goto(require('url').pathToFileURL(__dirname + '/profile.html').href); await new Promise(r => setTimeout(r, 500));
  await p.screenshot({ path: __dirname + '/NextStore-profile.png' });
  await p.setContent(`<body style="margin:0;width:1080px;height:1080px;display:grid;place-items:center;background:#e4e6eb"><img src="${require('url').pathToFileURL(__dirname + '/NextStore-profile.png').href}" style="width:600px;border-radius:50%;border:8px solid #fff"></body>`);
  await new Promise(r => setTimeout(r, 500)); await p.screenshot({ path: __dirname + '/preview-circle.png' });
  await b.close();
})();
