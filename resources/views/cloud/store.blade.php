<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>المتجر الإلكتروني | NextStore</title><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    .ws-tabs { display: flex; gap: 4px; background: #fff; border-bottom: 1px solid var(--line); position: sticky; top: 56px; z-index: 15; padding: 0 10px; overflow-x: auto; }
    .ws-tabs button { border: 0; background: none; font: inherit; font-weight: 800; font-size: 14px; color: var(--muted); padding: 12px 12px 10px; border-bottom: 3px solid transparent; white-space: nowrap; cursor: pointer; }
    .ws-tabs button.on { color: var(--green); border-bottom-color: var(--green); }
    .ws-warn { margin: 10px 0; padding: 10px 14px; border-radius: 8px; background: #fef3c7; color: #92400e; font-weight: 800; font-size: 14px; }
    .ws-cats { display: grid; gap: 8px; margin-top: 10px; } .ws-cat { display: flex; align-items: center; gap: 10px; background: #fff; border: 1px solid var(--line); border-radius: 10px; padding: 8px; }
    .ws-cat.miss { border-color: #f59e0b; background: #fffbeb; } .ws-cat .im { width: 64px; height: 52px; flex: none; border: 1px dashed var(--line); border-radius: 8px; background: #f8fafc; padding: 0; overflow: hidden; display: grid; place-items: center; cursor: pointer; }
    .ws-cat .im img { width: 100%; height: 100%; object-fit: cover; } .ws-cat .im span { font-size: 12px; font-weight: 800; color: #b45309; }
    .ws-cat .nm { flex: 1; min-width: 0; text-align: start; border: 0; background: none; font: inherit; cursor: pointer; } .ws-cat .nm b { display: block; } .ws-cat .nm small { color: var(--muted); font-weight: 700; } .ws-cat.miss .nm small { color: #b45309; }
    .ws-cat .btn-w { height: 34px; flex: none; }
    .ws-ch { display: flex; align-items: center; gap: 10px; margin: 12px 0 4px; } .ws-ch b { font-size: 17px; } .ws-ch small { color: var(--muted); font-weight: 700; }
    .ws-it .r { display: grid; grid-template-columns: 40px minmax(0, 1fr) 150px 96px 22px; align-items: center; gap: 8px; background: #fff; border-bottom: 1px solid #f1f5f9; padding: 6px 8px; }
    .ws-it img, .ws-it .ph { width: 40px; height: 40px; object-fit: contain; border-radius: 6px; background: #f8fafc; } .ws-it .n { font-weight: 700; font-size: 14px; overflow-wrap: anywhere; } .ws-it .n small { display: block; color: var(--muted); font: 12px Arial; }
    .ws-it input, .ws-it select { height: 36px; border: 1px solid var(--line); border-radius: 6px; padding: 0 8px; font: inherit; font-size: 16px; min-width: 0; background: #fff; }
    .ws-it .r { transition: opacity .3s, transform .3s; } .ws-it .r.gone { opacity: 0; transform: translateX(-24px); }
    .ws-ask { position: fixed; inset: 0; z-index: 50; background: rgba(15,23,42,.45); display: grid; place-items: center; padding: 16px; }
    .ws-ask .bx { background: #fff; border-radius: 8px; padding: 16px; width: min(420px, 100%); display: grid; gap: 10px; } .ws-ask small { color: var(--muted); }
    .ws-ask .im { display: flex; align-items: center; gap: 10px; } .ws-ask .im img, .ws-ask .im span { width: 72px; height: 72px; object-fit: cover; border-radius: 6px; border: 1px solid var(--line); display: grid; place-items: center; color: var(--muted); font-size: 12px; }
    .ws-ask input { height: 42px; border: 1px solid var(--line); border-radius: 6px; padding: 0 10px; font: inherit; font-size: 16px; } .ws-ask .ac { display: flex; gap: 8px; }
    @media (prefers-reduced-motion: reduce) { .ws-it .r { transition: none; } }
    .ws-it .st { font-style: normal; font-weight: 800; text-align: center; } .ws-it .st.ok { color: var(--green); } .ws-it .st.no { color: var(--red); } .ws-it .st.run { color: var(--muted); }
    @media (max-width: 640px) { .ws-it .r { grid-template-columns: 40px minmax(0, 1fr) 90px; } .ws-it .r input { grid-column: 1 / 3; grid-row: 2; } .ws-it .r select { grid-column: 3; grid-row: 2; } .ws-it .r .st { grid-column: 3; grid-row: 1; justify-self: end; } }
    .ws-tabs em { font-style: normal; background: var(--red); color: #fff; border-radius: 9px; padding: 0 6px; font: 800 11px/18px Arial; margin-inline-start: 4px; }
    .ws-pane { max-width: 820px; margin: 0 auto; padding-bottom: 90px; }
    .ws-f { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 14px; }
    .ws-f label { display: flex; flex-direction: column; gap: 5px; font-weight: 800; font-size: 13px; color: #334155; }
    .ws-hours span { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; } .ws-hours input[type=time] { width: 130px; }
    .ws-f .full { grid-column: 1 / -1; } .ws-f textarea { height: 80px; padding: 8px 10px; resize: vertical; }
    .ws-f small { color: var(--muted); font-weight: 600; }
    .ws-sw { display: flex; align-items: center; gap: 10px; padding: 12px 14px; border-top: 1px solid #eef2f6; font-weight: 800; font-size: 14px; cursor: pointer; }
    .ws-sw small { display: block; color: var(--muted); font-weight: 600; font-size: 12.5px; }
    .ws-sw input { width: 44px !important; height: 24px !important; flex: none; appearance: none; border-radius: 12px !important; background: #cbd5e1 !important; position: relative; cursor: pointer; transition: background .15s; margin-inline-start: auto; padding: 0 !important; }
    .ws-sw input::after { content: ''; position: absolute; top: 3px; inset-inline-start: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; transition: inset-inline-start .15s; }
    .ws-sw input:checked { background: var(--green) !important; } .ws-sw input:checked::after { inset-inline-start: 23px; }
    .ws-foot { position: fixed; bottom: 0; inset-inline: 0; background: #fff; border-top: 1px solid var(--line); padding: 10px 14px calc(10px + env(safe-area-inset-bottom)); display: flex; gap: 10px; align-items: center; justify-content: center; z-index: 25; }
    .ws-foot .btn-g { height: 46px; min-width: 220px; font-size: 15px; } .ws-foot span { color: var(--muted); font-weight: 700; font-size: 13px; }
    .ws-seg { display: flex; gap: 6px; overflow-x: auto; padding: 12px 2px 4px; }
    .ws-seg button { border: 1px solid var(--line); background: #fff; border-radius: 99px; padding: 6px 14px; font: inherit; font-weight: 800; font-size: 13px; color: #475569; white-space: nowrap; cursor: pointer; }
    .ws-seg button.on { background: #17283d; border-color: #17283d; color: #fff; }
    .ws-o { background: #fff; border: 1px solid var(--line); border-radius: 10px; margin-top: 10px; overflow: hidden; }
    .ws-o.new { border-color: #dc2626; box-shadow: inset 4px 0 0 #dc2626; }
    .ws-oh { display: grid; grid-template-columns: 1fr auto; gap: 4px 10px; padding: 12px 14px; cursor: pointer; }
    .ws-oh b { font-size: 15px; } .ws-oh small { color: var(--muted); font-weight: 700; font-size: 12.5px; }
    .ws-oh .t { font: 800 16px Arial; text-align: left; }
    .ws-st { font-style: normal; font-size: 12px; font-weight: 800; padding: 2px 10px; border-radius: 99px; background: #eef2f6; color: #334155; justify-self: end; }
    .ws-st.new { background: #fef2f2; color: #b91c1c; } .ws-st.done { background: #ecfdf3; color: #0d7a36; } .ws-st.cancelled { background: #f1f5f9; color: #64748b; text-decoration: line-through; }
    .ws-ob { border-top: 1px solid #eef2f6; padding: 12px 14px; display: grid; gap: 10px; }
    .ws-ob table { width: 100%; border-collapse: collapse; font-size: 13.5px; font-weight: 700; } .ws-ob td { padding: 6px 4px; border-bottom: 1px solid #f1f5f9; } .ws-ob td.n { text-align: left; font-family: Arial; white-space: nowrap; }
    .ws-ob tfoot td { font-weight: 800; border: 0; }
    .ws-who { display: flex; flex-wrap: wrap; gap: 6px 14px; font-weight: 700; font-size: 13.5px; } .ws-who a { color: var(--green); font-weight: 800; text-decoration: none; }
    .ws-acts { display: flex; flex-wrap: wrap; gap: 8px; } .ws-acts .btn-g { flex: 1; height: 44px; } .ws-acts .btn-w { height: 44px; }
    .ws-pay { border: 1px solid #fde68a; background: #fffbeb; border-radius: 10px; padding: 12px; display: grid; gap: 10px; }
    .ws-pay.ok { border-color: #bbf7d0; background: #f0fdf4; } .ws-pay.no { border-color: #fecaca; background: #fef2f2; }
    .ws-pay > b { font-size: 14px; } .ws-pay img { max-width: 100%; max-height: 420px; border-radius: 8px; border: 1px solid var(--line); background: #fff; cursor: zoom-in; justify-self: center; }
    .ws-pay .row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px; } .ws-pay .row label { display: flex; flex-direction: column; gap: 4px; font-weight: 800; font-size: 12px; color: #475569; }
    .ws-pt { font-style: normal; font-size: 11.5px; font-weight: 800; color: #b45309; } .ws-pt.ok { color: #0d7a36; } .ws-pt.no { color: #b91c1c; }
    .ws-pm { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; padding: 0 14px 12px; } .ws-pm label { display: flex; flex-direction: column; gap: 5px; font-weight: 800; font-size: 12.5px; color: #475569; }
    .ws-logo { display: flex; align-items: center; gap: 14px; padding: 14px; }
    .ws-logo img, .ws-logo span { width: 72px; height: 72px; border-radius: 12px; object-fit: contain; border: 1px solid var(--line); background: #f8fafc; display: grid; place-items: center; font-size: 28px; font-weight: 800; color: var(--muted); }
    .ws-colors { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 0 14px 14px; }
    .ws-colors button { width: 34px; height: 34px; border-radius: 50%; border: 3px solid #fff; box-shadow: 0 0 0 1px var(--line); cursor: pointer; }
    .ws-colors button.on { box-shadow: 0 0 0 2px #17283d; } .ws-colors input { width: 48px !important; height: 36px !important; padding: 2px !important; }
    .ws-bn { display: grid; grid-template-columns: 140px 1fr auto; gap: 10px; padding: 12px 14px; border-top: 1px solid #eef2f6; align-items: start; }
    .ws-bn img { width: 140px; aspect-ratio: 16 / 7; object-fit: cover; border-radius: 8px; background: #f1f5f9; }
    .ws-bn > div { display: grid; gap: 6px; } .ws-bn input { height: 36px !important; font-size: 13px !important; }
    .ws-bn .mv { display: flex; flex-direction: column; gap: 4px; } .ws-bn .mv button { width: 34px; height: 32px; border: 1px solid var(--line); background: #fff; border-radius: 7px; cursor: pointer; color: #475569; }
    .ws-bn .mv button.del { color: var(--red); }
    .ws-z { background: #fff; border: 1px solid var(--line); border-radius: 10px; margin-top: 10px; }
    .ws-z.off { opacity: .6; } .ws-z.off .ws-zb { display: none; }
    .ws-zh { display: flex; align-items: center; gap: 10px; padding: 10px 14px; }
    .ws-zh b { font-size: 15px; } .ws-zh input[type=text] { flex: 1; } .ws-zh em { font-style: normal; font-size: 11.5px; font-weight: 800; background: #eef2f6; color: #475569; border-radius: 99px; padding: 1px 8px; white-space: nowrap; }
    .ws-zh .ws-sw { border: 0; padding: 0; margin-inline-start: auto; }
    .ws-zb { display: grid; grid-template-columns: 170px 1fr; gap: 12px; padding: 0 14px 12px; }
    .ws-zb label { display: flex; flex-direction: column; gap: 5px; font-weight: 800; font-size: 12.5px; color: #475569; }
    .ws-pl { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; min-height: 40px; border: 1px solid var(--line); border-radius: 7px; padding: 4px 6px; }
    .ws-pl span { background: #ecfdf3; color: #0d7a36; border-radius: 6px; padding: 3px 6px 3px 10px; font-weight: 800; font-size: 13px; display: inline-flex; gap: 6px; align-items: center; }
    .ws-pl span button { border: 0; background: none; color: #0d7a36; cursor: pointer; padding: 0 2px; font-size: 14px; }
    .ws-pl input { border: 0 !important; height: 30px !important; flex: 1; min-width: 110px; box-shadow: none !important; padding: 0 4px !important; }
    .ws-tip { color: var(--muted); font-weight: 700; font-size: 13px; line-height: 1.8; padding: 12px 2px 0; }
    .ws-links { display: flex; flex-wrap: wrap; gap: 8px; padding: 12px 14px; border-top: 1px solid #eef2f6; }
    .ws-links .btn-w { flex: 1; }
    @media (max-width: 600px) { .ws-f, .ws-pay .row, .ws-pm { grid-template-columns: 1fr; } .ws-bn { grid-template-columns: 96px 1fr auto; } .ws-bn img { width: 96px; } .ws-zb { grid-template-columns: 1fr; } .ws-foot .btn-g { flex: 1; min-width: 0; } }
</style></head>
<body class="lc cl">
<header class="lc-top sp-top">
    <a class="sp-back" href="/cloud" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <b style="flex:1;text-align:center;font-size:17px">المتجر الإلكتروني</b>
    <a class="btn-w" href="/cloud/store/products" style="height:34px;display:inline-flex;align-items:center;padding:0 12px;text-decoration:none">المنتجات</a>
    @if (config('license.web_match'))<a class="btn-w" href="/cloud/store/pick" style="height:34px;display:inline-flex;align-items:center;padding:0 12px;text-decoration:none">أصناف الموقع</a>@endif
    <select id="shop" class="sl-store"></select>
</header>
<nav class="ws-tabs" id="tabs"><button data-t="orders" class="on">الطلبات<em id="nNew" hidden></em></button><button data-t="info">بيانات المتجر</button><button data-t="look">الشكل والبانرات</button><button data-t="cats">التصنيفات</button><button data-t="zones">مناطق التوصيل</button></nav>
<main class="lc-wrap ws-pane" id="main"><div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i> جاري التحميل…</div></main>
<div class="ws-foot" id="foot" hidden><span id="dirty">مفيش تغييرات</span><button class="btn-g" id="save">حفظ التغييرات</button></div>
<input type="file" id="file" accept="image/png,image/jpeg,image/webp" hidden><input type="file" id="cfile" accept="image/png,image/jpeg,image/webp" hidden>
<div class="cl-toast" id="toast"></div>
<script>
const SHOPS = @json($shops), tok = document.querySelector('meta[name=csrf-token]').content, $ = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const money = v => (+v || 0).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const PAY = { instapay: 'إنستا باي', wallet: 'فودافون كاش' }, PST = { pending: 'بيتراجع', confirmed: 'اتأكد', rejected: 'اترفض' };
const ST = { new: 'جديد', seen: 'اتشاف', ready: 'بيتجهّز', out: 'خرج مع الطيار', done: 'اتسلّم', cancelled: 'اتلغى' };
const NEXT = { new: ['seen', 'شفت الطلب'], seen: ['ready', 'بيتجهّز'], ready: ['out', 'خرج مع الطيار'], out: ['done', 'اتسلّم'] };
const COLORS = ['#119744', '#1a9b4b', '#0f766e', '#2563eb', '#7c3aed', '#db2777', '#ea580c', '#b45309', '#17283d'];
let shop = (SHOPS[0] || {}).id, tab = 'orders', D = null, filter = 'open', orders = [], openId = null, dirty = false, toastT, pollT;
$('shop').innerHTML = SHOPS.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join(''); $('shop').style.display = SHOPS.length > 1 ? '' : 'none';
$('shop').onchange = () => { shop = +$('shop').value; load(); };
function toast(m, err) { const t = $('toast'); t.textContent = m; t.className = 'cl-toast' + (err ? ' err' : ''); t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => t.style.display = 'none', 2600); }
async function api(url, body, form) {
    let r;
    try { r = await fetch(url, body || form ? { method: 'POST', headers: form ? { Accept: 'application/json', 'X-CSRF-TOKEN': tok } : { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: form || JSON.stringify(body) } : { headers: { Accept: 'application/json' } }); }
    catch (e) { throw new Error(body || form ? 'ما اتحفظش: مفيش إنترنت أو الشبكة ضعيفة' : 'مفيش إنترنت'); }
    if (r.status === 401) location.href = '/cloud';
    const d = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(d.errors ? Object.values(d.errors)[0][0] : d.message || 'حصل خطأ، جرّب تاني');
    return d;
}
const setDirty = v => { dirty = v; $('dirty').textContent = v ? 'فيه تغييرات ما اتحفظتش' : 'مفيش تغييرات'; $('save').disabled = !v; };
addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });

async function load() {
    if (!shop) return $('main').innerHTML = '<div class="lc-empty">المتجر الإلكتروني لسه ما اتفعّلش لفرعك، كلّم NextStore.</div>';
    try { D = await api('/cloud/api/store?shop=' + shop); setDirty(false); counts(); show(); } catch (x) { $('main').innerHTML = `<div class="lc-empty">${esc(x.message)}</div>`; }
}
const counts = () => { const n = (D.counts || {}).new || 0; $('nNew').hidden = !n; $('nNew').textContent = n; };
function show() {
    document.querySelectorAll('#tabs button').forEach(b => b.classList.toggle('on', b.dataset.t === tab));
    $('foot').hidden = tab === 'orders' || tab === 'cats';
    clearInterval(pollT);
    if (tab === 'orders') { pollT = setInterval(() => loadOrders(true), 20000); return loadOrders(); }
    ({ info, look, zones, cats })[tab]();
}
$('tabs').onclick = e => { const b = e.target.closest('button'); if (b) { tab = b.dataset.t; show(); scrollTo(0, 0); } };

/* ---------- الطلبات ---------- */
async function loadOrders(quiet) {
    if (!quiet) $('main').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    let r;
    try { r = await api(`/cloud/api/store/orders?shop=${shop}&status=${filter}`); orders = r.orders; } catch (x) { if (!quiet) toast(x.message, 1); return; }
    D.counts = { new: r.new }; counts();
    drawOrders();
}
function drawOrders() {
    const segs = [['open', 'الشغالة'], ['new', 'جديد'], ['done', 'اتسلّم'], ['cancelled', 'اتلغى'], ['all', 'الكل']];
    $('main').innerHTML = `<div class="ws-seg">${segs.map(([k, v]) => `<button data-f="${k}" class="${filter === k ? 'on' : ''}">${v}</button>`).join('')}</div>`
        + (orders.length ? orders.map(order).join('') : '<div class="lc-empty" style="margin-top:12px">مفيش طلبات هنا.</div>');
}
function order(o) {
    const t = new Date(o.at.replace(' ', 'T')), open = openId === o.id, nx = NEXT[o.status];
    return `<div class="ws-o ${o.status === 'new' ? 'new' : ''}" data-o="${o.id}"><div class="ws-oh" data-tog>
        <b>${esc(o.name)} <small dir="ltr">#${esc(o.code)}</small></b><i class="ws-st ${o.status}">${ST[o.status]}</i>
        <small>${o.pay_method !== 'cash' ? `<i class="ws-pt ${{ confirmed: 'ok', rejected: 'no' }[o.pay_status] || ''}">${PAY[o.pay_method]} · ${PST[o.pay_status] || ''}</i> · ` : ''}${esc(o.zone || 'من غير منطقة')} · ${o.deliver_at ? '⏰ ' + esc(o.deliver_at) + ' · ' : ''}${t.toLocaleString('ar-EG-u-nu-latn', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' })} · ${o.items.length} صنف</small><span class="t">${money(o.total)}</span></div>
        ${open ? `<div class="ws-ob"><table>${o.items.map(l => `<tr><td>${esc(l.name)}</td><td class="n">${esc(l.qty)}</td><td class="n">${money(l.total)}</td></tr>`).join('')}
            <tfoot><tr><td colspan="2">المنتجات</td><td class="n">${money(o.subtotal)}</td></tr><tr><td colspan="2">التوصيل</td><td class="n">${money(o.delivery)}</td></tr><tr><td colspan="2">الإجمالي</td><td class="n">${money(o.total)}</td></tr></tfoot></table>
            <div class="ws-who"><a href="tel:${esc(o.phone)}" dir="ltr">${esc(o.phone)}</a><a href="https://wa.me/2${esc(o.phone)}" target="_blank" rel="noopener">واتساب</a><span>${esc(o.address)}</span>${o.deliver_at ? `<span style="color:#1d4ed8">ميعاد التوصيل: ${esc(o.deliver_at)}</span>` : ''}${o.note ? `<span style="color:#b45309">ملاحظة: ${esc(o.note)}</span>` : ''}${o.status_note ? `<span style="color:var(--muted)">${esc(o.status_note)}</span>` : ''}</div>
            ${payBox(o)}
            ${nx ? `<div class="ws-acts"><button class="btn-g" data-st="${nx[0]}">${nx[1]}</button><button class="btn-w" data-st="cancelled">إلغاء الطلب</button></div>` : ''}</div>` : ''}</div>`;
}
function payBox(o) {
    if (o.pay_method === 'cash') return '';
    const i = o.pay_info || {}, m = PAY[o.pay_method];
    if (o.pay_status === 'confirmed') return `<div class="ws-pay ok"><b>${m}: التحويل اتأكد</b><span>المبلغ ${money(i.amount)}${i.ref ? ' · رقم العملية ' + esc(i.ref) : ''}${i.sender ? ' · من ' + esc(i.sender) : ''} · ${esc(i.by)} ${esc(i.at)}</span></div>`;
    if (o.pay_status === 'rejected') return `<div class="ws-pay no"><b>${m}: التحويل اترفض</b><span>${esc(i.reason)} · ${esc(i.by)} ${esc(i.at)}</span></div>`;
    return `<div class="ws-pay"><b>${m}: راجع الوصل وأكّد إن الفلوس وصلت</b>${i.payer ? `<span>العميل حوّل من <b dir="ltr">${esc(i.payer)}</b></span>` : ''}
        ${o.receipt ? `<img src="/cloud/api/store/orders/${o.id}/receipt?shop=${shop}" alt="صورة الوصل" data-zoom>` : '<span>الصورة اتمسحت</span>'}
        <div class="row"><label>المبلغ اللي وصل<input data-pf="amount" value="${o.total}" inputmode="decimal"></label><label>رقم العملية<input data-pf="ref" dir="ltr"></label><label>من (اسم/رقم)<input data-pf="sender" value="${esc(i.payer || '')}"></label></div>
        <div class="ws-acts"><button class="btn-g" data-pay="confirm">تأكيد التحويل</button><button class="btn-w" data-pay="reject">رفض</button></div>
        <small style="color:var(--muted);font-weight:700">بعد التأكيد أو الرفض الصورة بتتمسح ويفضل المبلغ ورقم العملية بس.</small></div>`;
}
$('main').addEventListener('click', async e => {
    if (tab !== 'orders') return;
    const z = e.target.closest('[data-zoom]'); if (z) return open(z.src, '_blank');
    const pb = e.target.closest('[data-pay]');
    if (pb) {
        const box = pb.closest('.ws-pay'), id = +pb.closest('[data-o]').dataset.o, v = k => box.querySelector(`[data-pf=${k}]`).value, body = { shop, do: pb.dataset.pay };
        const ord = orders.find(x => x.id === id);
        if (pb.dataset.pay === 'confirm') { if (+v('amount') < ord.total && !confirm(`المبلغ اللي وصل (${money(v('amount'))}) أقل من إجمالي الطلب (${money(ord.total)}). تأكد برضه؟`)) return; Object.assign(body, { amount: v('amount'), ref: v('ref'), sender: v('sender') }); }
        else if ((body.reason = prompt('سبب الرفض (العميل هيشوفه):', 'التحويل ما وصلش')) === null) return;
        pb.disabled = true;
        try { toast((await api(`/cloud/api/store/orders/${id}/pay`, body)).message); loadOrders(true); } catch (x) { toast(x.message, 1); pb.disabled = false; }
        return;
    }
    const f = e.target.closest('[data-f]'); if (f) { filter = f.dataset.f; return loadOrders(); }
    const card = e.target.closest('[data-o]'); if (!card) return;
    const o = orders.find(x => x.id === +card.dataset.o);
    if (e.target.closest('[data-tog]')) { openId = openId === o.id ? null : o.id; return drawOrders(); }
    const b = e.target.closest('[data-st]'); if (!b) return;
    let note = null;
    if (b.dataset.st === 'cancelled' && (note = prompt('سبب الإلغاء (العميل هيشوفه):', 'منتج خلص من المحل')) === null) return;
    b.disabled = true;
    try { toast((await api(`/cloud/api/store/orders/${o.id}`, { shop, status: b.dataset.st, note })).message); loadOrders(true); } catch (x) { toast(x.message, 1); b.disabled = false; }
});

/* ---------- بيانات المتجر ---------- */
const sw = (k, t, s) => `<label class="ws-sw"><div>${t}<small>${s}</small></div><input type="checkbox" data-k="${k}" ${D.set[k] ? 'checked' : ''}></label>`;
function info() {
    const s = D.shop, v = k => esc(D.set[k] ?? '');
    $('main').innerHTML = `<div class="lc-card" style="margin-top:12px"><h2>الحالة والروابط</h2>
        ${sw('open', 'المتجر بيستقبل طلبات', 'لو قفلته العملاء يقدروا يتفرجوا بس من غير طلب')}
        <div class="ws-links"><a class="btn-w" href="${esc(D.url)}" target="_blank" rel="noopener">رابط المتجر</a><a class="btn-w" href="${esc(D.preview)}" target="_blank" rel="noopener">معاينة قبل الفتح</a><button class="btn-w" data-copy="${esc(D.url)}">نسخ الرابط</button></div>
        ${s.active ? '' : '<div class="ws-tip" style="padding:0 14px 12px">المتجر لسه مش ظاهر للناس، والمعاينة شغالة ليك بس.</div>'}</div>
    <div class="lc-card" style="margin-top:12px"><h2>بيانات المتجر</h2><div class="ws-f">
        <label class="full">اسم المتجر<input data-s="name" value="${esc(s.name)}" maxlength="120"></label>
        <label>تليفون<input data-s="phone" value="${esc(s.phone)}" inputmode="tel" dir="ltr"></label>
        <label>واتساب<input data-s="whatsapp" value="${esc(s.whatsapp)}" inputmode="tel" dir="ltr"></label>
        <label class="full">العنوان<input data-s="address" value="${esc(s.address)}"></label>
        <label>الإيميل<input data-k="email" value="${v('email')}" dir="ltr"></label>
        <label>أقل طلب (ج.م)<input data-k="min_order" value="${v('min_order')}" inputmode="decimal"><small>0 = من غير حد أدنى</small></label>
        <label class="full">عن المتجر (في آخر الصفحة)<textarea data-k="about" maxlength="600">${v('about')}</textarea></label>
        <label class="full">أسماء تانية الناس بتدوّر بيها على المحل (لجوجل)<input data-k="seo_names" value="${v('seo_names')}" maxlength="200" placeholder="مثلاً: عطارة التقوى، عطارة أولاد الشيخ، عطارة حدائق الأهرام"><small>افصل بينهم بفاصلة</small></label>
        <label class="full ws-hours"><span><input type="checkbox" data-k="hours_on" ${D.set.hours_on ? 'checked' : ''}> مواعيد التوصيل</span><span>من <input type="time" data-k="hours_from" value="${v('hours_from')}"> لحد <input type="time" data-k="hours_to" value="${v('hours_to')}"></span><small>اللي يطلب برّه المواعيد دي بيتقاله إن الطلب هيوصل بكرا ويختار الساعة اللي تناسبه</small></label>
        <label class="full">ملاحظة التوصيل<input data-k="delivery_note" value="${v('delivery_note')}" maxlength="200" placeholder="مثلاً: التوصيل من 10 الصبح لحد 11 بالليل"></label></div></div>
    <div class="lc-card" style="margin-top:12px"><h2>الطلب والأصناف</h2>
        ${sw('sell_out', 'اسمح بطلب الأصناف اللي خلصت', 'افتراضياً الصنف اللي رصيده صفر بيظهر "خلصان"')}
        ${sw('auto_print', 'اطبع نسخة تجهيز أول ما الطلب يوصل', 'على طابعة الجهاز الرئيسي في الفرع، من غير خصم من المخزن')}
        <div class="ws-f"><label>أقل كمية للأصناف السايبة<select data-k="weight_step">${[[0.05, '50 جرام'], [0.1, '100 جرام'], [0.25, 'ربع كيلو']].map(([a, b]) => `<option value="${a}" ${+D.set.weight_step === a ? 'selected' : ''}>${b}</option>`).join('')}</select></label></div></div>
    <div class="lc-card" style="margin-top:12px"><h2>طرق الدفع</h2>
        ${psw('cash', 'الدفع عند الاستلام', 'كاش للطيار لما الطلب يوصل')}
        ${[['instapay', 'إنستا باي', 'رقم الموبايل أو عنوان الدفع (name@instapay)'], ['wallet', 'فودافون كاش', 'رقم المحفظة']].map(([k, t, h]) => psw(k + '.on', t, 'العميل بيحوّل ويرفع صورة الوصل، وانت بتأكد من الطلبات')
            + `<div class="ws-pm"><label>${h}<input data-p="${k}.to" value="${esc(D.pay[k].to)}" dir="ltr"></label><label>الاسم اللي هيظهر للعميل<input data-p="${k}.name" value="${esc(D.pay[k].name)}"></label></div>`).join('')}</div>`;
}
const pget = k => k.split('.').reduce((o, x) => o[x], D.pay);
const psw = (k, t, s) => `<label class="ws-sw"><div>${t}<small>${s}</small></div><input type="checkbox" data-p="${k}" ${pget(k) ? 'checked' : ''}></label>`;
/* ---------- الشكل والبانرات ---------- */
function look() {
    const s = D.shop;
    $('main').innerHTML = `<div class="lc-card" style="margin-top:12px"><h2>اللوجو</h2><div class="ws-logo">${s.logo ? `<img src="${esc(s.logo)}" alt="">` : `<span>${esc(s.name[0] || '')}</span>`}
        <div><button class="btn-w" data-up="logo">${s.logo ? 'تغيير اللوجو' : 'رفع لوجو'}</button><div class="ws-tip" style="padding-top:6px">PNG بخلفية شفافة أحسن، 4 ميجا بالكتير</div></div></div></div>
    <div class="lc-card" style="margin-top:12px"><h2>لون المتجر</h2><div class="ws-colors">${COLORS.map(c => `<button data-color="${c}" style="background:${c}" class="${D.set.color === c ? 'on' : ''}" aria-label="${c}"></button>`).join('')}<input type="color" data-k="color" value="${esc(D.set.color)}" aria-label="لون تاني"></div></div>
    <div class="lc-card" style="margin-top:12px"><h2>البانرات (الصور اللي بتلف في أول الصفحة)</h2>
        ${D.banners.map((b, i) => `<div class="ws-bn" data-b="${i}"><img src="${esc(b.url)}" alt=""><div><input data-bk="title" value="${esc(b.title)}" placeholder="العنوان (اختياري)" maxlength="80"><input data-bk="text" value="${esc(b.text)}" placeholder="سطر تحت العنوان (اختياري)" maxlength="150">
            <select data-bk="link"><option value="">من غير رابط</option>${links(b.link)}</select></div>
            <div class="mv"><button data-mv="-1" aria-label="لفوق"><i class="fa-solid fa-arrow-up"></i></button><button data-mv="1" aria-label="لتحت"><i class="fa-solid fa-arrow-down"></i></button><button class="del" data-rm aria-label="حذف"><i class="fa-solid fa-trash-can"></i></button></div></div>`).join('') || '<div class="lc-empty">مفيش بانرات، والصفحة بتظهر بعنوان المتجر بداله.</div>'}
        <div class="ws-links"><button class="btn-w" data-up="banner" ${D.banners.length >= 8 ? 'disabled' : ''}>إضافة بانر</button></div><div class="ws-tip" style="padding:0 14px 12px">المقاس الأنسب 1600×700، والصورة بتتقص من الجناب على الموبايل.</div></div>`;
}
function links(cur) {
    const l = [['/offers', 'العروض'], ['/products', 'كل المنتجات'], ...(D.cats || []).map(c => ['/c/' + encodeURIComponent(c), 'قسم ' + c])];
    if (cur && !l.some(x => x[0] === cur)) l.unshift([cur, decodeURIComponent(cur)]);
    return l.map(([u, t]) => `<option value="${esc(u)}" ${u === cur ? 'selected' : ''}>${esc(t)}</option>`).join('');
}
/* ---------- مناطق التوصيل ---------- */
function zones() {
    $('main').innerHTML = `<div class="ws-tip">المناطق جاية من خدمة التوصيل في برنامج الفرع بأسعارها. هنا تقدر تقفل منطقة على الموقع بس، أو تغيّر سعرها للموقع، أو تحدد الأماكن اللي بتوصلها جوه المنطقة (مثلاً بوابات حدائق الأهرام: ل، ع، م) والعميل هيختار منها.</div>`
        + D.zones.map((z, i) => `<div class="ws-z ${z.on ? '' : 'off'}" data-z="${i}"><div class="ws-zh">${z.branch ? `<b>${esc(z.name)}</b><em>من الفرع</em>` : `<input type="text" data-zk="name" value="${esc(z.name)}" placeholder="اسم المنطقة"><button class="btn-w" data-zrm style="height:34px">حذف</button>`}
            <label class="ws-sw"><input type="checkbox" data-zk="on" ${z.on ? 'checked' : ''} aria-label="شغالة على الموقع"></label></div>
            <div class="ws-zb"><label>سعر التوصيل على الموقع<input data-zk="fee" value="${z.fee}" inputmode="decimal">${z.branch ? `<small style="color:var(--muted)">في الفرع ${money(z.branch_fee)}</small>` : ''}</label>
            <label>الأماكن جوه المنطقة (اختياري)<div class="ws-pl">${z.places.map((p, j) => `<span>${esc(p)}<button data-prm="${j}" aria-label="شيل">×</button></span>`).join('')}<input data-padd placeholder="اكتب واضغط Enter"></div></label></div></div>`).join('')
        + `<div class="ws-links" style="border:0;padding:12px 0"><button class="btn-w" data-zadd>منطقة للموقع بس</button></div>`;
}

/* ---------- التصنيفات: صورة القسم (من غيرها مش بيظهر في الموقع)، اسمه، وتصليح قسم ووحدة كل صنف ---------- */
let C = null, cOpen = null, cItems = [];
async function cats() {
    $('main').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    try { C = await api('/cloud/api/store/cats?shop=' + shop); } catch (x) { return $('main').innerHTML = `<div class="lc-empty">${esc(x.message)}</div>`; }
    cOpen === null ? drawCats() : openCat(cOpen);
}
function drawCats() {
    const miss = C.cats.filter(c => !c.image).length;
    $('main').innerHTML = `<div class="ws-tip">القسم اللي من غير صورة <b>مش بيظهر في الموقع</b> (أصنافه بتظهر في البحث وكل المنتجات). اضغط على القسم عشان تصلّح قسم أو وحدة أي صنف فيه.</div>`
        + (miss ? `<div class="ws-warn">${miss} قسم من غير صورة: ضيف صورة عشان يظهروا في الموقع</div>` : '')
        + `<div class="ws-cats">${C.cats.map(c => `<div class="ws-cat ${c.image ? '' : 'miss'}" data-c="${esc(c.name)}"><button class="im" data-cimg>${c.image ? `<img src="${esc(c.image)}" alt="">` : '<span>+ صورة</span>'}</button>
            <button class="nm" data-copen><b>${esc(c.name)}</b><small>${c.n} صنف${c.image ? '' : ' · مش ظاهر في الموقع'}</small></button><button class="btn-w" data-cren>تعديل</button></div>`).join('')}
            ${C.none ? `<div class="ws-cat miss" data-c=""><span class="im"><span>؟</span></span><button class="nm" data-copen><b>من غير قسم</b><small>${C.none} صنف</small></button></div>` : ''}</div>`;
}
async function openCat(name) {
    cOpen = name; $('main').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    try { cItems = (await api(`/cloud/api/store/cats/items?shop=${shop}&cat=${encodeURIComponent(name)}`)).items; } catch (x) { return toast(x.message, 1); }
    const units = C.units, names = C.cats.map(c => c.name);
    const opts = c => (c && !names.includes(c) ? [c, ...names] : names).map(n => `<option ${n === c ? 'selected' : ''}>${esc(n)}</option>`).join('');
    $('main').innerHTML = `<div class="ws-ch"><button class="btn-w" data-cback>رجوع للتصنيفات</button><b>${esc(name || 'من غير قسم')}</b><small id="ciCount">${cItems.length} صنف</small></div>
        <div class="ws-tip">غيّر القسم أو الوحدة وبيتحفظ على طول، والصنف اللي يتنقل بيتشال من هنا.</div>
        <div class="ws-it">${cItems.map(i => `<div class="r" data-i="${i.id}">${i.image ? `<img src="${esc(i.image)}" alt="">` : '<span class="ph"></span>'}<div class="n">${esc(i.name)}<small>${money(i.price)} ج.م</small></div>
            <select data-ic>${i.category ? '' : '<option value="" selected>من غير قسم</option>'}${opts(i.category)}<option value="+">+ قسم جديد…</option></select><select data-iu>${(units.includes(i.unit) ? units : [i.unit, ...units]).map(u => `<option ${u === i.unit ? 'selected' : ''}>${esc(u)}</option>`).join('')}</select><i class="st"></i></div>`).join('') || '<div class="lc-empty">مفيش أصناف.</div>'}</div>`;
}
$('main').addEventListener('change', async e => {
    if (tab !== 'cats') return;
    const t = e.target, r = t.closest('[data-i]'); if (!r || !(t.matches('[data-ic]') || t.matches('[data-iu]'))) return;
    const it = cItems.find(x => x.id === +r.dataset.i), body = { shop, item: it.id };
    if (t.matches('[data-ic]')) {
        let v = t.value; if (v === '+') v = (prompt('اسم القسم الجديد:') || '').trim();
        if (!v || v === it.category) { t.value = it.category || ''; return; } body.category = v;
    } else body.unit = t.value;
    const st = r.querySelector('.st'); st.className = 'st run'; st.textContent = '…';
    try {
        await api('/cloud/api/store/cats/item', body); st.className = 'st ok'; st.textContent = '✓';
        if (!body.category) { it.unit = body.unit; return toast('اتحفظت الوحدة'); }
        toast(`«${it.name}» اتنقل لقسم ${body.category}`); cItems = cItems.filter(x => x !== it);
        r.classList.add('gone'); setTimeout(() => r.remove(), 300); $('ciCount').textContent = cItems.length + ' صنف';
        if (!C.cats.some(c => c.name === body.category)) C.cats.push({ name: body.category, n: 0, image: null });
    } catch (x) { st.className = 'st no'; st.textContent = '!'; t.value = it.category || ''; toast(x.message, 1); }
});
$('main').addEventListener('click', async e => {
    if (tab !== 'cats') return;
    const t = e.target.closest('button'); if (!t) return;
    if (t.hasAttribute('data-cback')) { cOpen = null; return cats(); }
    const name = t.closest('[data-c]') ? t.closest('[data-c]').dataset.c : null;
    if (t.hasAttribute('data-copen')) return openCat(name);
    if (t.hasAttribute('data-cimg')) { $('cfile').dataset.cat = name; return $('cfile').click(); }
    if (t.hasAttribute('data-cren')) editCat(C.cats.find(c => c.name === name));
});
/* تعديل القسم: الصورة والاسم، والاسم الجديد بيتطبّق على كل أصنافه */
function editCat(c) {
    const w = document.createElement('div'); w.className = 'ws-ask';
    const draw = () => w.innerHTML = `<div class="bx"><b>تعديل القسم</b><small>الاسم الجديد بيتطبّق على كل أصناف القسم (${c.n} صنف) في الموقع والكاشير</small>
        <div class="im">${c.image ? `<img src="${esc(c.image)}" alt="">` : '<span>من غير صورة</span>'}<button class="btn-w" data-eimg>${c.image ? 'تغيير الصورة' : 'ضيف صورة'}</button></div>
        <input data-en value="${esc(c.name)}" maxlength="80"><div class="ac"><button class="btn-g" data-esave>حفظ</button><button class="btn-w" data-eclose>رجوع</button></div></div>`;
    draw(); document.body.appendChild(w); w.querySelector('[data-en]').focus();
    w.onclick = async e => {
        const b = e.target.closest('button');
        if (e.target === w || (b && b.hasAttribute('data-eclose'))) return w.remove();
        if (b && b.hasAttribute('data-eimg')) { $('cfile').dataset.cat = c.name; $('cfile').onDone = img => { c.image = img; draw(); }; return $('cfile').click(); }
        if (!b || !b.hasAttribute('data-esave')) return;
        const to = w.querySelector('[data-en]').value.trim(); if (!to) return toast('اكتب اسم القسم', 1);
        if (to === c.name) { w.remove(); return cats(); }
        b.disabled = true;
        try { toast((await api('/cloud/api/store/cats/rename', { shop, from: c.name, to })).message); w.remove(); cats(); } catch (x) { b.disabled = false; toast(x.message, 1); }
    };
}

/* التعديلات بتتحفظ في D، والحفظ بيبعت الكل مرة واحدة */
$('main').addEventListener('input', e => {
    const t = e.target, val = t.type === 'checkbox' ? t.checked : t.value;
    if (t.dataset.s) D.shop[t.dataset.s] = val;
    else if (t.dataset.k) { D.set[t.dataset.k] = val; if (t.dataset.k === 'color') document.querySelectorAll('[data-color]').forEach(b => b.classList.remove('on')); }
    else if (t.dataset.bk) D.banners[+t.closest('[data-b]').dataset.b][t.dataset.bk] = val;
    else if (t.dataset.p) { const [a, b] = t.dataset.p.split('.'); if (b) D.pay[a][b] = val; else D.pay[a] = val; }
    else if (t.dataset.zk) { const z = D.zones[+t.closest('[data-z]').dataset.z]; z[t.dataset.zk] = val; if (t.dataset.zk === 'on') t.closest('.ws-z').classList.toggle('off', !val); }
    else return;
    setDirty(true);
});
$('main').addEventListener('keydown', e => {
    const t = e.target; if (!t.matches('[data-padd]') || e.key !== 'Enter') return;
    e.preventDefault(); const v = t.value.trim(); if (!v) return;
    const z = D.zones[+t.closest('[data-z]').dataset.z]; if (!z.places.includes(v)) z.places.push(v); setDirty(true); zones();
    document.querySelector(`[data-z="${D.zones.indexOf(z)}"] [data-padd]`).focus();
});
$('main').addEventListener('click', async e => {
    const t = e.target.closest('button'); if (!t || tab === 'orders') return;
    const zi = t.closest('[data-z]') ? +t.closest('[data-z]').dataset.z : -1, bi = t.closest('[data-b]') ? +t.closest('[data-b]').dataset.b : -1;
    if (t.dataset.copy) { navigator.clipboard && navigator.clipboard.writeText(t.dataset.copy); return toast('اتنسخ الرابط'); }
    if (t.dataset.color) { D.set.color = t.dataset.color; setDirty(true); return look(); }
    if (t.dataset.up) { $('file').dataset.type = t.dataset.up; return $('file').click(); }
    if (t.dataset.prm !== undefined) D.zones[zi].places.splice(+t.dataset.prm, 1);
    else if (t.hasAttribute('data-zrm')) D.zones.splice(zi, 1);
    else if (t.hasAttribute('data-zadd')) D.zones.push({ key: 'w' + Date.now(), name: '', branch: false, fee: 0, places: [], on: true });
    else if (t.hasAttribute('data-rm')) { if (!confirm('تشيل البانر ده؟')) return; D.banners.splice(bi, 1); }
    else if (t.dataset.mv) { const j = bi + +t.dataset.mv; if (j < 0 || j >= D.banners.length) return; [D.banners[bi], D.banners[j]] = [D.banners[j], D.banners[bi]]; }
    else return;
    setDirty(true); ({ zones, look })[tab]();
    if (t.hasAttribute('data-zadd')) document.querySelector('[data-z]:last-of-type [data-zk=name]').focus();
});
$('file').onchange = async () => {
    const f = $('file').files[0]; $('file').value = ''; if (!f) return;
    if (dirty && !confirm('فيه تغييرات ما اتحفظتش هتضيع لو رفعت الصورة دلوقتي. تكمّل؟')) return;
    const fd = new FormData(); fd.append('file', f); fd.append('type', $('file').dataset.type); fd.append('shop', shop);
    toast('بيترفع…');
    try { toast((await api('/cloud/api/store/upload', null, fd)).message); await load(); } catch (x) { toast(x.message, 1); }
};
$('cfile').onchange = async () => {
    const f = $('cfile').files[0]; $('cfile').value = ''; if (!f) return;
    const fd = new FormData(); fd.append('file', f); fd.append('cat', $('cfile').dataset.cat); fd.append('shop', shop);
    toast('بيترفع…');
    try {
        const d = await api('/cloud/api/store/cats/image', null, fd); toast(d.message);
        const done = $('cfile').onDone; $('cfile').onDone = null; done ? done(d.url || URL.createObjectURL(f)) : 0; cats();
    } catch (x) { toast(x.message, 1); }
};
$('save').onclick = async () => {
    const z = D.zones.filter(x => x.branch || x.name.trim());
    if (z.some(x => x.fee === '' || isNaN(+x.fee))) return toast('اكتب سعر التوصيل لكل منطقة (0 = مجاني)', 1);
    if (!D.pay.cash && !['instapay', 'wallet'].some(k => D.pay[k].on && D.pay[k].to.trim())) return toast('لازم طريقة دفع واحدة على الأقل', 1);
    $('save').disabled = true;
    try {
        const r = await api('/cloud/api/store', { shop, ...D.shop, ...D.set, pay: D.pay, min_order: D.set.min_order || 0, banners: D.banners.map(({ image, title, text, link }) => ({ image, title, text, link })),
            zones: z.map(x => ({ key: x.key, name: x.name, on: !!x.on, fee: x.branch && +x.fee === x.branch_fee ? null : +x.fee, places: x.places })) });
        toast(r.message); await load();
    } catch (x) { toast(x.message, 1); $('save').disabled = false; }
};
load();
</script>
</body></html>
