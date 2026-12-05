/**
 * NextStore — خدمة واتساب المحلية (بيشغلها Electron تلقائياً؛ في التطوير: npm start من فولدر المشروع)
 * - بتسمع على 127.0.0.1 بس، وكل طلب لازم معاه X-NS-Token (بيتولد عشوائي مع كل تشغيل ويتبعت لـ PHP بس).
 * - مفيش CORS: المتصفح ما يقدرش يكلمها؛ لارافيل هو اللي بيكلمها.
 * - الرسائل بتيجي من طابور لارافيل (/jobs) وبتتبعت واحدة واحدة، والنتيجة بترجع لـ callback.
 * env: WA_BRIDGE_TOKEN (إجباري) · WA_BRIDGE_PORT (4895) · WA_DATA (فولدر الجلسة)
 */
const fs = require('fs');
const path = require('path');
const http = require('http');
const crypto = require('crypto');
const QR = require('qrcode');
const { Client, LocalAuth } = require('whatsapp-web.js');

const TOKEN = String(process.env.WA_BRIDGE_TOKEN || '');
const PORT = Number(process.env.WA_BRIDGE_PORT || 4895);
const DATA = process.env.WA_DATA || path.join(process.cwd(), 'whatsapp-data');
if (TOKEN.length < 24) { console.error('WA_BRIDGE_TOKEN missing'); process.exit(2); }
fs.mkdirSync(DATA, { recursive: true });

const log = (...a) => console.log(new Date().toISOString(), ...a);
const BROWSERS = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
    path.join(process.env.LOCALAPPDATA || '', 'Google\\Chrome\\Application\\chrome.exe'),
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
];
const browser = BROWSERS.find(p => p && fs.existsSync(p));

// الحالة: starting | qr | connected | error
const st = { status: 'starting', qr: null, phone: null, name: null, error: null };
let client = null, busy = false;
const queue = [], seen = new Map(); // id ← 'queued' أو نتيجة الإرسال (عشان نفس الرسالة ما تتبعتش مرتين)

// كروم الخفي بتاع نسخة قديمة (بعد تحديث/قفل مفاجئ) بيفضل ماسك فولدر الجلسة ← "The browser is already running":
// نقفل أي كروم/إيدج شغال على نفس الفولدر ونمسح ملفات القفل قبل التشغيل
function freeSession() {
    const dir = path.join(DATA, 'session');
    if (process.platform === 'win32') {
        const like = dir.replace(/'/g, "''");
        try {
            require('child_process').spawnSync('powershell', ['-NoProfile', '-NonInteractive', '-Command',
                `Get-CimInstance Win32_Process -Filter "Name='chrome.exe' or Name='msedge.exe'" | Where-Object { $_.CommandLine -like '*${like}*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }`],
                { windowsHide: true, timeout: 15000 });
        } catch (_) {}
    }
    const walk = d => { try { for (const f of fs.readdirSync(d, { withFileTypes: true })) {
        const p = path.join(d, f.name);
        if (/^Singleton(Lock|Cookie|Socket)$|^lockfile$/.test(f.name)) { try { fs.rmSync(p, { force: true }); } catch (_) {} } else if (f.isDirectory() && d === dir) walk(p);
    } } catch (_) {} };
    walk(dir);
}

// كل تشغيل له رقم: أحداث وأخطاء نسخة قديمة اتقفلت (زي "Target closed" بعد تسجيل الخروج) ما تعيدش تشغيل النسخة الجديدة
let gen = 0;
function boot() {
    if (!browser) return Object.assign(st, { status: 'error', error: 'مش لاقي Google Chrome أو Microsoft Edge على الجهاز.' });
    Object.assign(st, { status: 'starting', qr: null, phone: null, name: null, error: null });
    const my = ++gen, live = () => my === gen;
    freeSession();
    const c = client = new Client({
        authStrategy: new LocalAuth({ clientId: 'nextstore', dataPath: path.join(DATA, 'session') }),
        webVersionCache: { type: 'local', path: path.join(DATA, 'cache') },
        authTimeoutMs: 180000, // الجهاز/النت البطيء بياخد أكتر من 30 ثانية (الافتراضي)
        puppeteer: { headless: true, executablePath: browser, // بعض إصدارات كروم على ويندوز بتظهر نافذة بيضا فاضية حتى في headless ← بتتفتح برّه الشاشة
        args: ['--no-sandbox', '--disable-gpu', '--no-first-run', '--disable-dev-shm-usage', '--window-position=-32000,-32000'] },
    });
    c.on('qr', async q => { stuck = 0; const img = await QR.toDataURL(q, { margin: 1, width: 260 }); if (live()) Object.assign(st, { qr: img, status: 'qr', error: null }); });
    // واتساب ويب من 23/11/2026 بيفتح الجلسة المش متسجلة على صفحة /login/ جديدة، والمكتبة (whatsapp-web.js 1.34.8، آخر إصدار) لسه ما بتعرفش
    // تطلّع منها QR (المشكلة مفتوحة عندهم #201988). الجلسة المتسجلة قبل كده شغالة عادي. هنا بنقول السبب بوضوح بدل ما نفضل نعيد ونمسح الجلسة
    let onLogin = 0;
    const loginWatch = setInterval(() => {
        if (!live() || st.status === 'connected' || st.status === 'qr') return clearInterval(loginWatch);
        const pg = c.pupPage;
        if (!pg || pg.isClosed()) return;
        onLogin = /\/login/.test(pg.url()) ? onLogin + 1 : 0;
        if (onLogin < 8) return; // 20 ثانية على صفحة الدخول من غير QR
        clearInterval(loginWatch); gen++; client = null; within(c.destroy(), 10000);
        log('login page without QR (WhatsApp Web changed, library not updated yet)');
        Object.assign(st, { status: 'error', qr: null, error: 'واتساب ويب اتغير يوم 23/11 ومكتبة الربط لسه ما اتحدّثتش، فربط رقم جديد (QR) متوقف مؤقتاً. لو الرقم كان مربوط قبل كده ما تعملش تسجيل خروج. هنحاول تاني لوحدنا كل نص ساعة.' });
        setTimeout(boot, 30 * 60000);
    }, 2500);
    // رد العميل على رسالة الطلب: 1 مظبوط / 2 مشكلة في العنوان / 3 مشكلة في الأصناف ← يتسجل في البرنامج ويرد عليه بتأكيد
    c.on('message', async m => {
        if (!live() || m.fromMe || !lastCallback || String(m.from).endsWith('@g.us')) return;
        const choice = (String(m.body || '').replace(/[️⃣\s]/g, '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d)).match(/^[123]$/) || [])[0];
        if (!choice) return;
        let from = String(m.from).split('@')[0];
        try { from = (await m.getContact()).number || from; } catch (_) {}
        const out = await post(lastCallback, { type: 'reply', from, choice });
        if (out && out.ok) m.reply(choice === '1' ? '✅ تمام، شكراً لتأكيدك' : '📝 اتسجلت ملاحظتك، وهنتواصل معاك حالاً').catch(() => {});
    });
    c.on('ready', () => {
        if (!live()) return;
        stuck = 0;
        Object.assign(st, { status: 'connected', qr: null, phone: c.info?.wid?.user || null, name: c.info?.pushname || null, error: null });
        log('connected', st.phone);
        pump();
    });
    c.on('auth_failure', m => { log('auth_failure', m); live() && restart(); });
    c.on('disconnected', r => { log('disconnected', r); live() && restart(); }); // اتشال من "الأجهزة المرتبطة" على الموبايل ← QR جديد
    c.initialize().catch(e => {
        if (!live()) return;
        const msg = String(e && e.message || e);
        log('init error', msg);
        const locked = /already running|userDataDir/i.test(msg);
        const offline = /ERR_(NAME_NOT_RESOLVED|INTERNET_DISCONNECTED|NETWORK_CHANGED|CONNECTION|ADDRESS_UNREACHABLE|TIMED_OUT|PROXY)/i.test(msg);
        // صفحة واتساب فتحت بس الجلسة ما بتكمّلش (بتفضل "جاري الاتصال" ومفيش QR): غالباً الجلسة المحفوظة بايظة (خروج قديم ما مسحهاش كلها) ← بعد مرتين جلسة جديدة بـ QR
        const hang = !locked && !offline && /Waiting failed|auth timeout|detached Frame|Execution context|Target closed|Session closed/i.test(msg);
        if (hang) stuck++;
        Object.assign(st, { status: locked ? 'starting' : 'error', error: locked ? null : offline ? 'مفيش إنترنت على الجهاز، هيحاول تاني لوحده' : hang && stuck >= 2 ? 'الجلسة القديمة بايظة، بنعمل جلسة جديدة… امسح QR تاني' : 'تعذر تشغيل واتساب: ' + msg });
        setTimeout(() => live() && restart(hang && stuck >= 2 ? 'reset' : false), locked ? 2000 : offline ? 10000 : 5000);
    });
}

// الجلسة الجديدة: كروم الجلسة بيتقفل الأول، والفولدر كله بيتنقل مرة واحدة (rename) بدل المسح ملف ملف اللي كان بيقف في النص (EBUSY) ويسيب جلسة نصها ممسوح
let stuck = 0;
const sleep = ms => new Promise(r => setTimeout(r, ms));
function resetSession(why) {
    freeSession();
    const dir = path.join(DATA, 'session'), old = path.join(DATA, `session-old-${Date.now()}`);
    try { if (fs.existsSync(dir)) fs.renameSync(dir, old); log('session reset', why); }
    catch (e) { log('session rename', e.message); try { fs.rmSync(dir, { recursive: true, force: true, maxRetries: 10, retryDelay: 300 }); } catch (x) { log('session rm', x.message); } }
    stuck = 0;
    setTimeout(() => { try { for (const f of fs.readdirSync(DATA)) if (/^session-old-\d+$/.test(f)) fs.rmSync(path.join(DATA, f), { recursive: true, force: true }); } catch (_) {} }, 20000); // القديم يتمسح في الخلفية
}

let restarting = false;
const within = (p, ms) => Promise.race([Promise.resolve(p).catch(e => log('step', e && e.message)), new Promise(r => setTimeout(r, ms))]);
// restart(): نفس الجلسة · restart(true): تسجيل خروج وتغيير الرقم · restart('reset'): الجلسة بايظة ← جديدة
async function restart(logout = false) {
    if (restarting) return;
    restarting = true;
    gen++; // النسخة الحالية بقت قديمة من دلوقتي
    const c = client; client = null;
    const keepErr = logout === 'reset' ? st.error : null;
    Object.assign(st, { status: 'starting', qr: null, phone: null, name: null, error: keepErr });
    try {
        // الخروج/القفل ممكن يعلّق للأبد لو صفحة واتساب القديمة بايظة: مهلة لكل خطوة
        if (c && logout === true) await within(c.logout(), 15000);
        if (c) await within(c.destroy(), 10000);
        if (logout) resetSession(logout === true ? 'logout' : 'stuck');
    } finally {
        restarting = false;
        setTimeout(boot, 1500);
    }
}

// إرسال رسالة: to = أرقام دولية أو 'SELF' (رقم المحل نفسه)؛ ownerFallback = لو رقم العميل مش على واتساب تروح للمحل
// "اتبعتت" = سيرفر واتساب أكد الاستلام (ack ≥ 1)، مش بس إن الرسالة اتحطت في الشات بالساعة
async function sendWa(to, text) {
    const m = await client.sendMessage(to, text, { sendSeen: false });
    let ack = m.ack ?? 0;
    for (let i = 0; i < 20 && ack < 1; i++) { await sleep(500); try { ack = (await client.getMessageById(m.id._serialized))?.ack ?? ack; } catch (_) {} }
    if (ack < 1) throw new Error('واتساب ما أكدش وصول الرسالة (فضلت بالساعة). اتأكد من النت وجرّب إعادة الإرسال.');
}
async function deliver(j) {
    const self = client.info.wid._serialized;
    if (j.to === 'SELF') { await sendWa(self, j.message); return { sentTo: st.phone }; }
    const id = await client.getNumberId(String(j.to).replace(/\D/g, ''));
    if (id) { await sendWa(id._serialized, j.message); return { sentTo: id.user }; }
    if (!j.ownerFallback) throw new Error('الرقم ده مش عليه واتساب');
    await sendWa(self, `⚠️ *رقم العميل مش عليه واتساب*\n📞 ${j.to}${j.name ? ' · ' + j.name : ''}\n\n${j.message}`);
    return { sentTo: st.phone, routedOwner: true };
}

let lastCallback = null;
// زي report بس بيرجّع رد البرنامج
function post(url, body) {
    return new Promise(resolve => {
        const data = JSON.stringify(body), u = new URL(url);
        const req = http.request({ host: u.hostname, port: u.port, path: u.pathname, method: 'POST', timeout: 8000,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-NS-Token': TOKEN, 'Content-Length': Buffer.byteLength(data) } }, res => {
            let b = ''; res.on('data', c => { b += c; }); res.on('end', () => { try { resolve(JSON.parse(b)); } catch (_) { resolve(null); } });
        });
        req.on('error', () => resolve(null)).on('timeout', () => { req.destroy(); resolve(null); });
        req.end(data);
    });
}
function report(url, body) {
    if (!url) return;
    const data = JSON.stringify(body), u = new URL(url);
    const req = http.request({ host: u.hostname, port: u.port, path: u.pathname, method: 'POST', timeout: 8000,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-NS-Token': TOKEN, 'Content-Length': Buffer.byteLength(data) } });
    req.on('error', e => log('report failed', e.message));
    req.end(data);
}

async function pump() {
    if (busy) return;
    busy = true;
    while (queue.length && st.status === 'connected') {
        const j = queue.shift();
        if (j.gap > 0) await new Promise(r => setTimeout(r, Math.min(j.gap, 300000))); // رسايل التسليم للطيار: دقيقة لدقيقتين بين كل واحدة
        let out;
        try { out = { ok: true, ...(await deliver(j)) }; } catch (e) { out = { ok: false, error: String(e.message || e).slice(0, 300) }; }
        seen.set(String(j.id), out);
        report(j.callback, { id: j.id, ...out });
        await new Promise(r => setTimeout(r, 1200)); // مهلة بين الرسايل عشان واتساب ما يعتبرهاش سبام
    }
    busy = false;
}

// ===== HTTP (127.0.0.1 + توكن) =====
const okToken = t => { const a = Buffer.from(String(t || '')), b = Buffer.from(TOKEN); return a.length === b.length && crypto.timingSafeEqual(a, b); };
const send = (res, code, obj) => { res.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8' }); res.end(JSON.stringify(obj)); };

http.createServer((req, res) => {
    if (!okToken(req.headers['x-ns-token'])) return send(res, 401, { ok: false });
    let body = '';
    req.on('data', c => { body += c; if (body.length > 2e6) req.destroy(); });
    req.on('end', async () => {
        let d = {};
        try { d = body ? JSON.parse(body) : {}; } catch (_) { return send(res, 400, { ok: false }); }
        const route = `${req.method} ${req.url.split('?')[0]}`;
        if (route === 'GET /status') return send(res, 200, { ok: true, ...st, waiting: queue.length });
        if (route === 'POST /drop') { // حذف رسايل من طابور الخدمة (اتمسحت من الطابور في البرنامج)
            const ids = new Set((d.ids || []).map(String));
            for (let i = queue.length - 1; i >= 0; i--) if (d.all || ids.has(String(queue[i].id))) { seen.delete(String(queue[i].id)); queue.splice(i, 1); }
            return send(res, 200, { ok: true, waiting: queue.length });
        }
        if (route === 'POST /restart') { restart(false); return send(res, 200, { ok: true }); }
        if (route === 'POST /logout') { restart(true); return send(res, 200, { ok: true }); }
        if (route === 'POST /jobs') {
            let n = 0;
            for (const j of Array.isArray(d.jobs) ? d.jobs.slice(0, 50) : []) {
                const key = String(j.id), prev = seen.get(key);
                if (!j.id || !j.message || prev === 'queued') continue;
                if (prev) { report(d.callback, { id: j.id, ...prev }); continue; } // اتبعتت قبل كده: نرجّع النتيجة بس
                seen.set(key, 'queued'); if (seen.size > 2000) seen.delete(seen.keys().next().value);
                queue.push({ ...j, callback: d.callback }); n++; lastCallback = d.callback || lastCallback;
            }
            pump();
            return send(res, 202, { ok: true, accepted: n, status: st.status });
        }
        send(res, 404, { ok: false });
    });
}).on('error', e => { log('listen error', e.message); process.exit(3); }).listen(PORT, '127.0.0.1', () => { log('bridge on', PORT); boot(); });

process.on('unhandledRejection', e => log('unhandled', e && e.message));
