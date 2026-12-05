const { app, BrowserWindow, ipcMain, shell, dialog, session, powerMonitor, powerSaveBlocker, Menu } = require('electron');
const { spawn, spawnSync, execFile } = require('child_process');
const crypto = require('crypto');
const http = require('http');
const net = require('net');
const fs = require('fs');
const os = require('os');
const path = require('path');
const { pathToFileURL } = require('url');

const isDev = !app.isPackaged;
const LARAVEL = isDev ? path.join(__dirname, '..') : path.join(process.resourcesPath, 'laravel');
const PHP_DIR = isDev ? path.join(__dirname, 'php-bin') : path.join(process.resourcesPath, 'php-bin');
const PHP = fs.existsSync(path.join(PHP_DIR, 'php.exe')) ? path.join(PHP_DIR, 'php.exe') : 'php';
const DATA = app.getPath('userData');
// في التجربة (npm start) يبقى storage الخاص بالمشروع كما هو حتى لا يتأثر سيرفر XAMPP
const STORAGE = isDev ? path.join(LARAVEL, 'storage') : path.join(DATA, 'storage');
const DB = path.join(DATA, 'database.sqlite');
// server.php بتاع المشروع بيبعت الخطوط والـ CSS/JS بكاش (القديم من غير كاش فكل صفحة بتحمّلهم تاني والخط بيتغير قدام العين)
const ROUTER = [path.join(LARAVEL, 'server.php'), path.join(LARAVEL, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php')].find(f => fs.existsSync(f));
const PREFERRED_PORT = 8787;

// نسخة جديدة ← نمسح كاش الملفات الثابتة مرة واحدة عشان CSS/JS الجديد يتحمّل على طول
async function clearOldCache() {
    const f = path.join(DATA, 'cache-version.txt');
    try {
        if ((fs.existsSync(f) ? fs.readFileSync(f, 'utf8') : '') === app.getVersion()) return;
        await session.defaultSession.clearCache();
        fs.writeFileSync(f, app.getVersion());
    } catch (e) {}
}
let php = null;
let win = null;
let port = PREFERRED_PORT;

// ================= وضع الشبكة: مستقل / جهاز رئيسي (سيرفر) / جهاز كاشير تابع =================
// standalone: الداتا على الجهاز ده بس. server: نفس الكلام + الأجهزة التانية على الشبكة تقدر تتصل بيه.
// client: مفيش داتا محلية؛ البرنامج بيفتح على الجهاز الرئيسي (كل الأجهزة على نفس الداتابيز).
const NET_FILE = path.join(DATA, 'network.json');
function readNet() {
    try { const n = JSON.parse(fs.readFileSync(NET_FILE, 'utf8')); return { mode: ['server', 'client'].includes(n.mode) ? n.mode : 'standalone', server: String(n.server || '').trim() }; }
    catch (_) { return { mode: 'standalone', server: '' }; }
}
const net0 = readNet();
const clientUrl = () => { const s = net0.server.replace(/\/+$/, ''); return /^https?:\/\//.test(s) ? s : `http://${s}`; };
const baseUrl = () => (net0.mode === 'client' ? clientUrl() : `http://127.0.0.1:${port}`);

function lanIps() {
    // 169.254 = مفيش شبكة فعلية، وكارت الكابل الأول (هو اللي بيوصل للسويتش)؛ wifi: true عشان الإعدادات تكتب نوعه
    return Object.entries(os.networkInterfaces()).flatMap(([name, list]) => list.filter(i => i.family === 'IPv4' && !i.internal && !i.address.startsWith('169.254.') && !/vmware|virtualbox|vethernet|bluetooth/i.test(name))
        .map(i => ({ ip: i.address, wifi: /wi-?fi|wlan|wireless/i.test(name) }))).sort((x, y) => x.wifi - y.wifi);
}

// جدار الحماية على الرئيسي (مرة واحدة لكل مكان تسطيب، بموافقة المسؤول):
// - شبكة السويتش من غير راوتر ويندوز بيرجّعها "Public" بعد كل إعادة تشغيل، فالقواعد على كل الأنواع بس للشبكة المحلية.
// - رسالة ويندوز "السماح بالوصول" بتسمح للخاصة بس وبتعمل قاعدة **منع** للعامة لـ php.exe والبرنامج، والمنع بيغلب أي سماح ← بنمسحها
//   ونحط سماح صريح للبرنامجين فويندوز ما يسألش تاني. علامة الانتهاء ملف بيكتبه السكربت نفسه (مش بنقرا مخرجات netsh عشان لغة الويندوز).
function openFirewall() {
    const tag = crypto.createHash('md5').update(PHP + process.execPath).digest('hex').slice(0, 8);
    const done = path.join(DATA, `firewall-${tag}.ok`);
    if (fs.existsSync(done)) return;
    const rule = (name, extra) => [`netsh advfirewall firewall delete rule name="${name}"`, `netsh advfirewall firewall add rule name="${name}" dir=in action=allow profile=any remoteip=localsubnet ${extra}`];
    const bat = path.join(os.tmpdir(), 'nextstore-firewall.cmd');
    fs.writeFileSync(bat, [
        `netsh advfirewall firewall delete rule name=all dir=in program="${PHP}"`,
        `netsh advfirewall firewall delete rule name=all dir=in program="${process.execPath}"`,
        ...rule('NextStore POS', `protocol=TCP localport=${PREFERRED_PORT}`),
        ...rule('NextStore Ping', 'protocol=icmpv4:8,any'),
        ...rule('NextStore PHP', `program="${PHP}"`),
        ...rule('NextStore App', `program="${process.execPath}"`),
        `echo ok> "${done}"`,
    ].join('\r\n'));
    execFile('powershell', ['-NoProfile', '-Command', `Start-Process -FilePath '${bat}' -Verb RunAs -WindowStyle Hidden`], { windowsHide: true }, () => {});
}

// بيانات العميل تعيش في userData فلا تضيع مع التحديث أو إعادة التسطيب
const env = {
    ...process.env,
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: DB,
    ...(isDev ? {} : { NEXTSTORE_STORAGE_PATH: STORAGE }),
    NEXTSTORE_DESKTOP: '1',
    NS_STATIC_CACHE: isDev ? '0' : '3600', // CSS/JS بتتكيّش ساعة، والكاش بيتمسح مع كل نسخة جديدة (clearOldCache)
    // قفل الترخيص بيتحدد وقت الـ build (build-customer.js بيكتب nextstoreLicense في package.json)، والافتراضي مقفول
    LICENSE_ENFORCE: require('./package.json').nextstoreLicense === false ? 'false' : 'true',
    HQ_ENABLED: 'false',
    SESSION_EXPIRE_ON_CLOSE: 'true', // قفل البرنامج = تسجيل خروج
    // خدمة واتساب: مفتاح عشوائي جديد مع كل تشغيل، يعرفه PHP والخدمة بس
    WA_BRIDGE_TOKEN: crypto.randomBytes(24).toString('hex'),
    WA_BRIDGE_URL: 'http://127.0.0.1:4895',
    // php.ini المضمّن يقرأ مساره من هنا (extension_dir و cacert)
    ...(PHP === 'php' ? {} : { PHPRC: PHP_DIR, NEXTSTORE_PHP_DIR: PHP_DIR }),
    NEXTSTORE_OPCACHE: path.join(DATA, 'opcache'),
};

function prepareData() {
    ['app/public', 'app/backups', 'framework/cache/data', 'framework/sessions', 'framework/views', 'logs']
        .forEach(dir => fs.mkdirSync(path.join(STORAGE, dir), { recursive: true }));
    try { fs.rmSync(env.NEXTSTORE_OPCACHE, { recursive: true, force: true }); } catch (_) {} // كاش نسخة قديمة ← يتبني من جديد
    fs.mkdirSync(env.NEXTSTORE_OPCACHE, { recursive: true });

    fs.rmSync(path.join(STORAGE, 'app', 'heartbeat.at'), { force: true }); // مزامنة الترخيص فور فتح البرنامج
    if (!fs.existsSync(DB)) {
        const template = path.join(LARAVEL, 'database', 'database.sqlite');
        fs.existsSync(template) ? fs.copyFileSync(template, DB) : fs.writeFileSync(DB, '');
    }

    // صور الشعار والمرفوعات بتتقري من لارافيل (/storage/* ← StorageFileController). الـ junction القديم public/storage بيتشال
    // (rmdir بيشيل الوصلة بس): مسح فولدر البرنامج وقت التحديث كان بيمشي وراه ويمسح الصور من userData.
    if (isDev) return;
    const link = path.join(LARAVEL, 'public', 'storage');
    try {
        if (fs.lstatSync(link, { throwIfNoEntry: false })?.isSymbolicLink()) fs.rmdirSync(link);
    } catch (e) {
        console.warn('storage link:', e.message);
    }
}

function artisan(...args) {
    // أوامر لمرة واحدة من غير OPcache (ما تتخانقش مع السيرفر على الذاكرة)
    const r = spawnSync(PHP, ['-d', 'opcache.enable_cli=0', 'artisan', ...args], { cwd: LARAVEL, env, windowsHide: true, encoding: 'utf8' });
    if (r.status !== 0) throw new Error((r.stderr || r.stdout || r.error?.message || 'artisan failed').slice(0, 2000));
}

function freePort(p) {
    return new Promise(resolve => {
        const srv = net.createServer().once('error', () => resolve(freePort(p + 1)))
            .once('listening', () => srv.close(() => resolve(p))).listen(p, '127.0.0.1');
    });
}

function waitForServer(timeoutMs = 20000) {
    const start = Date.now();
    return new Promise((resolve, reject) => {
        const tryOnce = () => http.get({ host: '127.0.0.1', port, path: '/login', timeout: 1500 }, res => { res.resume(); resolve(); })
            .on('error', () => (Date.now() - start > timeoutMs ? reject(new Error('PHP server did not start')) : setTimeout(tryOnce, 100)));
        tryOnce();
    });
}

function startPhp() {
    // راوتر لارافيل يتوقع أن يعمل السيرفر من داخل public (زي artisan serve). الجهاز الرئيسي بيسمع على كل الشبكة
    php = spawn(PHP, ['-S', `${net0.mode === 'server' ? '0.0.0.0' : '127.0.0.1'}:${port}`, ROUTER], { cwd: path.join(LARAVEL, 'public'), env, windowsHide: true, stdio: 'ignore' });
    php.on('exit', code => {
        php = null;
        if (!app.isQuitting && win) dialog.showErrorBox('NextStore', `توقف سيرفر النظام (code ${code}). أعد تشغيل البرنامج.`);
    });
}

function stopPhp() {
    if (php) spawnSync('taskkill', ['/pid', String(php.pid), '/T', '/F'], { windowsHide: true });
    php = null;
    killStrayPhp();
}

// عمليات الخلفية (ns:tick --watch) بتتشغل من سيرفر PHP بـ start /B فمش في شجرته، وبتورث منفذ السيرفر ← بعد القفل بتفضل ماسكة 8787
// لحد 10 دقايق ("المنفذ مستخدم"). أي php.exe من فولدر البرنامج بيتقفل عند الفتح والقفل (في التطوير PHP بتاع الجهاز ما بيتلمسش)
function killStrayPhp() {
    if (PHP === 'php' || process.platform !== 'win32') return;
    const dir = PHP_DIR.replace(/'/g, "''");
    spawnSync('powershell', ['-NoProfile', '-NonInteractive', '-Command',
        `Get-CimInstance Win32_Process -Filter "Name='php.exe'" | Where-Object { $_.ExecutablePath -like '${dir}*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }`],
        { windowsHide: true, timeout: 15000 });
}

// ================= خدمة واتساب (بتشتغل بـ Node المدمج في Electron، مش محتاجة Node على الجهاز) =================
let wa = null;
function startWhatsApp() {
    if (net0.mode === 'client' || app.isQuitting) return; // الأجهزة التابعة بتبعت عن طريق الجهاز الرئيسي
    const log = fs.openSync(path.join(DATA, 'whatsapp.log'), 'a');
    if (!startWhatsApp.cleaned && process.platform === 'win32') { // خدمة واتساب من نسخة قديمة (قبل التحديث) لسه شغالة ← تتقفل هي وكرومها
        startWhatsApp.cleaned = true;
        spawnSync('powershell', ['-NoProfile', '-NonInteractive', '-Command',
            "Get-CimInstance Win32_Process | Where-Object { $_.ProcessId -ne $PID -and $_.Name -ne 'powershell.exe' -and $_.CommandLine -like '*whatsapp-bridge.js*' } | ForEach-Object { taskkill /PID $_.ProcessId /T /F | Out-Null }"], { windowsHide: true, timeout: 15000 });
    }
    wa = spawn(process.execPath, [path.join(__dirname.replace('app.asar', 'app.asar.unpacked'), 'whatsapp-bridge.js')], {
        cwd: DATA, windowsHide: true, stdio: ['ignore', log, log],
        env: { ...process.env, ELECTRON_RUN_AS_NODE: '1', WA_BRIDGE_TOKEN: env.WA_BRIDGE_TOKEN, WA_DATA: path.join(DATA, 'whatsapp') },
    });
    wa.on('exit', () => { wa = null; if (!app.isQuitting) setTimeout(startWhatsApp, 5000); });
}
function stopWhatsApp() {
    if (wa) spawnSync('taskkill', ['/pid', String(wa.pid), '/T', '/F'], { windowsHide: true }); // /T: يقفل كروم الخفي كمان
    wa = null;
}

let forceClose = false;
async function createWindow() {
    win = new BrowserWindow({
        width: 1366, height: 800, show: false, autoHideMenuBar: true, title: 'NextStore POS', backgroundColor: '#f8fafc', icon: path.join(__dirname, 'build', 'icon.ico'),
        // backgroundThrottling:false + autoplay: تنبيهات المدير (فحص كل ثانيتين + صوت) تشتغل حتى والبرنامج متصغر
        webPreferences: { preload: path.join(__dirname, 'preload.js'), contextIsolation: true, nodeIntegration: false, backgroundThrottling: false, autoplayPolicy: 'no-user-gesture-required' },
    });
    win.on('focus', () => win.flashFrame(false));
    // F11 في البرنامج للدرج بس: منيو Electron الافتراضي كان بيعمل بيه شاشة كاملة ← منيو من غير "Toggle Full Screen"، وأي شاشة كاملة بترجع على طول
    Menu.setApplicationMenu(Menu.buildFromTemplate([{ role: 'editMenu' }, { label: 'View', submenu: [{ role: 'reload' }, { role: 'forceReload' }, { role: 'toggleDevTools' },
        { role: 'resetZoom' }, { role: 'zoomIn' }, { role: 'zoomOut' }] }]));
    win.setFullScreenable(false);
    ['enter-full-screen', 'enter-html-full-screen'].forEach(ev => win.on(ev, () => setTimeout(() => win.setFullScreen(false), 0)));
    win.maximize();
    // زرار X: الصفحة هي اللي تقرر (تقفل نافذة / تخرج من الصفحة / تسأل عن إغلاق البرنامج)
    win.on('close', e => {
        if (forceClose || app.isQuitting) return;
        e.preventDefault();
        win.webContents.executeJavaScript('window.NextStoreNav ? NextStoreNav.requestClose() : false')
            .then(handled => { if (!handled) { forceClose = true; win.close(); } })
            .catch(() => { forceClose = true; win.close(); });
    });
    win.on('closed', () => app.quit());
    win.webContents.on('did-finish-load', () => win.webContents.focus()); // خانة الباركود تاخد الكيبورد من غير ضغطة ماوس // نافذة الطباعة المخفية ما تخليش البرنامج مفتوح
    win.loadURL('data:text/html;charset=utf-8,' + encodeURIComponent(
        '<body style="margin:0;display:grid;place-items:center;height:100vh;background:#f8fafc;font:700 20px Cairo,Tahoma;color:#17283d" dir="rtl">جاري تشغيل NextStore...</body>'));
    win.once('ready-to-show', () => win.show());

    const origin = baseUrl;
    win.webContents.setWindowOpenHandler(({ url }) => {
        if (url.startsWith(origin()) || url === 'about:blank') return { action: 'allow' };
        shell.openExternal(url);
        return { action: 'deny' };
    });

    try {
        // كل فتحة للبرنامج تبدأ بتسجيل دخول جديد (مفيش جلسة محفوظة من المرة اللي فاتت)
        await session.defaultSession.clearStorageData({ storages: ['cookies'] });
        await clearOldCache();
        if (net0.mode === 'client') {
            // كل جهاز تابع ليه ترخيص: بصمته بتتبعت للرئيسي مع كل طلب
            const fp = (await machineId()).fingerprint;
            session.defaultSession.webRequest.onBeforeSendHeaders((d, cb) => {
                if (d.url.startsWith(clientUrl())) d.requestHeaders['X-NS-Device'] = fp;
                cb({ requestHeaders: d.requestHeaders });
            });
            watchClient(); return await openClient();
        }
        if (net0.mode === 'server') powerSaveBlocker.start('prevent-app-suspension'); // الرئيسي ما يدخلش سليب والبرنامج مفتوح (الشاشة عادي تطفي)
        const fp = machineId(); // بالتوازي مع الباقي
        killStrayPhp(); // سيرفر/عمليات خلفية من تشغيل قديم (قفل مفاجئ) ماسكة المنفذ أو الداتابيز
        prepareData();
        // migrate بس لو الإصدار أو آخر migration اتغير: كل تشغيل كان بيقوّم لارافيل مرة زيادة (ثواني على أول فتحة بعد تشغيل الجهاز)
        const migFile = path.join(DATA, 'migrated.txt');
        const migTag = `${app.getVersion()}|${fs.readdirSync(path.join(LARAVEL, 'database', 'migrations')).sort().pop()}`;
        if (isDev || (fs.existsSync(migFile) ? fs.readFileSync(migFile, 'utf8') : '') !== migTag) {
            artisan('migrate', '--force');
            fs.writeFileSync(migFile, migTag);
        }
        port = net0.mode === 'server' ? await fixedPort() : await freePort(PREFERRED_PORT);
        if (net0.mode === 'server') openFirewall();
        env.NS_DEVICE_FP = (await fp).fingerprint; // بصمة الجهاز تمر للسيرفر المحلي بدون واجهة
        env.NS_SELF_URL = `http://127.0.0.1:${port}`; // خدمة واتساب بترجّع نتيجة كل رسالة هنا
        startPhp();
        await waitForServer();
        win.loadURL(`${origin()}/login`);
        setTimeout(startWhatsApp, 6000); // كروم واتساب بعد ما شاشة الدخول تظهر عشان ما يزاحمهاش
    } catch (e) {
        dialog.showErrorBox('NextStore - خطأ في التشغيل', String(e.message || e));
        app.quit();
    }
}

// الجهاز الرئيسي لازم يفضل على نفس المنفذ عشان الأجهزة التابعة تلاقيه
function fixedPort() {
    return new Promise((resolve, reject) => {
        const srv = net.createServer().once('error', () => reject(new Error(`المنفذ ${PREFERRED_PORT} مستخدم على الجهاز ده. اقفل أي نسخة تانية من البرنامج أو أي برنامج بيستخدم المنفذ وافتح تاني.`)))
            .once('listening', () => srv.close(() => resolve(PREFERRED_PORT))).listen(PREFERRED_PORT, '0.0.0.0');
    });
}

// جهاز تابع: يتأكد إن الجهاز الرئيسي شغال ويفتح عليه، ولو مش لاقيه يدي اختيارات واضحة
// جهاز تابع: بيستنى الرئيسي بشاشة انتظار ويدخل لوحده أول ما يرد (مفيش اختيارات للكاشير)
function openClient() { return clientReconnect(); }

// الجهاز التابع ما يهنّجش: لو الشبكة وقعت أو صحي من سليب، يستنى الرئيسي ويرجع لنفس الصفحة لوحده
const pingMaster = () => new Promise(resolve => http.get(`${clientUrl()}/login`, { timeout: 5000 }, res => { res.resume(); resolve(true); })
    .on('error', () => resolve(false)).on('timeout', function () { this.destroy(); resolve(false); }));
let clientReconnect = async () => {};
function watchClient() {
    let lastUrl = null, reconnecting = false, stuck = 0, misses = 0;
    const reconnect = clientReconnect = async () => {
        if (reconnecting || !win) return;
        reconnecting = true;
        // الرئيسي شغال ← يفتح على طول من غير ما شاشة الانتظار تظهر خالص
        if (await pingMaster()) { reconnecting = false; return win.loadURL(lastUrl || `${clientUrl()}/login`); }
        win.loadURL('data:text/html;charset=utf-8,' + encodeURIComponent(`<body style="margin:0;display:grid;place-items:center;height:100vh;background:#f8fafc;font:700 20px Cairo,Tahoma;color:#17283d;text-align:center" dir="rtl"><div>مستني الجهاز الرئيسي<br><small style="color:#64748b;font-size:15px;font-weight:400">البرنامج هيفتح لوحده أول ما الرئيسي يبقى متاح (${clientUrl()})<br>اتأكد إن برنامج NextStore مفتوح على الجهاز الرئيسي. الفاتورة اللي كانت مفتوحة متحفوظة.</small></div></body>`));
        while (!(await pingMaster())) await new Promise(r => setTimeout(r, 2000));
        reconnecting = false;
        win.loadURL(lastUrl || `${clientUrl()}/login`);
    };
    const health = async () => {
        if (reconnecting || !win) return;
        // مرتين فشل ورا بعض بس (الرئيسي ممكن يكون مشغول ثواني في نسخة احتياطية أو تقرير كبير)
        if (!(await pingMaster())) { if (++misses >= 2) { misses = 0; return reconnect(); } return; }
        misses = 0;
        const alive = await Promise.race([win.webContents.executeJavaScript('1').then(() => true, () => false), new Promise(r => setTimeout(() => r(false), 5000))]);
        stuck = alive ? 0 : stuck + 1;
        if (stuck >= 2) { stuck = 0; win.webContents.reload(); } // الصفحة واقفة مرتين ورا بعض ← تحميل من جديد
    };
    win.webContents.on('did-navigate', (_e, url) => { if (url.startsWith(clientUrl())) lastUrl = url; });
    win.webContents.on('did-fail-load', (_e, code, _d, _u, isMain) => { if (isMain && code !== -3) reconnect(); });
    win.webContents.on('render-process-gone', reconnect);
    // للمالك بس: Ctrl+Shift+F12 في شاشة الانتظار ← تشغيل الجهاز ده مستقل (مش ظاهر للكاشير)
    win.webContents.on('before-input-event', async (_e, i) => {
        if (!reconnecting || i.type !== 'keyDown' || !i.control || !i.shift || i.key !== 'F12') return;
        const { response } = await dialog.showMessageBox(win, { type: 'warning', buttons: ['تشغيل مستقل', 'إلغاء'], defaultId: 1, cancelId: 1, title: 'NextStore',
            message: 'تشغيل الجهاز ده مستقل؟', detail: 'هيشتغل على قاعدة بيانات خاصة بيه ومش هيشوف داتا الجهاز الرئيسي لحد ما ترجّعه "تابع" من الإعدادات.' });
        if (response === 0) { writeNet({ mode: 'standalone', server: net0.server }); relaunch(); }
    });
    powerMonitor.on('resume', () => setTimeout(health, 1500));
    setInterval(health, 15000);
}

function writeNet(n) { fs.writeFileSync(NET_FILE, JSON.stringify(n, null, 2)); }
function relaunch() { forceClose = true; app.relaunch(); app.exit(0); }

ipcMain.handle('ns:network-get', () => ({ ...net0, port: PREFERRED_PORT, ips: lanIps() }));
ipcMain.handle('ns:network-set', (_e, n = {}) => {
    const mode = ['server', 'client'].includes(n.mode) ? n.mode : 'standalone';
    const server = String(n.server || '').trim();
    if (mode === 'client' && !server) return { ok: false, message: 'اكتب عنوان الجهاز الرئيسي.' };
    writeNet({ mode, server });
    setTimeout(relaunch, 300);
    return { ok: true };
});

// ================= IPC: الطابعات والطباعة الصامتة وبصمة الجهاز =================
ipcMain.handle('ns:get-printers', async () => (await win.webContents.getPrintersAsync()).map(p => p.name));

// نافذة طباعة واحدة مخفية بنعيد استخدامها + طابور، بدل فتح نافذة جديدة مع كل فاتورة (ده كان سبب البطء)
const FEED_MM = 14; // ورق فاضي بعد آخر سطر عشان الكاتر يقص بعد الفاتورة مش قبلها
let printWin = null;
let printQueue = Promise.resolve();
const printFile = path.join(os.tmpdir(), 'nextstore-print.html');

function getPrintWin() {
    if (!printWin || printWin.isDestroyed()) {
        printWin = new BrowserWindow({ show: false, width: 300, height: 1200, webPreferences: { sandbox: true, backgroundThrottling: false } });
    }
    return printWin;
}

async function silentPrint(p) {
    const paper = String(p.paper || '80mm').toLowerCase();
    const sheet = { a4: 'A4', a5: 'A5' }[paper];
    const label = p.label && Number(p.label.w) > 0 && Number(p.label.h) > 0 ? p.label : null; // استيكر باركود بمقاس ثابت
    const mm = paper === '58mm' ? 48 : 72; // المنطقة المطبوعة فعلياً في رول 80/58
    const t0 = Date.now();
    if (p.openDrawer) openDrawer(p.printerName); // من غير await: الدرج يفتح مع الطباعة وما يأخرهاش
    // طابعات زي إبسون TM-T20 ما بتقبلش صفحة على قد الفاتورة (المحتوى بينزل لتحت وفوقه فراغ) ← صفحة رول كاملة والفاتورة في النص فوق، والدرايفر بيشيل الفاضي اللي تحت
    const roll = !sheet && !label && p.settings && p.settings.print_roll_page;
    const rollCss = roll ? `@page{margin:0}html,body{margin:0!important}body{width:${mm}mm;margin:0 auto!important}` : '';
    fs.writeFileSync(printFile, `<!doctype html><html><head><meta charset="utf-8"><style>${p.css || ''}${rollCss}</style></head><body>${localImages(p.html || '')}</body></html>`);
    const pw = getPrintWin();
    pw.setContentSize(sheet ? 900 : Math.round((label ? label.w : mm) * 96 / 25.4), 1200);
    await pw.loadFile(printFile);
    // loadFile بيستنى الصور تتحمّل أصلاً؛ decode() في نافذة مخفية كان بيستنى ~2 ثانية في كل طباعة بعد الأولى
    const heightPx = await pw.webContents.executeJavaScript('[...document.images].forEach(i => { if (!i.naturalWidth) i.remove(); }), document.body.scrollHeight');
    const appCut = !sheet && !label && p.settings && p.settings.app_cut;
    const pageSize = label ? { width: Math.round(label.w * 1000), height: Math.round(label.h * 1000) } : sheet
        || (roll ? { width: (paper === '58mm' ? 58 : 80) * 1000, height: 297000 } : { width: mm * 1000, height: Math.max(40000, Math.ceil(heightPx * 25400 / 96) + (appCut ? 0 : FEED_MM) * 1000) });
    await new Promise((resolve, reject) => pw.webContents.print(
        { silent: true, deviceName: p.printerName || '', printBackground: true, margins: { marginType: 'none' }, pageSize },
        (ok, reason) => (ok ? resolve() : reject(new Error(reason || 'print failed')))));
    // ESC J 120 (15مم عشان آخر سطر يعدّي السكينة) + GS V 0 قص كامل؛ XP-80 ما بيفهمش GS V A
    if (appCut) await rawSend(p.printerName || (await pw.webContents.getPrintersAsync()).find(x => x.isDefault)?.name, [0x1b, 0x4a, 0x78, 0x1d, 0x56, 0x00]);
    fs.appendFile(path.join(DATA, 'print.log'), `${new Date().toISOString()} ${p.printerName || '-'} ${Date.now() - t0}ms
`, () => {});
    return { ok: true };
}

// أوامر خام للطابعة (القص) عن طريق raw-print.ps1 شغال في الخلفية: سطر "طابعة|base64" ← ok/fail
let raw = null;
const rawWait = [];
function rawSend(printer, bytes) {
    if (!printer) return Promise.resolve(false);
    if (!raw) {
        raw = spawn('powershell', ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-File', path.join(__dirname.replace('app.asar', 'app.asar.unpacked'), 'raw-print.ps1')], { windowsHide: true });
        let buf = '';
        raw.stdout.setEncoding('utf8').on('data', d => {
            buf += d;
            for (let i; (i = buf.indexOf('\n')) >= 0; buf = buf.slice(i + 1)) { const l = buf.slice(0, i).trim(); if (l && l !== 'ready') rawWait.shift()?.(l === 'ok'); }
        });
        raw.on('exit', () => { raw = null; rawWait.splice(0).forEach(r => r(false)); });
    }
    const done = new Promise(r => { rawWait.push(r); raw.stdin.write(`${printer}|${Buffer.from(bytes).toString('base64')}\n`); });
    return Promise.race([done, new Promise(r => setTimeout(() => r(false), 5000))]);
}

// سيرفر PHP بيخدم طلب واحد في المرة، فاللوجو بيتقرا من الديسك مباشرة بدل ما يستنى ورا طلبات الصفحة
function localImages(html) {
    if (net0.mode === 'client') return html; // الصور على الجهاز الرئيسي، بتتحمّل من الشبكة
    return html.replace(/(src=")https?:\/\/127\.0\.0\.1:\d+\/([^"?#]+)/g, (m, attr, rel) => {
        rel = decodeURIComponent(rel);
        const file = rel.startsWith('storage/') ? path.join(STORAGE, 'app', 'public', rel.slice(8)) : path.join(LARAVEL, 'public', rel);
        return fs.existsSync(file) ? attr + pathToFileURL(file).href : m;
    });
}

// فتح الدرج المتوصل بالطابعة: ESC p 0 25 250 (نبضة على الـ pin 2)
async function openDrawer(printer) {
    // اسم الطابعة في الإعدادات مشترك بين الأجهزة، لكن الطابعة الفعلية لكل جهاز: لو الاسم مش متعرّف على الجهاز ده (جهاز تابع) نستخدم الافتراضية، وإلا أول طابعة حرارية
    const list = await win.webContents.getPrintersAsync(), has = n => list.find(x => x.name === n)?.name;
    const pick = has(printer) || list.find(x => x.isDefault)?.name || list.find(x => /xp-?80|pos|receipt|thermal|80/i.test(x.name))?.name || list[0]?.name;
    return { ok: await rawSend(pick, [0x1b, 0x70, 0x00, 0x19, 0xfa]), printer: pick || null };
}
ipcMain.handle('ns:open-drawer', (_e, printer) => openDrawer(printer));

ipcMain.handle('ns:silent-print', (_e, p = {}) => {
    const job = printQueue.then(() => silentPrint(p));
    printQueue = job.catch(() => {});
    return job;
});

function run(cmd, args) {
    return new Promise(resolve => execFile(cmd, args, { windowsHide: true }, (err, out) => resolve(err ? '' : String(out).trim())));
}

// PowerShell بياخد ثانية-تلاتة على أول فتحة؛ الـ UUID بيتحفظ مربوط بـ MachineGuid (reg سريع) فلو الداتا اتنقلت لجهاز تاني بيتحسب من جديد
let idCache = null;
async function machineId() {
    if (idCache) return idCache;
    const guid = ((await run('reg', ['query', 'HKLM\\SOFTWARE\\Microsoft\\Cryptography', '/v', 'MachineGuid'])).match(/MachineGuid\s+REG_SZ\s+(\S+)/) || [])[1] || '';
    const file = path.join(DATA, 'device-id.json');
    let saved = {};
    try { saved = JSON.parse(fs.readFileSync(file, 'utf8')); } catch (_) { /* أول مرة */ }
    let uuid = guid && saved.guid === guid ? saved.uuid : '';
    if (!uuid) {
        uuid = await run('powershell', ['-NoProfile', '-Command', '(Get-CimInstance Win32_ComputerSystemProduct).UUID']);
        if (guid && uuid) fs.writeFileSync(file, JSON.stringify({ guid, uuid }));
    }
    // البصمة من 1.0.6 = sha256(uuid + '|') لأن مسار الريجستري القديم كان بايظ ('\S'…) والـ guid كان فاضي؛ ثابتة عشان التراخيص اللي اتعملت
    return (idCache = { uuid, machineGuid: guid, fingerprint: crypto.createHash('sha256').update(`${uuid}|`).digest('hex') });
}

ipcMain.handle('ns:machine-id', machineId);

// الجهاز التابع (الرئيسي ممكن يكون من غير نت): طلب التفعيل واستلام الترخيص من هنا بـ PHP بتاع الجهاز ده، والبصمة بصمته هو بس
ipcMain.handle('ns:client-license', async (_e, a = {}) => {
    const fp = (await machineId()).fingerprint, s = v => String(v ?? '').slice(0, 150);
    const args = ['-d', 'opcache.enable_cli=0', 'artisan', 'ns:client-license', a.action === 'request' ? 'request' : 'claim', `--fp=${fp}`, `--parent=${/^[a-f0-9]{64}$/.test(a.parent || '') ? a.parent : ''}`,
        `--name=${s(a.name)}`, `--store=${s(a.store)}`, `--phone=${s(a.phone)}`, `--address=${s(a.address)}`];
    const r = await new Promise(res => execFile(PHP, args, { cwd: LARAVEL, env, windowsHide: true, timeout: 90000 }, (err, out, errOut) => res({ err, out: String(out || ''), errOut: String(errOut || '') })));
    try { return JSON.parse(r.out.trim().split(/\r?\n/).pop()); } catch (_) { return { ok: false, message: (r.errOut || r.err?.message || 'تعذر تشغيل طلب الترخيص').slice(0, 300) }; }
});

// الفواتير اللي ما اتحفظتش: ملف لكل فاتورة على الهارد (fsync + rename) فتفضل لو النور قطع فجأة
const DRAFTS = path.join(DATA, 'drafts');
const draftFile = id => path.join(DRAFTS, String(id).replace(/[^\w-]/g, '').slice(0, 64) + '.json');
ipcMain.handle('ns:draft-save', (_e, id, json) => {
    try {
        fs.mkdirSync(DRAFTS, { recursive: true });
        const f = draftFile(id), tmp = f + '.tmp', fd = fs.openSync(tmp, 'w');
        fs.writeSync(fd, String(json)); fs.fsyncSync(fd); fs.closeSync(fd);
        fs.renameSync(tmp, f);
        return true;
    } catch (_) { return false; }
});
ipcMain.handle('ns:draft-remove', (_e, id) => { try { fs.rmSync(draftFile(id), { force: true }); } catch (_) { /* ignore */ } return true; });
ipcMain.handle('ns:draft-list', () => {
    try {
        return fs.readdirSync(DRAFTS).filter(n => n.endsWith('.json')).map(n => { try { return JSON.parse(fs.readFileSync(path.join(DRAFTS, n), 'utf8')); } catch (_) { return null; } }).filter(Boolean);
    } catch (_) { return []; }
});

// ===== التحديث: الملف بيتحمّل كامل الأول (.part) ويتأكد من بصمته sha256، ولو أي حاجة وقعت البرنامج زي ما هو؛ التثبيت صامت ويفتح لوحده =====
const UPDATES = path.join(DATA, 'updates');
ipcMain.handle('ns:update-download', async (e, o = {}) => {
    try {
        const url = String(o.url || ''), want = String(o.sha256 || '').toLowerCase();
        if (!/^https:\/\/|^http:\/\/(127\.0\.0\.1|localhost)[:\/]/.test(url) || !/^[a-f0-9]{64}$/.test(want)) return { ok: false, message: 'بيانات التحديث ناقصة (الرابط أو البصمة).' };
        fs.mkdirSync(UPDATES, { recursive: true });
        const file = path.join(UPDATES, `NextStore-Setup-${String(o.version || 'new').replace(/[^\w.-]/g, '')}.exe`), part = file + '.part';
        const hashOf = f => new Promise((ok, no) => { const h = crypto.createHash('sha256'); fs.createReadStream(f).on('data', d => h.update(d)).on('end', () => ok(h.digest('hex'))).on('error', no); });
        if (fs.existsSync(file) && await hashOf(file) === want) return { ok: true, file }; // اتحمّل قبل كده
        const res = await fetch(url, { redirect: 'follow' });
        if (!res.ok || !res.body) return { ok: false, message: `السيرفر رد بخطأ (${res.status}).` };
        const total = Number(res.headers.get('content-length')) || Number(o.size) || 0, out = fs.createWriteStream(part);
        let got = 0, last = 0;
        for (const reader = res.body.getReader(); ;) {
            const { done, value } = await reader.read();
            if (done) break;
            got += value.length;
            if (!out.write(Buffer.from(value))) await new Promise(r => out.once('drain', r));
            if (Date.now() - last > 300) { last = Date.now(); e.sender.send('ns:update-progress', { got, total }); }
        }
        await new Promise((ok, no) => out.end(err => (err ? no(err) : ok())));
        e.sender.send('ns:update-progress', { got, total });
        if (await hashOf(part) !== want) { fs.rmSync(part, { force: true }); return { ok: false, message: 'الملف اتحمّل ناقص أو متغير (البصمة مش مطابقة)، جرّب تاني.' }; }
        fs.renameSync(part, file);
        return { ok: true, file };
    } catch (err) { return { ok: false, message: 'التحميل وقف: ' + (err && err.message || err) + ' (اتأكد من الإنترنت وجرّب تاني)' }; }
});
// نافذة التحديث (update-ui.ps1) بتشتغل لوحدها: بتستنى البرنامج يقفل ← تثبّت ← تتأكد من رقم النسخة ← تفتح البرنامج، ولو فشل بتقول السبب.
// ممنوع نشغّل المسطّب من هنا على طول: بيبقى ابن البرنامج ويتقفل معاه
ipcMain.handle('ns:update-install', async (_e, file, version) => {
    file = path.resolve(String(file || ''));
    version = String(version || '').match(/^\d+\.\d+\.\d+/)?.[0] || (path.basename(file).match(/\d+\.\d+\.\d+/) || [])[0] || '';
    if (path.dirname(file) !== path.resolve(UPDATES) || !/\.exe$/i.test(file) || !fs.existsSync(file)) return { ok: false, message: 'ملف التحديث مش موجود.' };
    try {
        const ui = path.join(UPDATES, 'update-ui.ps1'), ready = path.join(UPDATES, 'ui.ready');
        fs.rmSync(ready, { force: true });
        fs.copyFileSync(path.join(__dirname.replace('app.asar', 'app.asar.unpacked'), 'update-ui.ps1'), ui); // نسخة برّه فولدر البرنامج عشان ما تتمسحش في النص
        // Start-Process: عملية مستقلة بنافذتها (detached من Node بتقفل PowerShell، ومن غيره بيتقفل مع البرنامج)
        const p = spawn('powershell.exe', ['-NoProfile', '-NonInteractive', '-Command', 'Start-Process powershell.exe -WindowStyle Hidden -WorkingDirectory $env:TEMP -ArgumentList $env:NS_UPD'], { stdio: 'ignore', windowsHide: true, cwd: UPDATES,
            env: { ...process.env, NS_UPD: ['-NoProfile', '-ExecutionPolicy', 'Bypass', '-WindowStyle', 'Hidden', '-File', ui, '-Installer', file, '-App', process.execPath, '-WaitPid', process.pid, '-Version', version].map(a => (/\s/.test(a) ? `"${a}"` : a)).join(' ') } });
        p.on('error', () => {});
        for (let i = 0; i < 100 && !fs.existsSync(ready); i++) await new Promise(r => setTimeout(r, 250));
        if (!fs.existsSync(ready)) { // PowerShell ممنوع على الجهاز ← المسطّب العادي قدام المستخدم، والبرنامج ما يقفلش على الفاضي
            require('electron').shell.openPath(file);
            return { ok: false, message: 'نافذة التحديث ما اشتغلتش على الجهاز ده، ففتحنا لك برنامج التسطيب: كمّل منه (Next ثم Install).' };
        }
    } catch (err) { return { ok: false, message: 'التحديث ما اشتغلش: ' + (err && err.message || err) }; }
    forceClose = true; setTimeout(() => app.quit(), 600);
    return { ok: true };
});

ipcMain.handle('ns:quit', () => { forceClose = true; win && win.close(); });
ipcMain.handle('ns:attention', () => { if (win && !win.isFocused()) win.flashFrame(true); });
ipcMain.handle('ns:app-info', () => {
    let code = {};
    try { code = JSON.parse(fs.readFileSync(path.join(LARAVEL, 'version.json'), 'utf8')); } catch (_) { /* ignore */ }
    return { shellVersion: app.getVersion(), codeVersion: code.version || null, dataDir: DATA, port, network: net0.mode };
});

// ================= دورة حياة التطبيق =================
app.setAppUserModelId('com.nextstore.pos'); // شريط المهام يعرض أيقونة واسم NextStore مش Electron
if (!app.requestSingleInstanceLock()) {
    app.quit();
} else {
    app.on('second-instance', () => { if (win) { win.isMinimized() && win.restore(); win.focus(); } });
    app.whenReady().then(createWindow);
    app.on('before-quit', () => { app.isQuitting = true; stopPhp(); stopWhatsApp(); raw && raw.kill(); });
    app.on('window-all-closed', () => app.quit());
    process.on('exit', () => { stopPhp(); stopWhatsApp(); raw && raw.kill(); });
}
