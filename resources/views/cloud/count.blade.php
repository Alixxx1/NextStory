<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>{{ $c->name }} | جرد</title><script src="/js/nextstore-num.js?v={{ filemtime(public_path('js/nextstore-num.js')) }}"></script><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}">
<script src="/js/nextstore-search.js?v={{ filemtime(public_path('js/nextstore-search.js')) }}"></script><script src="/js/nextstore-scan.js?v={{ filemtime(public_path('js/nextstore-scan.js')) }}"></script><script src="/vendor/jsbarcode/JsBarcode.all.min.js"></script></head>
<body class="lc cl ct">
<header class="lc-top">
    <a class="lc-brand" href="/cloud"><i class="fa-solid fa-arrow-right"></i><div>{{ $c->name }}<small>{{ $branch->branch_name ?? $branch->name ?? '' }} · {{ $u->name }}</small></div></a>
    <b class="num" id="prog" style="margin-inline-start:auto;font-size:15px"></b>
</header>
<div class="ct-off" id="off"></div>
<div class="ct-head">
    <div class="ct-prog"><i id="bar"></i></div>
    <div class="cl-bar"><input type="search" id="q" placeholder="اسم الصنف أو الباركود" autocomplete="off" enterkeyhint="search"><button class="ct-scan" id="scan" aria-label="مسح بالكاميرا"><i class="fa-solid fa-barcode"></i></button></div>
    <div class="ct-cam" id="cam"><video id="video" playsinline muted></video></div>
    <button class="sp-fire" id="fire" aria-label="سكان"><i class="fa-solid fa-barcode"></i><span>سكان</span></button>
    <div class="cl-seg" id="seg"><button data-v="todo" class="on">الجرد <b class="num" id="nTodo"></b></button><button data-v="done">تم عدّه <b class="num" id="nDone"></b></button><button data-v="miss">لم يُعدّ <b class="num" id="nMiss"></b></button></div>
</div>
<div class="ct-list"><div class="cl-list" id="list"></div></div>
<div class="cl-sheet" id="sheet"><div id="sheetBody"></div></div>
<div class="cl-toast" id="toast"></div>
<script>
const ID = {{ $c->id }}, tok = document.querySelector('meta[name=csrf-token]').content, QKEY = 'ns.count.q.' + ID;
const $ = id => document.getElementById(id), n = v => (+v || 0).toLocaleString('en', { maximumFractionDigits: 3 });
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
let rows = [], byId = new Map(), byCode = new Map(), units = {}, show = false, open = true, waiting = false, since = '', view = 'todo', cur = null, toastT, lockT;

function toast(m, err) { const t = $('toast'); t.textContent = m; t.className = 'cl-toast' + (err ? ' err' : ''); t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => t.style.display = 'none', 2200); }
function beep(ok = true) {
    try { navigator.vibrate?.(ok ? 60 : [80, 60, 80]); } catch (e) {}
    try { const a = new (window.AudioContext || window.webkitAudioContext)(), o = a.createOscillator(); o.frequency.value = ok ? 1250 : 300; o.connect(a.destination); o.start(); o.stop(a.currentTime + 0.09); setTimeout(() => a.close(), 300); } catch (e) {}
}
async function api(url, body) {
    const r = await fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: JSON.stringify(body) } : { headers: { Accept: 'application/json' } });
    if (r.status === 401) location.href = '/cloud';
    const j = await r.json().catch(() => ({}));
    if (!r.ok) { const e = new Error(j.message || 'حدث خطأ'); e.status = r.status; e.data = j; throw e; }
    return j;
}

// ===== التحميل: كل الأصناف مرة واحدة، والبحث والسكان على التليفون =====
// باركود الميزان (2 + كود الصنف 6 + الجرامات 5 + تحقق): في الجرد بيجيب الصنف بس، والوزن اللي فيه بيتتجاهل (الكمية بتتعدّ بإيدك)
const byScale = new Map();
const lookup = c => { c = NSScanKey(c); const s = /^2\d{12}$/.test(c) && byScale.get(String(+c.slice(1, 7))); return byCode.get(c) || (s ? { r: s, f: 1 } : null); };
function index() {
    byId.clear(); byCode.clear(); byScale.clear();
    for (const r of rows) {
        byId.set(r.i, r);
        /^\d+$/.test(r.b || '') && !byScale.has(String(+r.b)) && byScale.set(String(+r.b), r);
        if (r.b) NSScanIndex(byCode, r.b, { r, f: 1 });
        for (const p of r.p || []) if (p.b) NSScanIndex(byCode, p.b, { r, f: p.f });
    }
}
function merge(list) {
    for (const x of list) { const r = byId.get(x.i); if (r && !(r.pending)) Object.assign(r, x); }
}
async function load() {
    const d = await api(`/cloud/api/counts/${ID}/items`);
    rows = d.rows; units = d.units || {}; show = d.show; since = d.now; open = d.status === 'open'; waiting = !!d.waiting;
    index(); applyQueue(); render(); status();
}

// ===== القائمة =====
const norm = s => NSSearch.norm(s);
function matches(qs) {
    if (!qs) return null;
    const q = norm(qs), words = q.split(' ');
    const hit = rows.filter(r => /^\d+$/.test(q) ? String(r.b || '').includes(q) || (r.p || []).some(p => String(p.b).includes(q)) : words.every(w => norm(r.n).includes(w)));
    return NSSearch.sort(hit, qs, r => ({ code: r.b, name: r.n }));
}
function render() {
    const todo = rows.filter(r => r.c === null && !r.lk), done = rows.filter(r => r.c !== null);
    $('nTodo').textContent = todo.length; $('nDone').textContent = done.length; $('nMiss').textContent = rows.filter(r => r.c === null).length;
    if (view === 'miss') return renderMiss();
    $('prog').textContent = `${done.length}/${rows.length}`; $('bar').style.width = (rows.length ? done.length / rows.length * 100 : 0) + '%';
    const m = matches($('q').value.trim());
    let list = m ? m.filter(r => view === 'done' ? r.c !== null : !r.lk || r.c !== null) : (view === 'done' ? done.sort((a, b) => String(b.at).localeCompare(String(a.at))) : todo);
    const total = list.length; list = list.slice(0, 80);
    $('list').innerHTML = list.map(r => `<div class="cl-row tap" data-i="${r.i}"><div><b>${esc(r.n)}</b><small>${r.b ? '<span class="num">' + esc(r.b) + '</span>' : ''}${r.c !== null ? ' · ' + esc(r.by || '') : ''}${r.lk ? ' · <span class="txt-r">مفتوح عند مستخدم آخر</span>' : ''}</small></div>
        ${r.c !== null ? `<span class="v g">${n(r.c)}${r.pending ? ' <i class="fa-solid fa-cloud-arrow-up" style="color:#b45309;font-size:13px"></i>' : ''}</span>` : show && r.e !== null ? `<span class="v" style="color:#94a3b8">${n(r.e)}</span>` : ''}</div>`).join('')
        + (total > 80 ? `<div class="lc-empty">يظهر 80 من ${total}، اكتب جزءاً من الاسم أو امسح الباركود</div>` : '')
        || `<div class="lc-empty">${m ? 'لا يوجد صنف بهذا الاسم' : view === 'done' ? 'لم يتم عدّ أي صنف بعد' : 'تم عدّ كل الأصناف ✔'}</div>`;
}
// "لم يُعدّ": الأصناف اللي محدش عدّها (غالباً مش موجودة في المحل): صفر لكل صنف، أو صفّر الكل بتأكيد
function renderMiss() {
    const q = $('q').value.trim(), m = matches(q), list = (m || rows).filter(r => r.c === null), shown = list.slice(0, 150);
    $('list').innerHTML = (list.length ? `<button class="btn-w sp-zall" id="zall" style="width:100%;color:#b91c1c;margin-bottom:8px"><i class="fa-solid fa-circle-minus"></i> صفّر كل اللي لم يُعدّ (<span class="num">${list.length}</span>)</button>` : '')
        + shown.map(r => `<div class="cl-row" data-i="${r.i}"><div><b>${esc(r.n)}</b><small>${r.b ? '<span class="num">' + esc(r.b) + '</span>' : ''}${show && r.e !== null ? ' · المسجل <span class="num">' + n(r.e) + '</span>' : ''}${r.lk ? ' · <span class="txt-r">مفتوح عند مستخدم آخر</span>' : ''}</small></div>
            ${r.lk ? '' : `<button class="btn-w sm" data-z="${r.i}">صفر</button>`}</div>`).join('')
        + (list.length > 150 ? `<div class="lc-empty">يظهر 150 من ${list.length}، ابحث بالاسم</div>` : '') || '<div class="lc-empty">كل الأصناف اتعدّت ✔</div>';
}
$('list').addEventListener('click', async e => {
    if (view !== 'miss') return;
    const z = e.target.closest('[data-z]');
    if (z) { e.stopPropagation(); const r = byId.get(+z.dataset.z); return r && save(r, 0, true).then(render); }
    if (!e.target.closest('#zall')) return;
    const left = rows.filter(r => r.c === null).length;
    if (!confirm(`تصفير ${left} صنف لم يُعدّ؟
كل صنف منهم هيتسجل إن الموجود صفر وقت اعتماد الجرد.`) || !confirm('متأكد؟ العملية دي هتصفّر كل الأصناف اللي ما اتعدّتش.')) return;
    try { const d = await api(`/cloud/api/counts/${ID}/zero-rest`, {}); (d.rows || []).forEach(x => { const r = byId.get(x.i); r && Object.assign(r, x, { pending: false }); }); toast(`اتصفّر ${d.count} صنف ✔`); render(); }
    catch (x) { toast(x.message, 1); }
}, true);
$('seg').onclick = e => { const b = e.target.closest('button'); if (!b) return; view = b.dataset.v; $('seg').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); render(); };
let qT; $('q').oninput = () => { clearTimeout(qT); qT = setTimeout(render, 120); };
$('q').onkeydown = e => { // قارئ باركود بلوتوث/USB أو Enter بعد كتابة الباركود
    if (e.key !== 'Enter') return; e.preventDefault();
    const v = $('q').value.trim(), hit = lookup(v);
    if (hit) { $('q').value = ''; render(); openItem(hit.r, hit.f); } else { const m = matches(v); m && m.length === 1 ? openItem(m[0]) : beep(false); }
};
$('list').onclick = e => { const r = e.target.closest('[data-i]'); if (r) openItem(byId.get(+r.dataset.i)); };

// ===== نافذة العدّ =====
async function openItem(r, packFactor = 1) {
    if (!r || cur) return;
    if (!open) return toast('تم إغلاق هذا الجرد', 1);
    if (waiting) return toast('في انتظار قفل البيع في الفرع، سيبدأ العدّ فور التأكيد', 1);
    if (r.lk) return toast('مستخدم آخر يعدّ هذا الصنف الآن', 1);
    cur = r;
    try { await api(`/cloud/api/counts/${ID}/lock`, { item: r.i }); }
    catch (x) { if (x.status === 409) { cur = null; r.lk = true; render(); beep(false); return toast(x.message, 1); } } // من غير نت: يكمل والحفظ يستنى
    beep(); stopCam(true);
    const packs = (r.p || []).filter(p => p.f > 1), unit = units[r.i] || '';
    $('sheetBody').innerHTML = `<form id="cf" class="ct-item"><h3 style="justify-content:flex-end;margin-bottom:-6px"><button type="button" data-x aria-label="إغلاق">✕</button></h3>
        <b>${esc(r.n)}</b>${r.b ? '<svg id="bc"></svg>' : ''}
        ${show || r.c !== null ? `<div class="ct-exp">${show ? `<div><span>المسجل</span><b>${n(r.e)}</b></div>` : ''}${r.c !== null ? `<div><span>عُدّ من قبل (${esc(r.by || '')})</span><b>${n(r.c)}</b></div>` : ''}</div>` : ''}
        ${(r.h || []).length ? `<div class="ct-hist">${r.h.map(h => `${esc(h.by)} <span class="num">${esc(String(h.at).slice(11))}</span>: ${h.from === null ? '' : n(h.from) + ' ← '}<b class="num">${n(h.to)}</b>`).join('<br>')}</div>` : ''}
        ${packs.length ? `<div class="ct-packs">${packs.map((p, k) => `<label>${esc(p.n || 'عبوة')} (×${n(p.f)})<input type="number" inputmode="numeric" min="0" step="1" data-f="${p.f}" value="${packFactor === p.f ? 1 : ''}" class="pk"></label>`).join('')}
            <label>قطع${unit ? ' (' + esc(unit) + ')' : ''}<input type="number" inputmode="decimal" min="0" step="any" data-f="1" class="pk"></label></div>` : ''}
        <label style="text-align:start">${packs.length ? 'الإجمالي بالوحدة' : 'العدد الموجود فعلاً' + (unit ? ' (' + esc(unit) + ')' : '')}<input id="qty" class="ct-qty" type="number" inputmode="decimal" min="0" max="1000000" step="any" required ${packs.length ? 'readonly' : ''}></label>
        <button class="btn-g" style="height:54px;font-size:18px"><i class="fa-solid fa-check"></i> تم</button></form>`;
    $('sheet').classList.add('on');
    if (r.b) try { JsBarcode('#bc', r.b, { height: 38, width: 1.6, fontSize: 13, margin: 0, displayValue: true }); } catch (e) { $('bc')?.remove(); }
    const qty = $('qty'), pks = [...document.querySelectorAll('.pk')];
    const sum = () => { qty.value = pks.some(i => i.value !== '') ? +pks.reduce((s, i) => s + (+i.value || 0) * +i.dataset.f, 0).toFixed(3) : ''; };
    pks.forEach(i => i.oninput = sum); sum();
    $('sheetBody').querySelector('[data-x]').onclick = () => closeItem(true);
    $('cf').onsubmit = e => { e.preventDefault(); save(r, qty.value); };
    setTimeout(() => (pks[0] || qty).focus(), 60);
    lockT = setInterval(() => api(`/cloud/api/counts/${ID}/lock`, { item: r.i }).catch(() => {}), 60000);
}
function closeItem(release) {
    clearInterval(lockT);
    if (release && cur) api(`/cloud/api/counts/${ID}/lock`, { item: cur.i, release: true }).catch(() => {});
    cur = null; $('sheet').classList.remove('on'); render();
    if (scan.on || camBack) { camBack = false; if ($('q').value) { $('q').value = ''; render(); } scan.resume(); } else setTimeout(() => $('q').focus(), 50);
}
$('sheet').onclick = e => { if (e.target.id === 'sheet') closeItem(true); };

async function save(r, val, force = false) {
    if (val === '' || isNaN(+val) || +val < 0) return toast('اكتب العدد', 1);
    const counted = +(+val).toFixed(3), btn = $('cf')?.querySelector('.btn-g');
    if (btn) btn.disabled = true;
    try {
        const d = await api(`/cloud/api/counts/${ID}/save`, { item: r.i, counted, force });
        Object.assign(r, d.row, { pending: false }); toast('تم الحفظ ✔'); closeItem(false);
    } catch (x) {
        if (btn) btn.disabled = false;
        if (x.data?.confirm) { if (confirm(x.message + '\n\nالعدد: ' + counted)) return save(r, val, true); return; }
        if (x.status) return toast(x.message, 1);
        queue(r, counted, force); toast('لا يوجد إنترنت، حُفظ العدد على الهاتف وسيُرسل تلقائياً'); closeItem(false); // من غير نت
    }
}

// ===== طابور الحفظ من غير نت (بيتبعت لوحده أول ما النت يرجع) =====
const readQ = () => { try { return JSON.parse(localStorage.getItem(QKEY) || '{}'); } catch (e) { return {}; } };
const writeQ = q => { try { localStorage.setItem(QKEY, JSON.stringify(q)); } catch (e) {} };
function queue(r, counted, force) { const q = readQ(); q[r.i] = { counted, force }; writeQ(q); Object.assign(r, { c: counted, by: 'أنا (في انتظار الإنترنت)', at: new Date().toISOString(), pending: true }); }
function applyQueue() { for (const [i, v] of Object.entries(readQ())) { const r = byId.get(+i); if (r) Object.assign(r, { c: v.counted, by: 'أنا (في انتظار الإنترنت)', pending: true }); } }
async function flush() {
    const q = readQ(), ids = Object.keys(q);
    for (const i of ids) {
        try { const d = await api(`/cloud/api/counts/${ID}/save`, { item: +i, counted: q[i].counted, force: true }); const r = byId.get(+i); r && Object.assign(r, d.row, { pending: false }); delete q[i]; }
        catch (x) { if (!x.status) break; delete q[i]; toast(x.message, 1); } // اترفض (الجرد اتقفل مثلاً) ← يتشال
    }
    writeQ(q); status();
}
function status() {
    const p = Object.keys(readQ()).length;
    $('off').className = 'ct-off' + (!open || waiting || p || !navigator.onLine ? ' on' : '');
    $('off').textContent = !open ? 'أغلق المدير هذا الجرد، لا يمكن التعديل' : waiting ? 'في انتظار قفل البيع في أجهزة الفرع (يجب أن تكون متصلة بالإنترنت)… سيبدأ العدّ تلقائياً' : p ? `${p} صنف في انتظار الإنترنت للإرسال` : 'لا يوجد اتصال بالإنترنت';
}
window.addEventListener('online', () => { flush(); status(); });
window.addEventListener('offline', status);

// ===== التحديث من الباقيين (كل 4 ثواني): العدّ والأقفال =====
async function poll() {
    if (!document.hidden) try {
        const d = await api(`/cloud/api/counts/${ID}/changes?since=` + encodeURIComponent(since));
        since = d.now; merge(d.rows); waiting = !!d.waiting;
        if (d.status !== 'open' && open) { open = false; if (cur) closeItem(false); }
        if (Object.keys(readQ()).length) await flush();
        if (!cur) render(); status();
    } catch (e) { status(); }
    setTimeout(poll, 4000);
}

// ===== الكاميرا: مفتوحة على طول، أول ما تشوف باركود تفتح الصنف (القارئ المشترك public/js/nextstore-scan.js) =====
// زي البيع: أول قراية لوحدها بعد فتح الكاميرا، وبعدها بزرار "سكان" الأخضر (خطوط أو أرقام، والمقلوب كمان)
const scan = NSScan({ video: $('video'), trigger: true, find: c => lookup(c), busy: () => !!cur, onHit: h => { $('fire').classList.remove('on'); openItem(h.r, h.f); },
    onUnknown: c => { $('fire').classList.remove('on'); beep(false); toast('الباركود غير موجود: ' + c, 1); }, onError: m => toast(m, 1),
    onMiss: () => { $('fire').classList.remove('on'); toast('مالقيتش باركود، قرّب الكاميرا ودوس تاني', 1); },
    onState: (on, pause) => { $('cam').classList.toggle('on', on); $('fire').classList.toggle('show', on); pause || $('scan').classList.toggle('on', on); } });
$('fire').onclick = () => { $('fire').classList.add('on'); scan.fire(); };
const startCam = () => scan.start(), stopCam = pause => scan.stop(pause);
$('scan').onclick = () => scan.on ? stopCam() : startCam();
// البحث بالإيد: الكاميرا بتقفل خالص (من غير ما تسحب من الموبايل وانت بتكتب)، وبترجع لما تخلص البحث أو تقفل الصنف
let camBack = false;
$('q').addEventListener('focus', () => { if (scan.on) { camBack = true; stopCam(); } });
$('q').addEventListener('blur', () => setTimeout(() => { if (camBack && !cur && !$('q').value.trim()) { camBack = false; startCam(); } }, 200));
$('q').addEventListener('search', () => { if (!$('q').value && camBack && !cur) { camBack = false; $('q').blur(); startCam(); } });

load().then(() => { flush(); poll(); }).catch(e => { $('list').innerHTML = `<div class="lc-empty">${esc(e.message)}</div>`; });
</script>
</body></html>
