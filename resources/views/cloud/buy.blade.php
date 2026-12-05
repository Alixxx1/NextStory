<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>شراء | NextStore</title><script src="/js/nextstore-num.js?v={{ filemtime(public_path('js/nextstore-num.js')) }}"></script><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}">
<script src="/js/nextstore-search.js?v={{ filemtime(public_path('js/nextstore-search.js')) }}"></script><script src="/js/nextstore-scan.js?v={{ filemtime(public_path('js/nextstore-scan.js')) }}"></script></head>
<body class="lc cl sp">
<header class="lc-top sp-top">
    <a class="sp-back" href="/cloud" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <b style="flex:1;text-align:center;font-size:17px">فاتورة شراء</b>
    <select id="store" class="sl-store"></select>
</header>
<div class="ct-off" id="off"></div>
<div class="sp-search">
    <div class="cl-bar"><input type="search" id="q" placeholder="اسم الصنف أو الباركود" autocomplete="off" enterkeyhint="search"><button class="ct-scan" id="scan" aria-label="الكاميرا"><i class="fa-solid fa-barcode"></i></button></div>
    <div class="ct-cam sp-cam" id="cam"><video id="video" playsinline muted></video><button class="sp-camx" id="camx" aria-label="قفل الكاميرا">✕</button></div>
    <button class="sp-fire" id="fire" aria-label="سكان"><i class="fa-solid fa-barcode"></i><span>سكان</span></button>
    <div class="sp-hits" id="hits" hidden></div>
</div>
<main class="sp-cart" id="list"></main>
<div class="sp-dock" id="dock"><div class="sp-chips" id="chips"></div><div class="sl-foot sp-foot" id="foot"></div></div>
<div class="cl-sheet" id="sheet"><div id="sheetBody"></div></div>
<div class="cl-toast" id="toast"></div>
<script>
// شراء من الموبايل: المورد + الأصناف (باركود/بحث) + نقدي أو آجل ← الطلب بيتسجل على السيرفر ← الفرع بيسجله فاتورة مشتريات وبتتحسب على حساب المورد فوراً
const STORES = @json($stores), tok = document.querySelector('meta[name=csrf-token]').content, APPROVER = @json($approver);
const $ = id => document.getElementById(id), n = v => (+v || 0).toLocaleString('en', { maximumFractionDigits: 3 }), m = v => (Math.round((+v || 0) * 100) / 100).toLocaleString('en');
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const ls = (k, v) => { try { return v === undefined ? JSON.parse(localStorage.getItem(k) || 'null') : localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } };
const QS = new URLSearchParams(location.search);
let store = +(QS.get('store') || ls('ns.buy.store') || 0), items = [], byId = new Map(), byCode = new Map(), sups = [], cart = [], rid = null, toastT, busy = false;
const O0 = { sup: null, pay: 'credit', paid: 0, disc: 0, notes: '', paper: '' };
let o = { ...O0 };
const cashSup = s => /نقدي/.test(s.n || '');

function toast(t, err) { const e = $('toast'); e.textContent = t; e.className = 'cl-toast' + (err ? ' err' : ''); e.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => e.style.display = 'none', 2200); }
function beep(ok = true) { try { navigator.vibrate?.(ok ? 40 : [80, 60, 80]); } catch (e) {} }
async function api(url, body) {
    const r = await fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: JSON.stringify(body) } : { headers: { Accept: 'application/json' } });
    const d = await r.json().catch(() => ({}));
    if (r.status === 401 || r.status === 419) location.href = '/cloud';
    if (!r.ok) throw Object.assign(new Error(d.message || 'تعذر الاتصال'), { status: r.status });
    return d;
}
const sheet = html => { $('sheetBody').innerHTML = html; $('sheet').classList.add('on'); scan.on && scan.stop(true); };
const closeSheet = () => { document.activeElement?.blur(); $('sheet').classList.remove('on'); scan.on && scan.resume(); };
$('sheet').onclick = e => { if (e.target.id === 'sheet' || e.target.closest('[data-x]')) closeSheet(); };
const head = t => `<h3>${t}<button type="button" data-x aria-label="إغلاق">✕</button></h3>`;

// الفاتورة المفتوحة بتتحفظ على التليفون (لو الصفحة اتقفلت أو النت فصل ترجع زي ما هي)
const draftKey = () => 'ns.buy.draft.' + store;
const saveDraft = () => ls(draftKey(), cart.length || o.sup ? { cart: cart.map(l => ({ ...l, it: undefined, i: l.it.i })), o, rid } : null);
function restoreDraft() {
    const d = ls(draftKey()); if (!d) return;
    cart = (d.cart || []).map(l => ({ ...l, it: byId.get(String(l.i)) })).filter(l => l.it);
    o = { ...O0, ...(d.o || {}) }; rid = d.rid || null;
}

async function load() {
    $('list').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    const d = await api(`/cloud/api/sell/data?store=${store}`);
    byCode = new Map(); byId = new Map();
    items = d.items.map(it => { let su = []; try { su = JSON.parse(it.su || '[]') || []; } catch (e) {} it.packs = su.filter(p => p && +p.factor > 1); it.k = (it.n + ' ' + (it.b || '')).toLowerCase(); byId.set(String(it.i), it); return it; });
    items.forEach(it => { it.b && NSScanIndex(byCode, it.b, { it, f: 1 }); su(it).forEach(p => p.barcode && NSScanIndex(byCode, p.barcode, { it, f: +p.factor > 1 ? +p.factor : 1 })); });
    sups = d.suppliers || [];
    $('off').textContent = d.online ? '' : 'الفرع غير متصل الآن، والفاتورة ستُسجَّل فور اتصاله';
    $('off').style.display = d.online ? 'none' : 'block';
    restoreDraft(); render();
}
function su(it) { try { return JSON.parse(it.su || '[]') || []; } catch (e) { return []; } }
const lookup = c => byCode.get(NSScanKey(c)) || null;
const isW = it => ['كيلو', 'لتر'].includes(it.u);
const lineTotal = l => l.n * l.f * l.cost;
const totals = () => { const sub = cart.reduce((s, l) => s + lineTotal(l), 0); return { sub, total: Math.max(0, sub - (+o.disc || 0)), count: cart.length }; };

// ===== السلة =====
function addItem(it, f = 1) {
    clearSearch();
    const l = cart.find(x => x.i === it.i && x.f === f);
    if (l) { l.n += 1; cart = [l, ...cart.filter(x => x !== l)]; beep(); return render(l.key); }
    const line = { key: it.i + '|' + f + '|' + Date.now(), i: it.i, it, f, n: 1, cost: +(+it.c / 1 || 0), sell: +it.p || 0, name: it.n };
    editLine(line, true);
}
function editLine(l, isNew) {
    const unit = it => it.u || 'قطعة';
    const packs = l.it.packs;
    sheet(`<form id="lf">${head(esc(l.name))}
        ${packs.length ? `<label>الوحدة<select id="lu"><option value="1" ${l.f === 1 ? 'selected' : ''}>${esc(unit(l.it))}</option>${packs.map(p => `<option value="${+p.factor}" ${+p.factor === l.f ? 'selected' : ''}>${esc(p.name)} ×${+p.factor}</option>`).join('')}</select></label>` : ''}
        <label>الكمية<input id="ln" class="ct-qty" type="number" inputmode="decimal" min="0" step="any" value="${l.n}"></label>
        <label>سعر شراء القطعة<input id="lc" type="number" inputmode="decimal" min="0" step="any" value="${l.cost || ''}"></label>
        <label>الإجمالي<input id="lt" type="number" inputmode="decimal" min="0" step="any" value="${l.cost ? +(lineTotal(l)).toFixed(2) : ''}"></label>
        <label>سعر البيع<input id="ls" type="number" inputmode="decimal" min="0" step="any" value="${l.sell || ''}"></label>
        <small class="num" id="lp" style="color:#64748b;text-align:center"></small>
        <button class="btn-g"><i class="fa-solid fa-check"></i> تم</button>${isNew ? '' : '<button type="button" class="btn-w" id="ldel" style="color:#b91c1c"><i class="fa-solid fa-trash"></i> حذف من الفاتورة</button>'}</form>`);
    const U = () => +($('lu') ? $('lu').value : 1) || 1, N = () => +$('ln').value || 0, C = () => +$('lc').value || 0;
    const info = () => $('lp').textContent = U() > 1 ? `= ${n(N() * U())} ${unit(l.it)} · تكلفة الواحدة ${m(C())}` : '';
    $('lc').oninput = () => { $('lt').value = +(N() * U() * C()).toFixed(2) || ''; info(); };
    $('ln').oninput = () => { $('lt').value = +(N() * U() * C()).toFixed(2) || ''; info(); };
    $('lt').oninput = () => { const q = N() * U(); $('lc').value = q > 0 && $('lt').value ? +($('lt').value / q).toFixed(4) : ''; info(); };
    $('lu') && ($('lu').onchange = () => { $('lt').value = +(N() * U() * C()).toFixed(2) || ''; info(); });
    info(); setTimeout(() => $('ln').select(), 30);
    $('lf').onsubmit = e => { e.preventDefault();
        if (!(N() > 0)) return toast('اكتب الكمية', 1);
        if (!(C() >= 0) || $('lc').value === '') return toast('اكتب سعر الشراء', 1);
        Object.assign(l, { n: N(), f: U(), cost: C(), sell: +$('ls').value || 0 });
        if (isNew) cart.unshift(l);
        beep(); closeSheet(); render(l.key); };
    $('ldel') && ($('ldel').onclick = () => { cart = cart.filter(x => x.key !== l.key); closeSheet(); render(); });
}

// ===== البحث =====
function matches(v) {
    if (!v) return [];
    const q = v.toLowerCase(), w = q.split(/\s+/), num = /^\d+$/.test(q);
    const hit = items.filter(it => num ? String(it.b || '').includes(q) : w.every(x => it.k.includes(x)));
    return NSSearch.sort(hit.slice(0, 400), v, it => ({ code: it.b, name: it.n })).slice(0, 30);
}
function drawHits() {
    const v = $('q').value.trim(); if (!v) return $('hits').hidden = true;
    $('hits').innerHTML = matches(v).map(it => `<div class="cl-row tap" data-a="${it.i}"><div><b>${esc(it.n)}</b><small class="num">${esc(it.b || '')} · شراء ${m(it.c)} · بيع ${m(it.p)}</small></div><i class="fa-solid fa-plus sp-add"></i></div>`).join('') || '<div class="lc-empty">لا يوجد صنف بهذا الاسم</div>';
    $('hits').hidden = false;
}
const clearSearch = () => { $('q').value = ''; $('hits').hidden = true; };
$('hits').onclick = e => { const a = e.target.closest('[data-a]'); if (a) addItem(byId.get(a.dataset.a)); };

// ===== العرض =====
function render(flash) {
    const t = totals();
    $('list').innerHTML = cart.length ? cart.map(l => `<div class="sp-line ${l.key === flash ? 'flash' : ''}" data-l="${esc(l.key)}">
            <div class="sp-name" data-e><b>${esc(l.name)}</b><small class="num">${n(l.n)}${l.f > 1 ? ' ×' + n(l.f) : ''} × ${m(l.cost)} · بيع ${m(l.sell)}</small></div><span class="v">${m(lineTotal(l))}</span></div>`).join('')
        : '<div class="sp-empty"><i class="fa-solid fa-truck-ramp-box"></i><b>الفاتورة فاضية</b><small>اختار المورد، وبعدها امسح باركود بالكاميرا أو اكتب اسم الصنف</small></div>';
    const c = (k, ic, tx, on) => `<button class="chip ${on ? 'on' : ''}" data-c="${k}"><i class="fa-solid fa-${ic}"></i> ${tx}</button>`;
    const paidTxt = o.pay === 'credit' ? 'آجل' + (+o.paid ? ' · مدفوع ' + m(o.paid) : '') : 'نقدي';
    $('chips').innerHTML = c('sup', 'truck-field', o.sup ? esc(o.sup.n) : 'اختر المورد', o.sup) + c('pay', 'wallet', paidTxt, true) + c('disc', 'percent', o.disc ? 'خصم ' + m(o.disc) : 'خصم', o.disc)
        + c('paper', 'hashtag', o.paper ? 'فاتورة المورد ' + esc(o.paper) : 'رقم فاتورة المورد', o.paper) + c('note', 'note-sticky', o.notes ? 'ملاحظة ✓' : 'ملاحظة', o.notes) + (cart.length ? c('clear', 'trash', 'مسح الكل') : '');
    $('foot').innerHTML = `<div><small><span class="num">${t.count}</span> صنف${o.pay === 'credit' ? ` · يتضاف على المورد <span class="num">${m(Math.max(0, t.total - (+o.paid || 0)))}</span>` : ''}</small><b class="num">${m(t.total)}</b></div>
        <button class="btn-g" id="save" ${cart.length ? '' : 'disabled'} style="flex:1"><i class="fa-solid fa-floppy-disk"></i> ${APPROVER ? 'حفظ الفاتورة' : 'إرسال للمدير'}</button>`;
    $('save').onclick = saveBuy; saveDraft();
    flash && $('list').querySelector('.flash')?.scrollIntoView({ block: 'nearest' });
}
$('list').onclick = e => { const l = e.target.closest('[data-l]'); if (l) editLine(cart.find(x => x.key === l.dataset.l)); };
$('chips').onclick = e => { const b = e.target.closest('[data-c]'); if (!b) return;
    ({ sup: pickSup, pay: payment, disc: discount, paper: paper, note: notes, clear: () => { if (confirm('مسح كل أصناف الفاتورة؟')) { cart = []; o = { ...O0 }; rid = null; render(); } } })[b.dataset.c](); };

function pickSup() {
    sheet(`<div class="pt-sheet">${head('المورد')}<input id="sq" type="search" placeholder="الاسم أو التليفون" style="width:100%;margin:10px 0;height:44px"><div class="pt" id="sl"></div></div>`);
    // جدول: المورد | التليفون | الرصيد (أحمر = عليك له، أخضر = لك عنده)
    const bal = s => cashSup(s) || !+s.bl ? '<span class="pt-bal z">—</span>' : `<span class="pt-bal ${s.bl > 0 ? 'mine' : 'his'}">${m(Math.abs(s.bl))}<small>${s.bl > 0 ? 'عليك' : 'لك'}</small></span>`;
    const draw = () => { const v = $('sq').value.trim(), hit = v ? NSSearch.sort(sups.filter(s => (s.n + ' ' + (s.ph || '')).includes(v)), v, s => ({ code: s.ph, name: s.n })) : sups.slice(0, 60);
        $('sl').innerHTML = '<div class="pt-h"><span>المورد</span><span>التليفون</span><span>الرصيد</span></div>' + (hit.slice(0, 80).map(s => `<div class="pt-r ${o.sup && o.sup.i == s.i ? 'sel' : ''}" data-s="${s.i}"><b>${esc(s.n)}</b><span class="num">${esc(s.ph || '—')}</span>${bal(s)}</div>`).join('') || '<div class="lc-empty">لا يوجد مورد بهذا الاسم</div>'); };
    $('sq').oninput = draw; draw(); // من غير فوكس تلقائي: الكيبورد كان بيفتح ويغطي القايمة
    $('sl').onclick = e => { const r = e.target.closest('[data-s]'); if (!r) return; o.sup = sups.find(s => s.i == r.dataset.s); if (cashSup(o.sup)) { o.pay = 'cash'; o.paid = 0; } else if (o.pay === 'cash' && !cart.length) o.pay = 'credit'; closeSheet(); render(); };
}
function payment() {
    if (o.sup && cashSup(o.sup)) return toast('المورد النقدي بيتدفع كاش بس', 1);
    const t = totals().total;
    sheet(`<form id="pf">${head('الدفع')}<div class="cl-seg" id="pt"><button type="button" data-p="cash" class="${o.pay === 'cash' ? 'on' : ''}">نقدي (اتدفعت كلها)</button><button type="button" data-p="credit" class="${o.pay === 'credit' ? 'on' : ''}">آجل على المورد</button></div>
        <label id="pw" ${o.pay === 'credit' ? '' : 'hidden'}>المدفوع دلوقتي (اختياري)<input id="pv" class="ct-qty" type="number" inputmode="decimal" min="0" step="any" value="${o.paid || ''}"></label>
        <small style="color:#64748b;text-align:center">المدفوع بيتخصم من درج الفرع (على كاشيرك المربوط أو مدير الفرع)، والباقي بيتسجل على المورد.</small><button class="btn-g">تم</button></form>`);
    let p = o.pay;
    $('pt').onclick = e => { const b = e.target.closest('[data-p]'); if (!b) return; p = b.dataset.p; $('pt').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); $('pw').hidden = p !== 'credit'; };
    $('pf').onsubmit = e => { e.preventDefault(); Object.assign(o, { pay: p, paid: p === 'credit' ? Math.min(t || Infinity, Math.max(0, +$('pv').value || 0)) : 0 }); closeSheet(); render(); };
}
function discount() {
    sheet(`<form id="sf">${head('خصم على الفاتورة')}<label>المبلغ (ج.م)<input id="dv" class="ct-qty" type="number" inputmode="decimal" min="0" step="any" value="${o.disc || ''}"></label><button class="btn-g">تم</button></form>`);
    setTimeout(() => $('dv').select(), 30);
    $('sf').onsubmit = e => { e.preventDefault(); o.disc = Math.max(0, +$('dv').value || 0); closeSheet(); render(); };
}
function paper() {
    sheet(`<form id="nf">${head('رقم فاتورة المورد')}<input id="nv" inputmode="numeric" maxlength="20" value="${esc(o.paper)}"><button class="btn-g">تم</button></form>`);
    setTimeout(() => $('nv').focus(), 30);
    $('nf').onsubmit = e => { e.preventDefault(); o.paper = $('nv').value.replace(/\D/g, ''); closeSheet(); render(); };
}
function notes() {
    sheet(`<form id="nf">${head('ملاحظة')}<textarea id="nv" rows="3" maxlength="200">${esc(o.notes)}</textarea><button class="btn-g">تم</button></form>`);
    setTimeout(() => $('nv').focus(), 30);
    $('nf').onsubmit = e => { e.preventDefault(); o.notes = $('nv').value.trim(); closeSheet(); render(); };
}

// ===== الحفظ: الطلب بيتسجل على السيرفر (مرة واحدة بنفس request_id) والمتابعة في كارت صغير على الجنب =====
function trk(html, cls = '') {
    let st = $('trk'); if (!st) { st = document.createElement('div'); st.id = 'trk'; st.className = 'sp-trk'; document.body.appendChild(st); }
    const d = document.createElement('div'); d.className = 'sp-tk ' + cls; d.innerHTML = html; st.prepend(d);
    requestAnimationFrame(() => d.classList.add('in'));
    return d;
}
const trkSet = (d, html, cls, ms) => { d.className = 'sp-tk in ' + cls; d.innerHTML = html; if (ms) setTimeout(() => { d.classList.remove('in'); setTimeout(() => d.remove(), 400); }, ms); };
async function saveBuy() {
    if (busy) return;
    if (!o.sup) { toast('اختر المورد الأول', 1); return pickSup(); }
    if (!cart.length) return;
    busy = true; rid ||= crypto.randomUUID(); saveDraft();
    const snap = { cart, o: { ...o } }, t = totals();
    const payload = { supplier: o.sup.i, payment: o.pay, paid: o.pay === 'credit' ? Math.min(t.total, +o.paid || 0) : t.total, discount: o.disc || 0, notes: o.notes, paper: o.paper,
        lines: cart.map(l => ({ item: l.it.i, barcode: l.it.b || '', name: l.it.n, qty: +(l.n * l.f).toFixed(3), cost: l.cost, sell: l.sell })) };
    let s;
    try { s = await api('/cloud/api/orders', { store, kind: 'purchase', request_id: rid, print: false, payload }); }
    catch (e) { busy = false; return toast('تعذر الإرسال: ' + e.message + ' (اضغط تاني، مش هيتكرر)', 1); }
    busy = false; rid = null; beep(); cart = []; o = { ...O0 }; saveDraft(); render();
    const d = trk(`<i class="fa-solid fa-spinner fa-spin"></i><div><b>فاتورة الشراء بتتسجل في الفرع…</b><small>تقدر تكمل شغلك</small></div>`);
    for (let i = 0; i < 200 && ['pending', 'sent', 'review'].includes(s.status); i++) {
        if (s.status === 'review') return trkSet(d, `<i class="fa-solid fa-user-clock"></i><div><b>الفاتورة بانتظار موافقة المدير</b><small>هتتسجل في الفرع أول ما يوافق (تابعها في السجل)</small></div>`, 'wait', 5000);
        await new Promise(r => setTimeout(r, i < 20 ? 700 : 2500));
        s = await api(`/cloud/api/orders/${s.id}`).catch(() => s);
    }
    const r = s.result || {};
    if (s.status === 'done') return trkSet(d, `<i class="fa-solid fa-circle-check"></i><div><b>فاتورة شراء رقم <span class="num">${esc(r.number)}</span> اتسجلت</b><small class="num">الإجمالي ${m(r.total)} · اتحسبت على حساب المورد</small></div>`, 'ok', 4000);
    if (['failed', 'rejected'].includes(s.status)) {
        beep(false);
        trkSet(d, `<i class="fa-solid fa-circle-xmark"></i><div><b>${s.status === 'rejected' ? 'المدير رفض الفاتورة' : 'الفرع رفض الفاتورة'}</b><small>${esc(r.message || '')}</small>
            <button class="btn-w sm" data-back>رجوع للتعديل</button></div><button class="sp-tkx" data-close>✕</button>`, 'err');
        d.onclick = e => { if (e.target.closest('[data-back]')) { cart = snap.cart; o = snap.o; saveDraft(); render(); } if (e.target.closest('button')) d.remove(); };
        return;
    }
    trkSet(d, `<i class="fa-solid fa-clock"></i><div><b>الفاتورة محفوظة وهتتسجل أول ما الفرع يتصل</b><small>تابعها في السجل</small></div>`, 'wait', 6000);
}

// ===== البحث والكاميرا =====
let qT; $('q').oninput = () => { clearTimeout(qT); qT = setTimeout(drawHits, 90); };
$('q').onkeydown = e => {
    if (e.key !== 'Enter') return; e.preventDefault();
    const v = $('q').value.trim(); if (!v) return;
    const h = lookup(v); if (h) return addItem(h.it, h.f);
    const hit = matches(v); hit.length === 1 ? addItem(hit[0]) : beep(false);
};
const scan = NSScan({ video: $('video'), trigger: true, busy: () => $('sheet').classList.contains('on'),
    onMiss: () => { $('fire').classList.remove('on'); toast('مالقيتش باركود، قرّب الكاميرا شوية ودوس تاني', 1); },
    find: c => lookup(c), onHit: h => { $('fire').classList.remove('on'); addItem(h.it, h.f); },
    onUnknown: c => { $('fire').classList.remove('on'); beep(false); toast('الباركود غير موجود: ' + c, 1); }, onError: t => toast(t, 1),
    onState: (on, pause) => { $('cam').classList.toggle('on', on || !!pause); $('fire').classList.toggle('show', on || !!pause); pause || $('scan').classList.toggle('on', on); } });
$('fire').onclick = () => { $('fire').classList.add('on'); scan.fire(); };
$('scan').onclick = () => scan.on ? scan.stop() : (clearSearch(), $('q').blur(), scan.start());
$('camx').onclick = () => scan.stop();
$('q').addEventListener('focus', () => scan.on && scan.stop());
$('store').innerHTML = STORES.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
if (!STORES.some(s => s.id === store)) store = STORES[0]?.id;
$('store').value = store; $('store').style.display = STORES.length > 1 ? '' : 'none';
$('store').onchange = () => { store = +$('store').value; ls('ns.buy.store', store); cart = []; o = { ...O0 }; load(); };
STORES.length ? load().catch(e => $('list').innerHTML = `<div class="lc-empty">${esc(e.message)}</div>`) : $('list').innerHTML = '<div class="lc-empty">لا يوجد فرع متاح</div>';
</script>
<script src="/js/nextstore-dock.js?v={{ filemtime(public_path('js/nextstore-dock.js')) }}"></script>
</body></html>
