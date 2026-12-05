<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>بيع | NextStore</title><script src="/js/nextstore-num.js?v={{ filemtime(public_path('js/nextstore-num.js')) }}"></script><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}">
<script src="/js/nextstore-search.js?v={{ filemtime(public_path('js/nextstore-search.js')) }}"></script><script src="/js/nextstore-scan.js?v={{ filemtime(public_path('js/nextstore-scan.js')) }}"></script><script src="/js/nextstore-bt-print.js?v={{ filemtime(public_path('js/nextstore-bt-print.js')) }}"></script></head>
<body class="lc cl sp">
<header class="lc-top sp-top">
    <a class="sp-back" href="/cloud" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <div class="cl-seg sp-mode" id="tabs"><button data-v="sale" class="on">فاتورة</button><button data-v="return">مرتجع</button></div>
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
// بيع ومرتجع من الموبايل: الطلب بيتسجل على السيرفر ← الفرع بيسجله بأسعاره باسم "الموقع" ← الرقم بيرجع، و"حفظ وطباعة" بيطبع على الطابعة الرئيسية في الفرع
const STORES = @json($stores), CAN_DISC = @json(in_array('discount', $u->perms, true)), tok = document.querySelector('meta[name=csrf-token]').content;
const $ = id => document.getElementById(id), n = v => (+v || 0).toLocaleString('en', { maximumFractionDigits: 3 }), m = v => (Math.round((+v || 0) * 100) / 100).toLocaleString('en');
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const ls = (k, v) => { try { return v === undefined ? JSON.parse(localStorage.getItem(k) || 'null') : localStorage.setItem(k, JSON.stringify(v)); } catch (e) { return null; } };
const QS = new URLSearchParams(location.search);
let store = +(QS.get('store') || ls('ns.sell.store') || 0), items = [], byId = new Map(), byCode = new Map(), custs = [], zones = [], mode = 'sale', cart = [], ret = null, rid = null, toastT, busy = false;
const O0 = { cust: null, pay: 'cash', delivery: false, zone: '', fee: 0, address: '', disc: 0, notes: '' };
let o = { ...O0 };
const isW = it => ['كيلو', 'لتر'].includes(it.u);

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

// ===== الفاتورة المفتوحة بتتحفظ على التليفون (لو الصفحة اتقفلت أو النت فصل ترجع زي ما هي) =====
const draftKey = () => 'ns.sell.draft.' + store;
const saveDraft = () => ls(draftKey(), cart.length ? { cart: cart.map(l => ({ ...l, it: undefined, i: l.it?.i })), o, rid } : null);
function restoreDraft() {
    const d = ls(draftKey()); if (!d) return;
    cart = (d.cart || []).map(l => ({ ...l, it: l.ext ? null : byId.get(String(l.i)) })).filter(l => l.ext || l.it);
    o = { ...O0, ...(d.o || {}) }; rid = d.rid || null;
}

// ===== الداتا: أصناف الفرع (والعبوات والباركودات الإضافية) والعملاء والمناطق =====
async function load() {
    $('list').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    const d = await api(`/cloud/api/sell/data?store=${store}`);
    byCode = new Map(); byId = new Map();
    items = d.items.map(it => { let su = []; try { su = JSON.parse(it.su || '[]') || []; } catch (e) {} it.packs = su.filter(p => p && p.barcode); it.k = (it.n + ' ' + (it.b || '')).toLowerCase(); byId.set(String(it.i), it); return it; });
    byScale = new Map(); items.forEach(it => { /^\d+$/.test(it.b || '') && !byScale.has(String(+it.b)) && byScale.set(String(+it.b), it); });
    items.forEach(it => { it.b && NSScanIndex(byCode, it.b, { it }); it.packs.forEach(p => NSScanIndex(byCode, p.barcode, { it, pk: +p.factor > 1 || +p.price > 0 ? p : null })); });
    custs = d.customers; zones = d.zones;
    $('off').textContent = d.online ? '' : 'الفرع غير متصل الآن، والطلب سيُسجَّل فور اتصاله';
    $('off').style.display = d.online ? 'none' : 'block';
    restoreDraft(); render();
}
// باركود الميزان: 2 + كود الصنف (6) + الجرامات (5) + رقم تحقق ← الصنف بوزنه
let byScale = new Map();
const lookup = c => byCode.get(NSScanKey(c)) || (/^2\d{12}$/.test(c) && byScale.get(String(+c.slice(1, 7))) && +c.slice(7, 12) > 0 ? { it: byScale.get(String(+c.slice(1, 7))), w: +c.slice(7, 12) / 1000 } : null);
const price = (it, pk) => pk ? (+pk.price > 0 ? +pk.price : +it.p * +pk.factor) : +it.p;
const totals = () => { const sub = cart.reduce((s, l) => s + (l.ext ? 0 : l.qty * l.price), 0), ext = cart.reduce((s, l) => s + (l.ext ? l.qty * l.price : 0), 0);
    return { sub, ext, total: Math.max(0, sub - (+o.disc || 0)) + ext + (o.delivery ? +o.fee || 0 : 0), count: cart.length }; };

// ===== السلة =====
function addItem(it, pk, qty) {
    const key = it.i + '|' + (pk ? pk.barcode : ''), l = cart.find(x => x.key === key);
    clearSearch();
    if (isW(it) && !pk && qty === undefined) return editLine(l || { key, it, pk, qty: '', price: price(it, pk), name: it.n, isNew: true });
    if (l) { l.qty += qty || 1; cart = [l, ...cart.filter(x => x !== l)]; } // الصنف اللي اتضاف آخر واحد فوق
    else cart.unshift({ key, it, pk, qty: qty || 1, price: price(it, pk), name: pk ? `${it.n} (${pk.name})` : it.n });
    beep(); render(key);
}
function editLine(l) {
    const w = l.it && isW(l.it) && !l.pk;
    sheet(`<form id="lf">${head(esc(l.name))}
        <label>${w ? 'الوزن (كيلو)' : 'الكمية'}<input id="lq" class="ct-qty" type="number" inputmode="decimal" min="0" step="${w ? 'any' : 1}" value="${l.qty}"></label>
        ${w ? `<label>أو المبلغ (ج.م)<input id="la" class="ct-qty" type="number" inputmode="decimal" min="0" step="any"></label>` : ''}
        <small class="num" id="lt" style="color:#64748b;text-align:center"></small>
        <button class="btn-g"><i class="fa-solid fa-check"></i> تم</button>${l.isNew ? '' : '<button type="button" class="btn-w" id="ldel" style="color:#b91c1c"><i class="fa-solid fa-trash"></i> حذف من الفاتورة</button>'}</form>`);
    const q = $('lq'), a = $('la'), t = () => $('lt').textContent = `${n(q.value)} × ${m(l.price)} = ${m(q.value * l.price)} ج.م`;
    q.oninput = t; if (a) a.oninput = () => { q.value = a.value ? +(a.value / l.price).toFixed(3) : ''; t(); }; t(); setTimeout(() => (w && !l.qty && a ? a : q).focus(), 30);
    $('lf').onsubmit = e => { e.preventDefault(); const v = +q.value; if (!(v > 0)) return toast('اكتب الكمية', 1);
        if (!w && l.it && !Number.isInteger(v)) return toast('الصنف بالقطعة: الكمية عدد صحيح', 1);
        if (l.isNew) cart.unshift({ ...l, qty: v, isNew: false }); else Object.assign(cart.find(x => x.key === l.key), { qty: v });
        closeSheet(); render(l.key); };
    $('ldel') && ($('ldel').onclick = () => { cart = cart.filter(x => x.key !== l.key); closeSheet(); render(); });
}
function step(key, d) {
    const l = cart.find(x => x.key === key); if (!l) return;
    if (l.it && isW(l.it) && !l.pk) return editLine({ ...l });
    l.qty = Math.max(0, l.qty + d);
    if (!l.qty) { cart = cart.filter(x => x !== l); toast('اتشال من الفاتورة'); }
    beep(); render();
}

// ===== البحث: النتايج فوق السلة من غير ما تمسحها =====
function matches(v) {
    if (!v) return [];
    const q = v.toLowerCase(), w = q.split(/\s+/), num = /^\d+$/.test(q);
    const hit = items.filter(it => num ? String(it.b || '').includes(q) || it.packs.some(p => String(p.barcode).includes(q)) : w.every(x => it.k.includes(x)));
    return NSSearch.sort(hit.slice(0, 400), v, it => ({ code: it.b, name: it.n })).slice(0, 30);
}
function drawHits() {
    const v = $('q').value.trim();
    if (mode !== 'sale' || !v) return $('hits').hidden = true;
    const hit = matches(v);
    $('hits').innerHTML = hit.map(it => `<div class="cl-row tap" data-a="${it.i}"><div><b>${esc(it.n)}</b><small class="num">${esc(it.b || '')}${isW(it) ? ' · بالكيلو' : ''}</small></div><span class="v">${m(it.p)}</span><i class="fa-solid fa-plus sp-add"></i></div>`).join('')
        || '<div class="lc-empty">لا يوجد صنف بهذا الاسم</div>';
    $('hits').hidden = false;
}
const clearSearch = () => { $('q').value = ''; $('hits').hidden = true; };
$('hits').onclick = e => { const a = e.target.closest('[data-a]'); if (a) addItem(byId.get(a.dataset.a)); };

// ===== العرض =====
function render(flash) {
    $('q').placeholder = mode === 'sale' ? 'اسم الصنف أو الباركود' : 'رقم الفاتورة أو امسح باركود الإيصال';
    if (mode === 'return') return renderReturn();
    const t = totals();
    $('list').innerHTML = cart.length ? cart.map(l => `<div class="sp-line ${l.key === flash ? 'flash' : ''}" data-l="${esc(l.key)}">
            <div class="sp-name" data-e><b>${esc(l.name)}</b><small class="num">${m(l.price)} × ${n(l.qty)}${l.ext ? ' · خوارج' : ''}</small></div>
            <div class="sp-step"><button data-s="1" aria-label="زيادة">+</button><span class="num" data-e>${n(l.qty)}</span><button data-s="-1" aria-label="نقص">−</button></div>
            <span class="v">${m(l.qty * l.price)}</span></div>`).join('')
        : '<div class="sp-empty"><i class="fa-solid fa-basket-shopping"></i><b>الفاتورة فاضية</b><small>امسح باركود بالكاميرا أو اكتب اسم الصنف</small></div>';
    const c = (k, ic, t, on) => `<button class="chip ${on ? 'on' : ''}" data-c="${k}"><i class="fa-solid fa-${ic}"></i> ${t}</button>`;
    $('chips').innerHTML = c('cust', 'user', o.cust ? esc(o.cust.n) + (o.pay === 'credit' ? ' · آجل' : '') : 'عميل نقدي', o.cust) + c('del', 'motorcycle', o.delivery ? 'توصيل ' + esc(o.zone) : 'استلام', o.delivery)
        + (CAN_DISC ? c('disc', 'percent', o.disc ? 'خصم ' + m(o.disc) : 'خصم', o.disc) : '') + c('ext', 'plus', 'خوارج') + c('note', 'note-sticky', o.notes ? 'ملاحظة ✓' : 'ملاحظة', o.notes)
        + (cart.length ? c('clear', 'trash', 'مسح الكل') : '');
    $('chips').hidden = false;
    $('foot').innerHTML = `<div><small><span class="num">${t.count}</span> صنف${o.delivery && o.fee ? ` · توصيل <span class="num">${m(o.fee)}</span>` : ''}</small><b class="num">${m(t.total)}</b></div>
        <button class="btn-w" id="save" ${cart.length ? '' : 'disabled'}><i class="fa-solid fa-floppy-disk"></i> حفظ</button>
        <button class="btn-g" id="savePr" ${cart.length ? '' : 'disabled'}><i class="fa-solid fa-print"></i> حفظ وطباعة</button>`;
    $('save').onclick = () => saveSale(false); $('savePr').onclick = () => saveSale(true);
    saveDraft();
    flash && $('list').querySelector('.flash')?.scrollIntoView({ block: 'nearest' });
}
$('list').onclick = e => {
    const l = e.target.closest('[data-l]'); if (!l || mode !== 'sale') return;
    const s = e.target.closest('[data-s]');
    if (s) return step(l.dataset.l, +s.dataset.s);
    if (e.target.closest('[data-e]')) editLine({ ...cart.find(x => x.key === l.dataset.l) });
};

// ===== الاختصارات =====
$('chips').onclick = e => {
    const b = e.target.closest('[data-c]'); if (!b) return;
    ({ cust: pickCustomer, del: delivery, disc: discount, ext: external, note: notes,
       clear: () => { if (confirm('مسح كل أصناف الفاتورة؟')) { cart = []; o = { ...O0 }; rid = null; render(); } } })[b.dataset.c]();
};
function external() {
    sheet(`<form id="ef">${head('خوارج (من خارج المخزن)')}<label>الاسم<input id="en" required maxlength="120"></label>
        <label>السعر<input id="ep" type="number" inputmode="decimal" min="0" step="any" required></label><label>الكمية<input id="eq" type="number" inputmode="decimal" min="0" step="any" value="1"></label>
        <button class="btn-g">إضافة</button></form>`);
    setTimeout(() => $('en').focus(), 30);
    $('ef').onsubmit = e => { e.preventDefault(); cart.unshift({ key: 'x' + Date.now(), ext: true, name: $('en').value.trim(), price: +$('ep').value, qty: +$('eq').value || 1 }); closeSheet(); render(); };
}
function pickCustomer() {
    sheet(`<div class="pt-sheet">${head('العميل')}<input id="cq" type="search" placeholder="الاسم أو التليفون" style="width:100%;margin:10px 0;height:44px">
        ${o.cust ? `<div class="cl-seg" id="pay" style="margin-bottom:10px"><button data-p="cash" class="${o.pay === 'cash' ? 'on' : ''}">نقدي</button><button data-p="credit" class="${o.pay === 'credit' ? 'on' : ''}">آجل على العميل</button></div>` : ''}
        <div class="pt" id="cl"></div></div>`);
    // جدول: العميل (والمنطقة) | التليفون | الرصيد (أخضر = لك عنده، أحمر = عليك له)
    const bal = c => !+c.bl ? '<span class="pt-bal z">—</span>' : `<span class="pt-bal ${c.bl > 0 ? 'his' : 'mine'}">${m(Math.abs(c.bl))}<small>${c.bl > 0 ? 'لك' : 'عليك'}</small></span>`;
    const draw = () => { const v = $('cq').value.trim(), hit = v ? NSSearch.sort(custs.filter(c => (c.n + ' ' + (c.ph || '')).includes(v)), v, c => ({ code: c.ph, name: c.n })) : custs.slice(0, 40);
        $('cl').innerHTML = '<div class="pt-h"><span>العميل</span><span>التليفون</span><span>الرصيد</span></div><div class="pt-r" data-c=""><b>عميل نقدي</b><span></span><span></span></div>'
            + hit.slice(0, 60).map(c => `<div class="pt-r ${o.cust && o.cust.i == c.i ? 'sel' : ''}" data-c="${c.i}"><b>${esc(c.n)}${c.z || c.ad ? `<small>${esc([c.z, c.ad].filter(Boolean).join(' · '))}</small>` : ''}</b><span class="num">${esc(c.ph || '—')}</span>${bal(c)}</div>`).join(''); };
    $('cq').oninput = draw; draw();
    $('pay') && ($('pay').onclick = e => { const p = e.target.closest('[data-p]'); if (!p) return; o.pay = p.dataset.p; $('pay').querySelectorAll('button').forEach(b => b.classList.toggle('on', b === p)); render(); });
    $('cl').onclick = e => { const r = e.target.closest('[data-c]'); if (!r) return; o.cust = custs.find(c => c.i == r.dataset.c) || null; if (!o.cust) o.pay = 'cash';
        // عنوان العميل ومنطقته بيتملوا لوحدهم (ويتعدلوا من "توصيل")
        const z = o.cust && zones.find(x => x.n === o.cust.z);
        Object.assign(o, { address: o.cust?.ad || '', zone: z ? z.n : (o.delivery ? o.zone : ''), fee: z && o.delivery ? +z.f : o.fee }); closeSheet(); render(); };
}
function delivery() {
    let zn = o.zone || (zones.find(x => x.n === o.cust?.z) || {}).n || '';
    sheet(`<form id="df">${head('الاستلام والتوصيل')}<div class="cl-seg" id="ful"><button type="button" data-f="0" class="${o.delivery ? '' : 'on'}">استلام من المحل</button><button type="button" data-f="1" class="${o.delivery ? 'on' : ''}">توصيل</button></div>
        <div id="dz" ${o.delivery ? '' : 'hidden'} style="display:grid;gap:10px"><small style="font-weight:800">المنطقة</small>
        <div class="sp-zones" id="zones">${zones.map(z => `<button type="button" class="chip ${z.n === zn ? 'on' : ''}" data-z="${esc(z.n)}" data-fee="${+z.f}">${esc(z.n)}<b class="num">${m(z.f)}</b></button>`).join('') || '<div class="lc-empty">مفيش مناطق توصيل في الفرع</div>'}</div></div>
        <label>العنوان${o.cust ? ' (عنوان العميل)' : ''}<textarea id="addr" rows="2">${esc(o.address || o.cust?.ad || '')}</textarea></label><button class="btn-g">تم</button></form>`);
    let del = o.delivery;
    $('ful').onclick = e => { const b = e.target.closest('[data-f]'); if (!b) return; del = b.dataset.f === '1'; $('ful').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); $('dz').hidden = !del; };
    $('zones').onclick = e => { const b = e.target.closest('[data-z]'); if (!b) return; zn = b.dataset.z; $('zones').querySelectorAll('[data-z]').forEach(x => x.classList.toggle('on', x === b)); };
    $('df').onsubmit = e => { e.preventDefault();
        if (del && !zn) return toast('اختر منطقة التوصيل', 1);
        const z = zones.find(x => x.n === zn);
        Object.assign(o, { delivery: del, zone: del ? zn : '', fee: del && z ? +z.f : 0, address: $('addr').value }); closeSheet(); render(); };
}
function discount() {
    sheet(`<form id="sf">${head('خصم على الفاتورة')}<label>المبلغ (ج.م)<input id="dv" class="ct-qty" type="number" inputmode="decimal" min="0" step="any" value="${o.disc || ''}"></label><button class="btn-g">تم</button></form>`);
    setTimeout(() => $('dv').select(), 30);
    $('sf').onsubmit = e => { e.preventDefault(); o.disc = Math.max(0, +$('dv').value || 0); closeSheet(); render(); };
}
function notes() {
    sheet(`<form id="nf">${head('ملاحظة')}<textarea id="nv" rows="3" maxlength="200">${esc(o.notes)}</textarea><button class="btn-g">تم</button></form>`);
    setTimeout(() => $('nv').focus(), 30);
    $('nf').onsubmit = e => { e.preventDefault(); o.notes = $('nv').value.trim(); closeSheet(); render(); };
}

// ===== الحفظ: الطلب بيتسجل على السيرفر ← الفرع بيسجله بأسعاره ← الرقم بيرجع هنا =====
// الحفظ: الطلب بيتسجل على السيرفر (مرة واحدة بنفس request_id) والسلة بتفضى على طول، والمتابعة في كارت صغير على الجنب
// (بيلف لحد ما الفرع يسجله ← ✔ بالرقم ويختفي لوحده؛ لو الفرع رفض بيفضل وفيه "رجوع للتعديل" يرجّع السلة زي ما كانت)
function trk(html, cls = '') {
    let st = $('trk'); if (!st) { st = document.createElement('div'); st.id = 'trk'; st.className = 'sp-trk'; document.body.appendChild(st); }
    const d = document.createElement('div'); d.className = 'sp-tk ' + cls; d.innerHTML = html; st.prepend(d);
    requestAnimationFrame(() => d.classList.add('in'));
    return d;
}
const trkSet = (d, html, cls, ms) => { d.className = 'sp-tk in ' + cls; d.innerHTML = html; if (ms) setTimeout(() => { d.classList.remove('in'); setTimeout(() => d.remove(), 400); }, ms); };
async function send(kind, payload, print, here) {
    if (busy) return; busy = true;
    rid ||= crypto.randomUUID(); saveDraft(); // نفس الرقم لو الشبكة فصلت وحاولت تاني = طلب واحد
    const snap = { cart, o: { ...o }, ret }, what = kind === 'sale' ? 'فاتورة' : 'مرتجع';
    let s;
    try { s = await api('/cloud/api/orders', { store, kind, request_id: rid, print: !!print, payload }); }
    catch (e) { busy = false; return toast('تعذر الإرسال: ' + e.message + ' (اضغط تاني، مش هيتكرر)', 1); }
    busy = false; rid = null; beep();
    kind === 'sale' ? (cart = [], o = { ...O0 }) : (ret = null);
    saveDraft(); render();
    const d = trk(`<i class="fa-solid fa-spinner fa-spin"></i><div><b>${what} بتتسجل في الفرع…</b><small>${print ? 'وهتتطبع على الطابعة الرئيسية' : 'تقدر تكمل شغلك'}</small></div>`);
    for (let i = 0; i < 200 && ['pending', 'sent', 'review'].includes(s.status); i++) {
        if (s.status === 'review') return trkSet(d, `<i class="fa-solid fa-user-clock"></i><div><b>${what} بانتظار موافقة المدير</b><small>هيتسجل في الفرع أول ما يوافق (تابعه في السجل)</small></div>`, 'wait', 5000);
        await new Promise(r => setTimeout(r, i < 20 ? 700 : 2500));
        s = await api(`/cloud/api/orders/${s.id}`).catch(() => s);
    }
    const r = s.result || {};
    if (s.status === 'done') {
        if (here) hereReceipt(snap, r).catch(e => toast('اتسجلت بس الطباعة ما نفعتش: ' + e.message, 1)); // طابعة الموبايل: بعد ما الفرع يسجلها بالرقم
        return trkSet(d, `<i class="fa-solid fa-circle-check"></i><div><b>${what} رقم <span class="num">${esc(r.number)}</span> اتسجلت</b><small class="num">الإجمالي ${m(r.total)}${print ? ' · اتبعتت للطابعة' : here ? ' · بتتطبع هنا' : ''}</small></div>`, 'ok', 3500);
    }
    if (['failed', 'rejected'].includes(s.status)) {
        beep(false);
        trkSet(d, `<i class="fa-solid fa-circle-xmark"></i><div><b>${s.status === 'rejected' ? 'المدير رفض ال' + what : 'الفرع رفض ال' + what}</b><small>${esc(r.message || '')}</small>
            <button class="btn-w sm" data-back>رجوع للتعديل</button></div><button class="sp-tkx" data-close>✕</button>`, 'err');
        d.onclick = e => { if (e.target.closest('[data-back]')) { ({ cart, ret } = snap); o = snap.o; setMode(kind); saveDraft(); render(); } if (e.target.closest('button')) d.remove(); };
        return;
    }
    trkSet(d, `<i class="fa-solid fa-clock"></i><div><b>${what} محفوظ وهيتسجل أول ما الفرع يتصل</b><small>تابعه في السجل</small></div>`, 'wait', 6000);
}
// "حفظ وطباعة": لو في طابعة موبايل مربوطة بيسألك تطبع هنا ولا في المحل
function saveSale(print) {
    if (o.delivery && !o.zone) return toast('اختر منطقة التوصيل', 1);
    if (print && NSBT.linked()) {
        sheet(`<div>${head('الطباعة فين؟')}<div style="display:grid;gap:10px;margin-top:10px"><button class="btn-g" data-pw="here"><i class="fa-solid fa-mobile-screen"></i> اطبع هنا (${esc(NSBT.name())})</button><button class="btn-w" data-pw="shop"><i class="fa-solid fa-store"></i> اطبع في المحل</button></div></div>`);
        $('sheetBody').onclick = e => { const b = e.target.closest('[data-pw]'); if (!b) return; $('sheetBody').onclick = null; closeSheet(); saleSend(b.dataset.pw !== 'here', b.dataset.pw === 'here'); };
        return;
    }
    saleSend(print, false);
}
async function hereReceipt(snap, r) {
    const t = snap.cart.reduce((s, l) => s + l.qty * l.price, 0);
    await NSBT.print({ shop: (STORES.find(x => x.id === store) || {}).name || '', title: 'فاتورة بيع', no: r.number, customer: snap.o.cust ? snap.o.cust.n : '',
        lines: snap.cart.map(l => ({ n: l.name, q: n(l.qty), p: m(l.price), t: m(l.qty * l.price) })), discount: snap.o.disc ? m(snap.o.disc) : 0, fee: snap.o.delivery && snap.o.fee ? m(snap.o.fee) : 0,
        total: m(r.total ?? t), due: snap.o.cust && snap.o.pay === 'credit' ? m(r.total ?? t) : 0, paid: 0 });
}
function saleSend(print, here) {
    send('sale', { customer: o.cust ? o.cust.i : null, payment: o.cust ? o.pay : 'cash', delivery: o.delivery, zone: o.zone, fee: o.fee, address: o.address, discount: o.disc || 0, notes: o.notes,
        lines: cart.map(l => l.ext ? { external: true, name: l.name, price: l.price, qty: l.qty } : { item: l.it.i, barcode: l.pk ? l.pk.barcode : null, qty: l.qty, name: l.name }) }, print, here);
}

// ===== المرتجع على فاتورة (برقمها أو باركود الإيصال) =====
async function openReturn(no) {
    setMode('return');
    try { ret = await api(`/cloud/api/sell/invoice?store=${store}&no=${encodeURIComponent(no)}`); ret.lines.forEach(l => l.q = 0); beep(); }
    catch (e) { ret = null; toast(e.message, 1); }
    clearSearch(); render();
}
// المرتجع: أصناف الفاتورة بتنزل زي السلة بكمياتها (الباقي بعد المرتجعات القديمة)؛ القطعة بـ − / + والكيلو تكتب الكمية في مكانها،
// و🗑 يرجّع السطر كله. اللي اتقلل أو اتشال بينزل تحت في "المرتجع"، و↩ يرجّعه. l.q = الكمية المرتجعة
const rMax = l => +l.qty - +l.ret, rKeep = l => +(rMax(l) - (l.q || 0)).toFixed(3), rW = l => ['كيلو', 'لتر'].includes(l.unit) || !Number.isInteger(+l.qty);
function renderReturn() {
    $('chips').hidden = !ret;
    if (!ret) { $('foot').innerHTML = ''; $('list').innerHTML = '<div class="sp-empty"><i class="fa-solid fa-receipt"></i><b>مرتجع على فاتورة</b><small>اكتب رقم الفاتورة واضغط بحث، أو امسح باركود الإيصال</small></div>'; return; }
    const open = ret.lines.filter(l => rMax(l) > 0), back = open.filter(l => l.q > 0), k = l => ret.lines.indexOf(l);
    $('list').innerHTML = `<div class="sp-line sp-rh"><div class="sp-name"><b>فاتورة <span class="num">#${esc(ret.no)}</span></b><small>${esc(ret.customer || 'عميل نقدي')} · <span class="num">${esc(ret.date)}</span></small></div><span class="v">${m(ret.total)}</span></div>`
        + (open.filter(l => rKeep(l) > 0).map(l => `<div class="sp-line"><div class="sp-name"><b>${esc(l.name)}</b><small class="num">${m(l.price)}${+l.ret ? ' · رجع قبل كده ' + n(l.ret) : ''}</small></div>
            ${rW(l) ? `<input class="sp-rq" type="number" inputmode="decimal" min="0" max="${rMax(l)}" step="any" data-w="${k(l)}" value="${rKeep(l)}">`
                : `<div class="sp-step"><button data-p="${k(l)}" aria-label="زيادة">+</button><span class="num">${n(rKeep(l))}</span><button data-m="${k(l)}" aria-label="نقص">−</button></div>`}
            <button class="sp-del" data-d="${k(l)}" aria-label="مرتجع السطر كله"><i class="fa-solid fa-trash-can"></i></button></div>`).join('') || '<div class="lc-empty">كل الأصناف في المرتجع</div>')
        + (back.length ? `<div class="sp-sec"><i class="fa-solid fa-rotate-left"></i> المرتجع (${back.length})</div>` + back.map(l => `<div class="sp-line sp-retl"><div class="sp-name"><b>${esc(l.name)}</b>
            <small class="num">${n(l.q)} × ${m(l.price)}</small></div><span class="v">${m(l.q * l.price)}</span><button class="sp-del" data-u="${k(l)}" aria-label="إلغاء"><i class="fa-solid fa-arrow-rotate-left"></i></button></div>`).join('') : '')
        + (open.length ? '' : '<div class="lc-empty">الفاتورة دي اترجعت كلها قبل كده</div>');
    $('chips').innerHTML = `<button class="chip" data-all><i class="fa-solid fa-angles-down"></i> نقل الكل للمرتجع</button>${back.length ? '<button class="chip" data-none>إلغاء المرتجع</button>' : ''}<button class="chip" data-other><i class="fa-solid fa-receipt"></i> فاتورة تانية</button>`;
    const t = back.reduce((s, l) => s + l.q * l.price, 0);
    $('foot').innerHTML = `<div><small>المرتجع</small><b class="num">${m(t)}</b></div><button class="btn-w" id="saveP" ${t > 0 ? '' : 'disabled'}><i class="fa-solid fa-print"></i> تسجيل وطباعة</button><button class="btn-g" id="save" ${t > 0 ? '' : 'disabled'}>تسجيل المرتجع</button>`;
    const go = print => send('return', { invoice: ret.no, lines: back.map(l => ({ line: l.id, qty: l.q })) }, print);
    $('save').onclick = () => go(false); $('saveP').onclick = () => go(true);
}
$('chips').addEventListener('click', e => {
    if (mode !== 'return' || !ret) return;
    if (e.target.closest('[data-all]')) ret.lines.forEach(l => l.q = rMax(l));
    else if (e.target.closest('[data-none]')) ret.lines.forEach(l => l.q = 0);
    else if (e.target.closest('[data-other]')) { ret = null; render(); return $('q').focus(); }
    else return;
    e.stopImmediatePropagation(); render();
}, true);
$('list').addEventListener('click', e => {
    const b = e.target.closest('[data-p],[data-m],[data-d],[data-u]'); if (!b || mode !== 'return') return;
    const l = ret.lines[b.dataset.p ?? b.dataset.m ?? b.dataset.d ?? b.dataset.u];
    l.q = 'p' in b.dataset ? Math.max(0, (l.q || 0) - 1) : 'm' in b.dataset ? Math.min(rMax(l), (l.q || 0) + 1) : 'd' in b.dataset ? rMax(l) : 0;
    render();
});
$('list').addEventListener('change', e => { const i = e.target.dataset.w; if (i === undefined) return; const l = ret.lines[i];
    l.q = +Math.min(rMax(l), Math.max(0, rMax(l) - (+e.target.value || 0))).toFixed(3); render(); });

// ===== البحث والكاميرا والتبويبات =====
let qT; $('q').oninput = () => { clearTimeout(qT); qT = setTimeout(drawHits, 90); };
$('q').onkeydown = e => {
    if (e.key !== 'Enter') return; e.preventDefault();
    const v = $('q').value.trim(); if (!v) return;
    if (mode === 'return') return openReturn(v.replace(/^99(\d{8})$/, (_, x) => String(+x)));
    const h = lookup(v); if (h) return addItem(h.it, h.pk, h.w);
    const hit = matches(v); hit.length === 1 ? addItem(hit[0]) : beep(false);
};
const dispatchNo = c => (c.match(/^99(\d{8})$/) || c.match(/^[dDي\]\[](\d+)$/) || [])[1]; // باركود/QR الطيار في الإيصال = رقم الفاتورة
// الكاميرا بتفضل مفتوحة والقراية بزرار "سكان" الأخضر تحت على اليمين (زي زناد السكانر): كل ضغطة = قراية واحدة (الخطوط أو الأرقام اللي تحتها)
const scan = NSScan({ video: $('video'), trigger: true, busy: () => $('sheet').classList.contains('on'),
    onMiss: () => { $('fire').classList.remove('on'); toast('مالقيتش باركود، قرّب الكاميرا شوية ودوس تاني', 1); },
    find: c => dispatchNo(c) ? { inv: String(+dispatchNo(c)) } : mode === 'sale' ? lookup(c) : null,
    onHit: h => { $('fire').classList.remove('on'); h.inv ? openReturn(h.inv) : addItem(h.it, h.pk, h.w); },
    onUnknown: c => { $('fire').classList.remove('on'); beep(false); toast('الباركود غير موجود: ' + c, 1); }, onError: t => toast(t, 1),
    onState: (on, pause) => { $('cam').classList.toggle('on', on || !!pause); $('fire').classList.toggle('show', on || !!pause); pause || $('scan').classList.toggle('on', on); } });
$('fire').onclick = () => { $('fire').classList.add('on'); scan.fire(); };
$('scan').onclick = () => scan.on ? scan.stop() : (clearSearch(), $('q').blur(), scan.start());
$('camx').onclick = () => scan.stop();
$('q').addEventListener('focus', () => scan.on && scan.stop()); // البحث بالإيد: الكاميرا بتقفل خالص (أخف على التليفون)
function setMode(v) { mode = v; $('tabs').querySelectorAll('button').forEach(x => x.classList.toggle('on', x.dataset.v === v)); }
$('tabs').onclick = e => { const b = e.target.closest('button'); if (!b) return; setMode(b.dataset.v); clearSearch(); render(); };
$('store').innerHTML = STORES.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join('');
if (!STORES.some(s => s.id === store)) store = STORES[0]?.id;
$('store').value = store; $('store').style.display = STORES.length > 1 ? '' : 'none';
$('store').onchange = () => { store = +$('store').value; ls('ns.sell.store', store); cart = []; o = { ...O0 }; ret = null; load(); };
STORES.length ? load().then(() => QS.get('ret') && openReturn(QS.get('ret'))).catch(e => $('list').innerHTML = `<div class="lc-empty">${esc(e.message)}</div>`) : $('list').innerHTML = '<div class="lc-empty">لا يوجد فرع متاح</div>';
</script>
<script src="/js/nextstore-dock.js?v={{ filemtime(public_path('js/nextstore-dock.js')) }}"></script>
</body></html>
