// يولّد أيقونة البرنامج من icon.svg: icon.png (512) + icon.ico (16..256) + public/favicon.ico
// التشغيل: npx electron build/make-icon.js   (من فولدر electron-app)
const { app, BrowserWindow } = require('electron');
const fs = require('fs');
const path = require('path');

const svg = fs.readFileSync(path.join(__dirname, 'icon.svg'), 'utf8');
const SIZES = [16, 24, 32, 48, 64, 128, 256];

async function render(win, size) {
    await win.loadURL('data:text/html;charset=utf-8,' + encodeURIComponent(
        `<html><body style="margin:0;background:transparent"><img src="data:image/svg+xml;base64,${Buffer.from(svg).toString('base64')}" width="${size}" height="${size}" style="display:block"></body></html>`));
    await new Promise(r => setTimeout(r, 150));
    return (await win.webContents.capturePage({ x: 0, y: 0, width: size, height: size })).resize({ width: size, height: size, quality: 'best' }).toPNG();
}

// ICO بصيغة PNG جوه كل مقاس (مدعوم من Windows Vista وأحدث)
function ico(pngs) {
    const head = Buffer.alloc(6 + 16 * pngs.length);
    head.writeUInt16LE(0, 0); head.writeUInt16LE(1, 2); head.writeUInt16LE(pngs.length, 4);
    let offset = head.length;
    pngs.forEach(([size, buf], i) => {
        const e = 6 + 16 * i;
        head.writeUInt8(size >= 256 ? 0 : size, e); head.writeUInt8(size >= 256 ? 0 : size, e + 1);
        head.writeUInt16LE(1, e + 4); head.writeUInt16LE(32, e + 6);
        head.writeUInt32LE(buf.length, e + 8); head.writeUInt32LE(offset, e + 12);
        offset += buf.length;
    });
    return Buffer.concat([head, ...pngs.map(p => p[1])]);
}

app.whenReady().then(async () => {
    const win = new BrowserWindow({ width: 512, height: 512, show: false, frame: false, transparent: true, useContentSize: true, webPreferences: { offscreen: true } });
    const pngs = [];
    for (const s of SIZES) pngs.push([s, await render(win, s)]);
    fs.writeFileSync(path.join(__dirname, 'icon.png'), await render(win, 512));
    const out = ico(pngs);
    fs.writeFileSync(path.join(__dirname, 'icon.ico'), out);
    fs.writeFileSync(path.join(__dirname, '..', '..', 'public', 'favicon.ico'), ico(pngs.filter(([s]) => s <= 48)));
    console.log('icon.ico', out.length, 'bytes,', SIZES.join('/'));
    app.quit();
});
