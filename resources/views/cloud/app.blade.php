<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>NextStore Cloud</title><script src="/js/nextstore-num.js?v={{ filemtime(public_path('js/nextstore-num.js')) }}"></script><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}"><script src="/js/nextstore-bt-print.js?v={{ filemtime(public_path('js/nextstore-bt-print.js')) }}"></script></head>
<body class="lc {{ $u ? 'cl' : '' }}">
<header class="lc-top">
    <span class="lc-brand"><img class="lc-logo" src="/brand/logo-64.png" alt="NextStore"><div>NextStore Cloud<small>{{ $merchant->name ?? 'متابعة المحلات من الهاتف' }}</small></div></span>
    @if ($u)<form method="post" action="/cloud/logout" class="lc-user">@csrf<span>{{ $u->name }}</span><button class="lc-out"><i class="fa-solid fa-arrow-right-from-bracket"></i></button></form>@endif
</header>
@if (!$u)
<main class="lc-box">@include('license._msg')
    <form class="lc-card" method="post" action="/cloud/login">@csrf<h2>دخول</h2><div class="lc-body">
        <label>اسم المستخدم<input name="username" required class="num" autocomplete="username" autocapitalize="off" value="{{ old('username') }}"></label>
        <label>كلمة المرور<input name="password" type="password" required autocomplete="current-password"></label>
        <button class="btn-g" style="height:44px">دخول</button></div></form>
</main>
@else
<main class="lc-wrap">
    @if ($stores->count() > 1)
    <div class="cl-stores" id="stores">@foreach ($stores as $s)<button class="chip {{ $loop->first ? 'on' : '' }}" data-id="{{ $s->id }}">{{ $s->branch_name ?: $s->name }}</button>@endforeach @if (in_array('reports', $u->perms, true))<button class="chip" data-all style="background:#17283d;color:#fff;border-color:#17283d"><i class="fa-solid fa-layer-group"></i> عرض كل الفروع</button>@endif</div>
    @elseif ($stores->isEmpty())
    <div class="lc-msg err">لا يوجد فرع مشترك في Cloud Pro على حسابك بعد.</div>
    @endif

    <section data-tab="home" hidden>
        <div class="cl-seg" id="period"><button data-p="shift" class="on">الوردية</button><button data-p="day">اليوم</button><button data-p="month">الشهر</button><button data-p="range">فترة</button></div>
        <div class="cl-bar" id="rangeBar" style="margin-top:8px" hidden><input type="date" id="rFrom" class="num"><span>إلى</span><input type="date" id="rTo" class="num"><button class="btn-g sm" id="rGo">عرض</button></div>
        <div class="cl-list" id="shiftBar" style="margin-top:8px" hidden></div>
        <section class="kpis" id="kpis" style="margin-top:12px"></section>
        <div class="lc-card" style="margin-top:12px"><h2><i class="fa-solid fa-store"></i> الفروع</h2><div id="branches"></div></div>
        <div class="lc-card" style="margin-top:12px"><h2><i class="fa-solid fa-fire"></i> الأصناف الأكثر مبيعاً</h2><div id="top"></div></div>
        <div class="lc-card" style="margin-top:12px"><h2><i class="fa-solid fa-vault"></i> النقدية والخزائن</h2><div id="cash"></div></div>
    </section>

    <section data-tab="stock" hidden>
        <div class="cl-seg" id="sseg" style="margin-bottom:10px"><button data-m="items" class="on">الأصناف</button><button data-m="short">النواقص</button><button data-m="min" id="mbtn">الحد الأدنى</button><button data-m="rep">تقارير</button></div>
        <div class="cl-bar" id="sbar"><input type="search" id="sq" placeholder="اسم الصنف أو الباركود"><button class="btn-g" id="newItem" hidden>صنف جديد</button></div>
        <div id="schips" class="sp-chips" style="margin:8px 0" hidden></div>
        <div class="kpis" style="margin:12px 0" id="skpis"><div class="kpi b"><i class="fa-solid fa-boxes-stacked"></i><div><span>قيمة المخزون (بالتكلفة)</span><b id="sval">-</b></div></div><div class="kpi"><i class="fa-solid fa-list"></i><div><span>عدد الأصناف</span><b id="scount">-</b></div></div></div>
        <div class="cl-list" id="slist"></div>
        <div id="sfoot" class="lc-card" hidden style="position:sticky;bottom:70px;display:flex;gap:10px;align-items:center;padding:10px 14px"><b style="flex:1" id="sfn"></b><button class="btn-w sm" id="sfc">إلغاء</button><button class="btn-g sm" id="sfs"><i class="fa-solid fa-floppy-disk"></i> حفظ</button></div>
    </section>
    <section data-tab="acc" hidden>
        <div class="cl-seg" id="kind"><button data-k="customer" class="on">العملاء</button><button data-k="supplier">الموردين</button></div>
        <div class="cl-bar" style="margin:10px 0"><input type="search" id="pq" placeholder="الاسم أو رقم الهاتف"></div>
        <div class="kpis" style="margin-bottom:12px" id="pk"></div>
        <div class="cl-list" id="plist"></div>
        <button class="btn-w" id="newExp" style="margin-top:12px;width:100%" hidden><i class="fa-solid fa-receipt"></i> تسجيل مصروف</button>
        <div class="lc-card" style="margin-top:12px"><h2><i class="fa-solid fa-clock-rotate-left"></i> آخر السندات والمصروفات <small>من الموقع</small></h2><div id="vlist"></div></div>
    </section>

    <section data-tab="appr" hidden>
        <div class="lc-card" id="apCard" hidden style="margin-bottom:12px"><h2><i class="fa-solid fa-circle-check"></i> بانتظار موافقتك <small>تُسجَّل في الفرع فور الموافقة</small></h2><div id="alist"></div></div>
        <div class="cl-seg" id="logKind"><button data-k="ops" class="on">العمليات</button><button data-k="sales">أرشيف المبيعات</button></div>
        <div class="cl-row" style="margin-top:8px"><button class="btn-w sm" data-ld="-1" title="اليوم السابق"><i class="fa-solid fa-chevron-right"></i></button>
            <input type="date" id="logDay" class="num" style="flex:1;text-align:center"><button class="btn-w sm" data-ld="1" title="اليوم التالي"><i class="fa-solid fa-chevron-left"></i></button></div>
        <div class="kpis" id="lk" style="margin:12px 0"></div>
        <div class="cl-list" id="llist"></div>
    </section>

    <section data-tab="counts" hidden>
        <div class="cl-bar" style="margin-bottom:10px"><b style="flex:1;font-size:17px">ملفات الجرد</b><button class="btn-g" id="newCount" hidden><i class="fa-solid fa-plus"></i> جرد جديد</button></div>
        <div class="cl-list" id="clist"></div>
        <div class="lc-card" id="lockCard" style="margin-top:12px" hidden><h2><i class="fa-solid fa-lock"></i> البيع في الفروع</h2><div id="locks"></div>
            <small style="display:block;padding:8px 14px;color:var(--muted);font-weight:700">إذا اعتُمد الجرد وما زال البيع مقفولاً في الفرع، اضغط "فتح البيع". تُفتح الأجهزة فور اتصالها بالإنترنت، وبدون إنترنت يُفتح البيع من الجهاز نفسه (فتح للطوارئ بكلمة مرور المدير).</small></div>
    </section>

    <section data-tab="web" hidden>
        <div class="lc-card"><h2><i class="fa-solid fa-globe"></i> المتجر الإلكتروني</h2><div class="lc-empty">طلبات الموقع، بيانات المتجر وشكله، ومناطق التوصيل.<br><a class="btn-g" href="/cloud/store" style="margin-top:12px"><i class="fa-solid fa-store"></i> فتح المتجر</a></div></div>
    </section>

    <section data-tab="more" hidden>
        <div class="lc-card" id="btCard" hidden style="margin-bottom:12px"><h2><i class="fa-solid fa-print"></i> طابعة الموبايل <small>للطباعة من التليفون نفسه</small></h2><div class="lc-body" id="btBody"></div></div>
        <div class="lc-card" id="moreMenu" hidden><h2><i class="fa-solid fa-grip"></i> خدمات إضافية</h2><div class="cl-list"><div class="cl-row tap" id="goExp" hidden><div><b><i class="fa-solid fa-receipt" style="color:#dc2626"></i> تسجيل مصروف</b><small>مصروف على الفرع من التليفون (المستخدم العادي بموافقة المدير)</small></div><i class="fa-solid fa-angle-left"></i></div><a class="cl-row tap" id="goAnalysis" href="/cloud/analysis" hidden style="text-decoration:none;color:inherit"><div><b><i class="fa-solid fa-chart-pie" style="color:#119744"></i> تحليل الفرع</b><small>صحة الفرع وخطة النهارده والأسبوع من محلل مالي</small></div><i class="fa-solid fa-angle-left"></i></a><div class="cl-row tap" id="goSafes" hidden><div><b><i class="fa-solid fa-vault" style="color:#17283d"></i> الخزائن</b><small>أرصدة الخزائن والدرج، إيداع وسحب وتحويل، وخزنة جديدة</small></div><i class="fa-solid fa-angle-left"></i></div><div class="cl-row tap" id="goShift" hidden><div><b><i class="fa-solid fa-door-closed" style="color:#dc2626"></i> قفل الوردية</b><small>تقفيل الوردية المفتوحة في الفرع باللي في الدرج</small></div><i class="fa-solid fa-angle-left"></i></div><div class="cl-row tap" id="goCounts"><div><b><i class="fa-solid fa-clipboard-check"></i> الجرد</b><small>عدّ المخزون بالموبايل</small></div><i class="fa-solid fa-angle-left"></i></div></div></div>
        <div class="lc-card" id="usersCard" hidden><h2><i class="fa-solid fa-users"></i> المستخدمين <small><button class="btn-g sm" id="addUser"><i class="fa-solid fa-plus"></i> مستخدم</button></small></h2><div id="ulist"></div></div>
        <form class="lc-card" id="pwForm" style="margin-top:12px"><h2><i class="fa-solid fa-user-gear"></i> حسابي</h2><div class="lc-body">
            <label>اسم المستخدم<input name="username" value="{{ $u->username }}" required minlength="3" class="num" autocapitalize="off"></label>
            <label>كلمة مرور جديدة (اختياري)<input name="password" type="password" minlength="6" autocomplete="new-password"></label>
            <label>كلمة المرور الحالية<input name="current" type="password" required autocomplete="current-password"></label>
            <button class="btn-g">حفظ</button></div></form>
    </section>
</main>

<nav class="cl-tabs" id="tabs"></nav>
<div class="cl-sheet" id="sheet"><div id="sheetBody"></div></div>
<div class="cl-toast" id="toast"></div>

<script>
const PERMS = @json($u->perms), OWNER = @json($u->role === 'owner'), STORES = @json($stores->map(fn ($s) => ['id' => $s->id, 'name' => $s->branch_name ?: $s->name])->values()), PNAMES = @json($perms);
const $ = id => document.getElementById(id), can = p => PERMS.includes(p), tok = document.querySelector('meta[name=csrf-token]').content;
const APPROVER = OWNER || can('approve'), VT = { receipt: 'قبض من', payment: 'صرف لـ', expense: 'مصروف:' };
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const n = v => (+v || 0).toLocaleString('en', { maximumFractionDigits: 2 }), day = d => new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
let store = STORES.length > 1 ? STORES[0].id : 0, toastT; // الفرع الرئيسي (أول فرع) افتراضياً، وتقرير كل الفروع صفحة لوحدها
function toast(m, err) { const t = $('toast'); t.textContent = m; t.className = 'cl-toast' + (err ? ' err' : ''); t.style.display = 'block'; clearTimeout(toastT); toastT = setTimeout(() => t.style.display = 'none', 2600); }
// كل طلب بمهلة 20 ثانية؛ القراية بتتعاد مرة لو الشبكة وقعت، والكتابة ما بتتعادش لوحدها (عشان ما تتسجلش مرتين) وبترجع رسالة واضحة إنها ما اتحفظتش
async function api(url, body) {
    for (let i = 0; ; i++) {
        const ac = new AbortController(), t = setTimeout(() => ac.abort(), 20000);
        let r;
        try { r = await fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tok }, body: JSON.stringify(body), signal: ac.signal } : { headers: { Accept: 'application/json' }, signal: ac.signal }); }
        catch (e) {
            clearTimeout(t);
            if (!body && i < 1) { await new Promise(x => setTimeout(x, 1500)); continue; }
            throw new Error(!navigator.onLine ? 'مفيش إنترنت' + (body ? '، العملية ما اتحفظتش' : '') : (body ? 'العملية ما اتحفظتش: الشبكة ضعيفة أو السيرفر ما ردّش، جرّب تاني' : 'تعذر التحميل: الشبكة ضعيفة، جرّب تاني'));
        }
        clearTimeout(t);
        if (r.status === 401 || r.status === 419) { location.reload(); throw new Error('انتهت الجلسة، ادخل تاني'); }
        if (r.status >= 500 && !body && i < 1) { await new Promise(x => setTimeout(x, 1500)); continue; }
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(j.message || (j.errors && Object.values(j.errors)[0][0]) || (r.status >= 500 ? 'مشكلة في السيرفر' + (body ? '، العملية ما اتحفظتش' : '') + '، جرّب تاني' : 'حدث خطأ'));
        return j;
    }
}
// شريط واضح لما النت يفصل
(() => { const b = document.createElement('div'); b.id = 'offbar'; b.textContent = 'مفيش اتصال بالإنترنت — أي عملية دلوقتي مش هتتحفظ'; b.style.cssText = 'position:fixed;top:0;inset-inline:0;z-index:9999;background:#dc2626;color:#fff;font-weight:800;text-align:center;padding:6px;display:none';
    document.body.appendChild(b); const s = () => b.style.display = navigator.onLine ? 'none' : 'block'; addEventListener('online', s); addEventListener('offline', s); s(); })();
const q = (o = {}) => '?' + new URLSearchParams({ store, ...o });
// رد قديم وصل متأخر (بحث سريع أو تغيير تبويب) ما يكتبش فوق الجديد
const SEQ = {}; const turn = k => { const my = SEQ[k] = (SEQ[k] || 0) + 1; return () => my !== SEQ[k]; };
function sheet(html) { $('sheetBody').innerHTML = html; $('sheet').classList.add('on'); $('sheetBody').querySelector('[data-x]')?.addEventListener('click', closeSheet); }
function closeSheet() { $('sheet').classList.remove('on'); }
$('sheet').onclick = e => { if (e.target.id === 'sheet') closeSheet(); };
const head = t => `<h3>${t}<button type="button" data-x aria-label="إغلاق">✕</button></h3>`;
const empty = t => `<div class="lc-empty">${t}</div>`;

// ===== التبويبات حسب الصلاحيات =====
const TABS = [['home', 'chart-line', 'الرئيسية', 'reports'], ['stock', 'boxes-stacked', 'المخزون', 'stock'], ['acc', 'address-book', 'الحسابات', 'balances'], ['sell', 'cash-register', 'بيع', 'sell'], ['buy', 'cart-flatbed', 'شراء', 'buy'], ['appr', 'clock-rotate-left', 'السجل', null], ...(@json($website) ? [['web', 'globe', 'المتجر', null]] : []), ['more', 'ellipsis', 'المزيد', null]]
    .filter(t => !t[3] || can(t[3]));
const LOAD = { home: loadHome, stock: loadStock, acc: loadParties, counts: loadCounts, appr: loadApprovals, more: loadUsers };
$('tabs').innerHTML = TABS.map(t => `<button data-t="${t[0]}"><i class="fa-solid fa-${t[1]}"></i>${t[2]}</button>`).join('');
// ===== مصروف من الموقع: المدير ← الفرع على طول، المستخدم ← موافقة المدير (خارج درج الكاشير) =====
$('newExp').onclick = () => {
    sheet(`<form id="ef">${head('تسجيل مصروف')}${STORES.length > 1 ? `<label>الفرع<select name="store">${STORES.map(s => `<option value="${s.id}" ${s.id == store ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select></label>` : ''}
        <label>البند<input name="item" required maxlength="120" placeholder="مثال: بنزين، صيانة، نقل"></label>
        <label>المبلغ<input name="amount" type="number" step="0.01" min="0.01" required inputmode="decimal" class="ct-qty" style="height:56px!important;font-size:26px!important"></label>
        <label>ملاحظة<input name="note" maxlength="500"></label>
        <button class="btn-g"><i class="fa-solid fa-paper-plane"></i> ${APPROVER ? 'تسجيل في الفرع' : 'إرسال للمدير'}</button><small style="color:var(--muted);text-align:center">يُسجَّل في مصروفات الفرع باسمك (من الموقع) ويُخصم من الربح، وليس من درج الكاشير.</small></form>`);
    $('ef').onsubmit = async e => {
        e.preventDefault(); const f = e.target, btn = f.querySelector('.btn-g'); btn.disabled = true;
        try { const r = await api('/cloud/api/voucher', { store: f.store ? +f.store.value : (STORES[0] || {}).id, type: 'expense', item: f.item.value, amount: f.amount.value, note: f.note.value }); closeSheet(); toast(r.message + ' ✔'); loadParties(); }
        catch (x) { toast(x.message, 1); btn.disabled = false; }
    };
};
// ===== الموافقات: عمليات المستخدمين العاديين (تحصيل/صرف/مصروف/مرتجع/آجل/خصم) =====
let appr = [];
async function loadApprovals() {
    loadLog();
    if (!APPROVER) return;
    appr = (await api('/cloud/api/approvals')).rows; badge(); $('apCard').hidden = !appr.length;
    $('alist').innerHTML = appr.map((a, i) => `<div class="cl-row" style="align-items:flex-start"><div><b>${a.t === 'voucher' ? (VT[a.kind] || '') + ' ' + esc(a.name) : esc(a.name)}</b>
        <small style="white-space:normal">${a.t === 'order' && a.party ? '<b>' + esc(a.party) + '</b> · ' : ''}${esc(a.by)} · ${esc(a.branch)} · <span class="num">${esc(String(a.at).slice(0, 16))}</span>${a.lines ? '<br>' + esc(a.lines) : ''}${a.discount ? '<br>خصم ' + n(a.discount) : ''}${a.note ? '<br>' + esc(a.note) : ''}</small>
        <div style="display:flex;gap:8px;margin-top:8px"><button class="btn-g sm" data-ok="${i}"><i class="fa-solid fa-check"></i> موافقة</button><button class="btn-w sm" data-no="${i}" style="color:var(--red)">رفض</button></div></div>
        ${a.amount ? `<span class="v">${n(a.amount)}</span>` : ''}</div>`).join('') || empty('لا توجد طلبات بانتظار موافقتك');
}
$('alist').onclick = async e => {
    const ok = e.target.closest('[data-ok]'), no = e.target.closest('[data-no]'); if (!ok && !no) return;
    const a = appr[(ok || no).dataset[ok ? 'ok' : 'no']];
    const reason = no ? prompt('سبب الرفض (يظهر للمستخدم):', '') : null;
    if (no && reason === null) return;
    try { await api('/cloud/api/approvals', { t: a.t, id: a.id, do: ok ? 'approve' : 'reject', reason }); toast(ok ? 'تمت الموافقة، وسيُسجَّل في الفرع خلال ثوانٍ ✔' : 'تم الرفض'); loadApprovals(); }
    catch (x) { toast(x.message, 1); loadApprovals(); }
};
// ===== السجل: عمليات الموقع باليوم (مين عمل إيه ومين وافق) + أرشيف المبيعات (الربح للمدير بس) =====
let logKind = 'ops';
$('logDay').value = day(new Date());
$('logKind').onclick = e => { const b = e.target.closest('button'); if (!b) return; logKind = b.dataset.k; document.querySelectorAll('#logKind button').forEach(x => x.classList.toggle('on', x === b)); loadLog(); };
document.querySelectorAll('[data-ld]').forEach(b => b.onclick = () => { const x = new Date($('logDay').value + 'T12:00:00'); x.setDate(x.getDate() + +b.dataset.ld); $('logDay').value = day(x); loadLog(); });
$('logDay').onchange = () => loadLog();
const ST = { review: ['y', 'بانتظار الموافقة'], sending: ['', 'جارٍ التسجيل في الفرع'], done: ['g', 'تم التسجيل'], rejected: ['r', 'مرفوض'], failed: ['r', 'تعذر التسجيل'] };
const kpi = (t, v, c = '') => `<div class="kpi ${c}"><div><span>${t}</span><b class="num">${v}</b></div></div>`;
async function loadLog() {
    const d0 = $('logDay').value, old = turn('log');
    $('llist').innerHTML = empty('<i class="fa-solid fa-spinner fa-spin"></i>');
    if (logKind === 'ops') {
        const d = await api('/cloud/api/activity' + q({ day: d0 })).catch(x => ({ rows: [], err: x.message }));
        if (old()) return;
        $('lk').innerHTML = kpi('العمليات', d.rows.length) + kpi('بانتظار الموافقة', d.rows.filter(r => r.state === 'review').length, 'y');
        $('llist').innerHTML = d.rows.map(r => { const [c, t] = ST[r.state] || ['', r.state];
            return `<div class="cl-row" style="align-items:flex-start"><div><b>${esc(r.op)} ${esc(r.name)} <span class="pill ${c}">${t}</span></b>
            <small style="white-space:normal"><b>${esc(r.by)}</b>${r.ok_by && r.ok_by !== r.by ? ' · موافقة ' + esc(r.ok_by) : ''}${STORES.length > 1 ? ' · ' + esc(r.branch) : ''} · <span class="num">${esc(String(r.at).slice(11, 16))}</span>
            ${r.note ? '<br>' + esc(r.note) : ''}${r.reason ? '<br><span style="color:var(--red)">' + esc(r.reason) + '</span>' : ''}</small></div>${r.amount ? `<span class="v">${n(r.amount)}</span>` : ''}</div>`; }).join('')
            || empty(esc(d.err || 'لا توجد عمليات من الموقع في هذا اليوم'));
        return;
    }
    const d = await api('/cloud/api/invoices' + q({ day: d0 })).catch(x => ({ rows: [], err: x.message }));
    if (old()) return; invRows = d.rows;
    $('lk').innerHTML = kpi('عدد الفواتير', d.count || 0) + kpi('المبيعات', n(d.sales), 'b') + (d.boss ? kpi('ربح المبيعات', n(d.profit), 'g') : '');
    $('llist').innerHTML = d.rows.map(i => `<div class="cl-row tap" data-inv="${i.id}" style="align-items:flex-start${i.cancelled ? ';opacity:.55' : ''}"><div>
        <b>فاتورة <span class="num">#${esc(i.no)}</span> ${i.cancelled ? '<span class="pill r">ملغاة</span>' : ''}${i.returned ? '<span class="pill y">مرتجع ' + n(i.returned) + '</span>' : ''}${i.due > 0 ? '<span class="pill y">آجل</span>' : ''}</b>
        <small style="white-space:normal">${esc(i.customer || 'عميل نقدي')} · ${esc(i.by || '')}${STORES.length > 1 ? ' · ' + esc(i.branch) : ''} · <span class="num">${esc(String(i.time || '').slice(11, 16))}</span>${d.boss ? ` · ربح <span class="num">${n(i.profit)}</span>` : ''}</small></div>
        <span class="v">${n(i.total)}</span></div>`).join('') || empty(esc(d.err || 'لا توجد فواتير في هذا اليوم'));
}
// تفاصيل الفاتورة: رأس بالرقم والعميل والوقت + جدول أصناف مضغوط (الاسم · الكمية · السعر · الإجمالي) + الإجماليات + زرار مرتجع
let invRows = [];
$('llist').onclick = async e => {
    const r = e.target.closest('[data-inv]'); if (!r) return;
    const i = invRows.find(x => x.id == r.dataset.inv) || {};
    sheet(`<div class="cl-inv">${head('فاتورة <span class="num">#' + esc(i.no) + '</span>')}
        <div class="cl-invh"><span>${esc(i.customer || 'عميل نقدي')}</span><span>${esc(i.by || '')}</span><span class="num">${esc(String(i.time || '').slice(0, 16))}</span>${STORES.length > 1 ? `<span>${esc(i.branch)}</span>` : ''}
            ${i.cancelled ? '<span class="pill r">ملغاة</span>' : ''}${i.due > 0 ? '<span class="pill y">آجل ' + n(i.due) + '</span>' : ''}</div>
        <div id="invl">${empty('<i class="fa-solid fa-spinner fa-spin"></i>')}</div>
        <div class="cl-invt"><span>الإجمالي</span><b class="num">${n(i.total)}</b>${i.returned ? `<span>مرتجع</span><b class="num">${n(i.returned)}</b>` : ''}${i.profit != null ? `<span>الربح</span><b class="num">${n(i.profit)}</b>` : ''}</div>
        ${can('sell') && !i.cancelled ? `<a class="btn-w" href="/cloud/sell?ret=${encodeURIComponent(i.no)}&store=${i.store}"><i class="fa-solid fa-rotate-left"></i> عمل مرتجع على الفاتورة</a>` : ''}</div>`);
    const d = await api('/cloud/api/invoices/' + r.dataset.inv).catch(x => ({ lines: [], err: x.message }));
    $('invl').innerHTML = d.lines.length ? `<table class="cl-it"><thead><tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead><tbody>${d.lines.map(l => `<tr>
        <td>${esc(l.name)}${l.ret ? `<small>رجع ${n(l.ret)}</small>` : ''}${'profit' in l ? `<small>ربح <span class="num">${n(l.profit)}</span></small>` : ''}</td><td class="num">${n(l.qty)}</td><td class="num">${n(l.price)}</td><td class="num"><b>${n(l.total)}</b></td></tr>`).join('')}</tbody></table>`
        : empty(esc(d.err || 'لا توجد أصناف'));
};
// عداد الموافقات على التبويب (كل دقيقة)
const badge = () => { const b = document.querySelector('#tabs [data-t="appr"]'); if (b) b.dataset.n = appr.length || ''; };
if (APPROVER) { const tick = () => api('/cloud/api/approvals').then(d => { appr = d.rows; badge(); }).catch(() => {}); tick(); setInterval(tick, 60000); }

let tab;
function go(t) {
    if (t === 'sell') return location.href = '/cloud/sell'; // شاشة البيع والمرتجع لوحدها (كاميرا وسلة)
    if (t === 'buy') return location.href = '/cloud/buy'; // فاتورة شراء من الموبايل
    tab = t; try { localStorage.setItem('ns.cloudTab', t); } catch (e) {}
    document.querySelectorAll('[data-tab]').forEach(s => s.hidden = s.dataset.tab !== t);
    document.querySelectorAll('#tabs button').forEach(b => b.classList.toggle('on', b.dataset.t === (t === 'counts' ? 'more' : t)));
    LOAD[t]?.();
}
// طابعة الموبايل (بلوتوث على أندرويد، وطباعة المتصفح/PDF على الآيفون): بتتحفظ على التليفون ده
function btDraw() {
    const nm = NSBT.name(), p = NSBT.paper();
    $('btBody').innerHTML = `<div class="cl-row"><div><b>${nm ? esc(nm) : 'مفيش طابعة مربوطة'}</b><small>${NSBT.supported ? 'بلوتوث (طابعة جيب ESC/POS)' : 'الموبايل ده مش بيدعم بلوتوث من المتصفح: الطباعة هتبقى من المتصفح أو PDF'}</small></div></div>
        <label>مقاس الورق<select id="btPaper"><option value="58" ${p === '58' ? 'selected' : ''}>58 مم</option><option value="80" ${p === '80' ? 'selected' : ''}>80 مم</option></select></label>
        <div style="display:flex;gap:8px"><button class="btn-g" id="btLink" style="flex:2"><i class="fa-brands fa-bluetooth-b"></i> ${nm ? 'تغيير الطابعة' : 'ربط طابعة'}</button>${nm ? '<button class="btn-w" id="btTest" style="flex:1">تجربة</button><button class="btn-w" id="btOff" style="flex:1;color:#b91c1c">إلغاء الربط</button>' : ''}</div>
        <small style="color:var(--muted)">لما تكون مربوطة، "حفظ وطباعة" في البيع هيسألك: تطبع هنا ولا في المحل.</small>`;
    $('btPaper').onchange = e => NSBT.paper(e.target.value);
    $('btLink').onclick = async () => { try { toast('اتربطت: ' + await NSBT.connect() + ' ✔'); } catch (x) { if (x.name !== 'NotFoundError') toast(x.message, 1); } btDraw(); };
    $('btTest') && ($('btTest').onclick = () => NSBT.print({ shop: 'NextStore', title: 'تجربة طابعة الموبايل', lines: [{ n: 'صنف تجربة', q: 2, p: '10', t: '20' }], total: '20', footer: 'لو الكلام واضح، الطابعة جاهزة ✔' }).catch(x => toast(x.message, 1)));
    $('btOff') && ($('btOff').onclick = () => { NSBT.forget(); btDraw(); });
}
if (window.NSBT && can('sell')) { $('btCard').hidden = false; btDraw(); }
if (can('reports')) { $('moreMenu').hidden = false; $('goAnalysis').hidden = false; }
if (can('counts')) { $('moreMenu').hidden = false; $('goCounts').onclick = () => go('counts'); } else $('goCounts').hidden = true;
$('tabs').onclick = e => { const b = e.target.closest('button'); if (b) go(b.dataset.t); };
$('stores')?.addEventListener('click', e => { const b = e.target.closest('.chip'); if (!b) return; if (b.hasAttribute('data-all')) return allBranches(); store = +b.dataset.id; shiftId = 0; document.querySelectorAll('#stores .chip').forEach(c => c.classList.toggle('on', c === b)); LOAD[tab]?.(); });

// ===== تقرير كل الفروع: صفحة لوحدها فوق كل حاجة (قراية بس، مفيش أي عملية)، كل فرع بأرقامه + الإجمالي، وX يرجّعك لفرعك =====
async function allBranches(period = 'month') {
    let o = $('allBr');
    if (!o) { o = document.createElement('div'); o.id = 'allBr'; o.style.cssText = 'position:fixed;inset:0;z-index:5000;background:var(--bg,#f1f5f9);overflow:auto;padding:0 0 30px'; document.body.appendChild(o); }
    document.body.style.overflow = 'hidden';
    const today = day(new Date()), P = { today: [today, today, 'النهارده'], month: [today.slice(0, 8) + '01', today, 'الشهر ده'], all: ['', today, 'من البداية'] };
    const bar = `<div style="position:sticky;top:0;background:#17283d;color:#fff;padding:12px 14px;display:flex;align-items:center;gap:10px;z-index:2"><b style="flex:1;font-size:17px"><i class="fa-solid fa-layer-group"></i> تقرير كل الفروع</b><button id="allX" style="background:none;border:0;color:#fff;font-size:24px" aria-label="إغلاق">✕</button></div>
        <div class="cl-seg" style="margin:12px">${Object.entries(P).map(([k, p]) => `<button data-p="${k}" class="${k === period ? 'on' : ''}">${p[2]}</button>`).join('')}</div>`;
    o.innerHTML = bar + '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i></div>';
    const close = () => { o.remove(); document.body.style.overflow = ''; };
    o.onclick = e => { if (e.target.closest('#allX')) return close(); const p = e.target.closest('[data-p]'); if (p) allBranches(p.dataset.p); };
    let d;
    try { d = await api('/cloud/api/branches-report?' + new URLSearchParams({ from: P[period][0], to: P[period][1] })); }
    catch (x) { o.innerHTML = bar + empty(esc(x.message)); return; }
    const L = (t, v, c = '') => `<div class="cl-row"><div><b style="font-weight:700">${t}</b></div><span class="v ${c}">${n(v)}</span></div>`;
    const card = (x, title, main) => `<div class="lc-card" style="margin:0 12px 12px;${main ? 'border:2px solid #17283d' : ''}"><h2 style="${main ? 'background:#17283d;color:#fff' : ''}">${title}${x.synced_until ? `<small style="font-weight:600;opacity:.8">آخر تحديث <span class="num">${esc(String(x.synced_until).slice(0, 16))}</span></small>` : ''}</h2>
        <div class="kpis" style="padding:10px"><div class="kpi b"><i class="fa-solid fa-boxes-stacked"></i><div><span>قيمة المخزون</span><b>${n(x.stock_value)}</b></div></div><div class="kpi g"><i class="fa-solid fa-sack-dollar"></i><div><span>صافي الربح (${P[period][2]})</span><b>${n(x.net)}</b></div></div></div>
        ${L('المبيعات (' + n(x.orders) + ' فاتورة)', x.sales)}${L('المرتجعات', x.returns)}${L('ربح المبيعات', x.profit, 'g')}${L('المصروفات', x.expenses, 'r')}${x.shortage ? L('عجز الجرد', x.shortage, 'r') : ''}${x.surplus ? L('زيادة الجرد', x.surplus, 'g') : ''}
        ${L('النقدية (الدرج والخزن)', x.cash)}${L('ليك عند العملاء', x.receivable, 'g')}${x.customer_credit ? L('للعملاء عندك', x.customer_credit, 'r') : ''}${L('عليك للموردين', x.payable, 'r')}${x.supplier_credit ? L('ليك عند الموردين', x.supplier_credit, 'g') : ''}
        ${L('الأصناف (' + n(x.out) + ' خلصانة)', x.items)}${L('صافي قيمة الفرع (مخزون + نقدية + ليك − عليك)', x.worth, 'b')}</div>`;
    o.innerHTML = bar + d.branches.map(b => card(b, esc(b.name))).join('') + (d.branches.length > 1 ? card(d.total, 'الإجمالي بتاعك (كل الفروع)', true) : '');
}

// ===== الرئيسية =====
// الوردية: الشغالة دلوقتي (أو آخر واحدة اتقفلت) بنفس أرقام ملخص الوردية في المحل، والأسهم/"الورديات السابقة" للي قبلها.
// اليوم: كل الورديات اللي اتفتحت في اليوم ده (وردية الليل اللي بتقفل بعد 12 تبع يومها). الشهر/فترة: بالتاريخ.
let period = 'shift', shiftId = 0, dayVal = day(new Date());
const setPeriod = p => { period = p; document.querySelectorAll('#period button').forEach(x => x.classList.toggle('on', x.dataset.p === p)); $('rangeBar').hidden = p !== 'range'; };
$('period').onclick = e => { const b = e.target.closest('button'); if (!b) return; setPeriod(b.dataset.p); shiftId = 0; if (period === 'day') dayVal = day(new Date());
    if (period === 'range' && !$('rFrom').value) { $('rTo').value = day(new Date()); $('rFrom').value = day(new Date(Date.now() - 6 * 864e5)); } loadHome(); };
$('rGo').onclick = loadHome;
$('shiftBar').onclick = e => {
    const b = e.target.closest('[data-shift]'), dd = e.target.closest('[data-day]');
    if (b) { setPeriod('shift'); shiftId = +b.dataset.shift; loadHome(); }
    else if (dd) { const x = new Date(dayVal + 'T12:00:00'); x.setDate(x.getDate() + +dd.dataset.day); dayVal = day(x); loadHome(); }
    else if (e.target.closest('#allShifts')) shiftHistory();
};
async function shiftHistory() {
    sheet(`<div>${head('الورديات السابقة')}<div class="cl-list" id="shl">${empty('<i class="fa-solid fa-spinner fa-spin"></i>')}</div></div>`);
    const d = await api('/cloud/api/shifts' + q()).catch(x => ({ rows: [], err: x.message }));
    $('shl').innerHTML = d.rows.map(shiftRow).join('') || empty(esc(d.err || 'لا توجد ورديات'));
    $('shl').onclick = e => { const r = e.target.closest('[data-shift]'); if (!r) return; setPeriod('shift'); shiftId = +r.dataset.shift; closeSheet(); loadHome(); };
}
const hm = t => t ? new Date(t.replace(' ', 'T')).toLocaleString('en-GB', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit', hour12: true }) : '';
const shiftRow = s => `<div class="cl-row tap" data-shift="${s.id}"><div><b>وردية <span class="num">#${esc(s.no)}</span>${STORES.length > 1 ? ' · ' + esc(s.branch) : ''} <span class="pill ${s.open ? 'g' : ''}">${s.open ? 'مفتوحة' : 'مقفولة'}</span></b>
    <small>من <span class="num">${esc(hm(s.started_at))}</span> (${esc(s.started_by || '')})${s.open ? '' : ` إلى <span class="num">${esc(hm(s.ended_at))}</span>`}</small></div><i class="fa-solid fa-chevron-left" style="color:#94a3b8"></i></div>`;
function shiftBar(list, fallback) {
    $('shiftBar').hidden = !['shift', 'day'].includes(period);
    if (period === 'day') {
        const today = dayVal >= day(new Date());
        $('shiftBar').innerHTML = `<div class="cl-row"><button class="btn-w sm" data-day="-1" title="اليوم السابق"><i class="fa-solid fa-chevron-right"></i></button>
            <div style="text-align:center"><b>${esc(new Date(dayVal + 'T12:00:00').toLocaleDateString('ar-EG-u-nu-latn', { weekday: 'long', day: 'numeric', month: 'long' }))}</b>
            <small>${fallback ? 'الفرع لسه ما بيرفعش الورديات: الأرقام بتاريخ الفاتورة' : list.length ? `كل ورديات اليوم (${list.length}) من أول ما اتفتحت لآخرها` : 'مفيش ورديات اتفتحت في اليوم ده'}</small></div>
            <button class="btn-w sm" data-day="1" ${today ? 'disabled' : ''} title="اليوم التالي"><i class="fa-solid fa-chevron-left"></i></button></div>` + list.map(shiftRow).join('');
        return;
    }
    if (period !== 'shift') return;
    const one = list.length === 1;
    $('shiftBar').innerHTML = list.map(s => `<div class="cl-row">
        ${one ? `<button class="btn-w sm" ${s.prev ? `data-shift="${s.prev}"` : 'disabled'} title="الوردية السابقة"><i class="fa-solid fa-chevron-right"></i></button>` : ''}
        <div><b>وردية <span class="num">#${esc(s.no)}</span>${STORES.length > 1 ? ' · ' + esc(s.branch) : ''} <span class="pill ${s.open ? 'g' : ''}">${s.open ? 'مفتوحة' : 'مقفولة'}</span></b>
        <small>من <span class="num">${esc(hm(s.started_at))}</span> (${esc(s.started_by || '')})${s.open ? '' : ` إلى <span class="num">${esc(hm(s.ended_at))}</span> (${esc(s.ended_by || '')})`}</small></div>
        ${one ? `<button class="btn-w sm" ${s.next ? `data-shift="${s.next}"` : 'disabled'} title="الوردية التالية"><i class="fa-solid fa-chevron-left"></i></button>` : ''}</div>`).join('')
        || empty('لم تُرفع ورديات من الفرع بعد');
    if (list.length > 1) $('shiftBar').insertAdjacentHTML('beforeend', '<div class="lc-empty" style="padding:8px!important">اختر فرعاً من الأعلى للتنقل بين وردياته</div>');
    $('shiftBar').insertAdjacentHTML('beforeend', '<button class="cl-more" id="allShifts"><i class="fa-solid fa-clock-rotate-left"></i> الورديات السابقة</button>');
}
function range() {
    const t = new Date(), d = new Date();
    if (period === 'month') d.setDate(1);
    return [day(d), day(t)];
}
async function loadHome() {
    const old = turn('home');
    const [from, to] = period === 'range' ? [$('rFrom').value, $('rTo').value] : range();
    let d = await api('/cloud/api/summary' + q(period === 'shift' ? { mode: 'shift', shift: shiftId || '' } : period === 'day' ? { mode: 'shift', day: dayVal } : { from, to }));
    let fallback = false;
    if (['shift', 'day'].includes(period) && !(d.shifts || []).length && !shiftId) { // مفيش ورديات: الفرع لسه على نسخة ما بترفعش الورديات ← بتاريخ الفاتورة
        if (period === 'shift') setPeriod('day');
        fallback = !(await api('/cloud/api/shifts' + q()).catch(() => ({ rows: [] }))).rows.length;
        if (fallback) d = await api('/cloud/api/summary' + q({ from: dayVal, to: dayVal }));
    }
    if (old()) return;
    shiftBar(d.shifts || [], fallback);
    const k = [['g', 'sack-dollar', 'المبيعات', d.sales], ['b', 'receipt', 'الفواتير', d.orders], ['g', 'chart-line', 'ربح المبيعات', d.profit], ['y', 'money-bill-wave', 'المصروفات', d.expenses],
        ['r', 'arrow-down', 'عجز الجرد', d.shortage], ['g', 'arrow-up', 'زيادة الجرد', d.surplus], [d.net < 0 ? 'r' : 'g', 'scale-balanced', 'صافي الربح الحقيقي', d.net], ['b', 'boxes-stacked', 'قيمة المخزون', d.stock_value],
        ['r', 'rotate-left', 'المرتجعات', d.returns], ['b', 'hand-holding-dollar', 'لنا عند العملاء', d.receivable], ['r', 'truck', 'علينا للموردين', d.payable]];
    $('kpis').innerHTML = k.map(x => `<div class="kpi ${x[0]}"><i class="fa-solid fa-${x[1]}"></i><div><span>${x[2]}</span><b>${n(x[3])}</b></div></div>`).join('');
    $('branches').innerHTML = d.branches.map(b => `<div class="cl-row"><div><b>${esc(b.name)} ${b.stale ? '<span class="pill r">غير متصل</span>' : ''}</b>
        <small>${b.orders} فاتورة · صافي ${n(b.profit - b.expenses - b.shortage + b.surplus)} · ${b.synced_until ? 'البيانات حتى <span class="num">' + esc(b.synced_until.slice(0, 16)) + '</span>' : 'لم يرفع بيانات بعد'}</small></div><span class="v">${n(b.sales)}</span></div>`).join('') || empty('لا توجد فروع');
    $('top').innerHTML = d.top.map((t, i) => `<div class="cl-row"><div><b>${i + 1}. ${esc(t.name)}</b><small>الكمية <span class="num">${n(t.q)}</span></small></div><span class="v">${n(t.t)}</span></div>`).join('') || empty('لا توجد مبيعات في هذه الفترة');
    const sn = @json($stores->mapWithKeys(fn ($s) => [$s->store_uuid => $s->branch_name ?: $s->name]));
    $('cash').innerHTML = d.cash.map(c => `<div class="cl-row"><div><b>${esc(c.name)}</b>${STORES.length > 1 ? `<small>${esc(sn[c.store_uuid] || '')}</small>` : ''}</div><span class="v">${n(c.balance)}</span></div>`).join('') || empty('—');
}

// ===== المخزون: أصناف + نواقص + ضبط الحد الأدنى + تقارير، وبطارية لكل صنف (خضرا تمام / صفرا قرّب يخلص / حمرا خلص) =====
let sT, smode = 'items', sfilt = '', edits = new Map(), minRows = [], sRows = [];
const CAN_ADJ = can('adjust') && APPROVER, CAN_ITEMS = can('items') && APPROVER, curStore = () => store || (STORES[0] || {}).id;
const BAT = { ok: ['battery-full', '#119744', 'تمام'], low: ['battery-quarter', '#d97706', 'قرّب يخلص'], out: ['battery-empty', '#dc2626', 'خلص'] };
const bat = s => `<i class="fa-solid fa-${BAT[s][0]}" style="color:${BAT[s][1]};font-size:20px" title="${BAT[s][2]}"></i>`;
if (!can('minstock')) $('mbtn').remove();
$('sq').oninput = () => { clearTimeout(sT); sT = setTimeout(loadStock, 250); };
$('sseg').onclick = e => { const b = e.target.closest('[data-m]'); if (!b) return; if (edits.size) minFlush(); edits.clear(); smode = b.dataset.m; sfilt = smode === 'min' ? 'nomin' : ''; document.querySelectorAll('#sseg button').forEach(x => x.classList.toggle('on', x === b)); loadStock(); };
$('schips').onclick = e => { const c = e.target.closest('[data-f]'); if (!c) return; sfilt = c.dataset.f; loadStock(); };
const sst = (qty, min) => qty <= 0 ? 'out' : (min > 0 && qty <= min ? 'low' : 'ok');
async function loadStock() {
    const old = turn('stock');
    const items = smode === 'items';
    $('skpis').hidden = !items; $('sbar').hidden = smode === 'rep'; $('schips').hidden = smode !== 'min'; $('sfoot').hidden = true;
    if (items) {
        const d = await api('/cloud/api/stock' + q({ q: $('sq').value.trim() }));
        if (old()) return;
        $('sval').textContent = d.value === null ? '—' : n(d.value); $('scount').textContent = n(d.total);
        sRows = d.rows.map(r => ({ i: r.i, store: r.store, n: r.name, q: r.qty, locs: r.locs, b: r.barcode, p: r.price, u: r.unit }));
        return $('slist').innerHTML = d.rows.map((r, k) => `<div class="cl-row ${CAN_ADJ || CAN_ITEMS ? 'tap' : ''}" data-ia="${k}"><div><b>${esc(r.name)}</b><small>${r.barcode ? '<span class="num">' + esc(r.barcode) + '</span> · ' : ''}${r.branches.length > 1 ? r.branches.map(b => esc(b.n) + ' <span class="num">' + n(b.q) + '</span>').join(' · ') : 'سعر البيع <span class="num">' + n(r.price) + '</span>'}</small></div>
            <span class="v" style="display:flex;gap:8px;align-items:center">${n(r.qty)}${bat(sst(r.qty, r.short ? Infinity : 0))}</span></div>`).join('') + (d.total > d.rows.length ? `<div class="lc-empty">يظهر ${d.rows.length} من ${n(d.total)}، ابحث بالاسم</div>` : '') || empty('لا توجد أصناف');
    }
    if (STORES.length > 1 && !store) return $('slist').innerHTML = empty('اختر الفرع من فوق');
    const d = await api('/cloud/api/minstock' + q({ q: $('sq').value.trim(), f: smode === 'short' ? 'short' : smode === 'rep' ? 'short' : sfilt }));
    if (old()) return;
    if (smode === 'rep') return stockReport(d);
    if (smode === 'min') {
        const C = d.count, chip = (f, t, c) => `<button class="chip ${sfilt === f ? 'on' : ''}" data-f="${f}">${t} <b class="num">${c}</b></button>`;
        $('schips').innerHTML = chip('', 'الكل', C.total) + chip('nomin', 'بدون حد', C.nomin) + chip('low', 'قرّب يخلص', C.low) + chip('out', 'خلص', C.out);
        minRows = d.rows; minLoadQueue(); drawMin(d); if (edits.size) minFlush(); return; // تعديلات قديمة ما اتبعتتش ← تتبعت دلوقتي
    }
    sRows = d.rows.map(r => ({ i: r.i, store: d.store, n: r.n, q: r.q }));
    $('slist').innerHTML = d.rows.map((r, k) => `<div class="cl-row ${CAN_ADJ ? 'tap' : ''}" data-ia="${k}"><div><b>${esc(r.n)}</b><small>${r.b ? '<span class="num">' + esc(r.b) + '</span> · ' : ''}${r.m ? 'الحد الأدنى <span class="num">' + n(r.m) + '</span>' : 'من غير حد أدنى'}</small></div><span class="v" style="display:flex;gap:8px;align-items:center">${n(r.q)}${bat(r.s)}</span></div>`).join('')
        + (d.total > d.rows.length ? `<div class="lc-empty">يظهر ${d.rows.length} من ${n(d.total)}، ابحث بالاسم</div>` : '') || empty('مفيش نواقص دلوقتي ✔');
}
function drawMin(d) {
    $('slist').innerHTML = minRows.map((r, k) => { const m = edits.has(r.i) ? edits.get(r.i) : r.m;
        return `<div class="cl-row" data-k="${k}"><div style="min-width:0"><b>${esc(r.n)}</b><small><span class="num">${n(r.q)}</span> ${esc(r.u || '')} ${r.b ? '· <span class="num">' + esc(r.b) + '</span>' : ''}</small></div>
        <span style="display:flex;gap:6px;align-items:center"><span data-bat>${bat(sst(r.q, m))}</span><button class="btn-w sm" data-d="-1" style="width:34px;padding:0">−</button><input class="num" data-m inputmode="decimal" value="${m || ''}" placeholder="0" style="width:62px;height:36px;text-align:center;font-weight:800"><button class="btn-w sm" data-d="1" style="width:34px;padding:0">+</button></span></div>`; }).join('')
        + (d && d.total > minRows.length ? `<div class="lc-empty">يظهر ${minRows.length} من ${n(d.total)}، ابحث بالاسم</div>` : '') || empty('لا توجد أصناف');
    minFoot();
}
// الحد الأدنى بيتحفظ لوحده بعد ثانية من آخر تعديل؛ التعديلات بتتحفظ على التليفون الأول (لو النت فصل أو الصفحة اتقفلت بتتبعت بعدين)، وكل سطر عليه حالته
const minKey = () => 'ns.minq.' + (STORES.length > 1 ? store : (STORES[0] || {}).id);
let minT, minBusy = false, minErr = '';
const minStore = () => { try { localStorage.setItem(minKey(), JSON.stringify([...edits])); } catch (e) {} };
function minLoadQueue() { try { (JSON.parse(localStorage.getItem(minKey()) || '[]') || []).forEach(([i, m]) => edits.set(+i, +m)); } catch (e) {} }
function minSet(k, v) { const r = minRows[k]; v = Math.max(0, +v || 0); v === r.m ? edits.delete(r.i) : edits.set(r.i, v); const row = $('slist').querySelector(`[data-k="${k}"]`); row.querySelector('[data-bat]').innerHTML = bat(sst(r.q, v)); row.querySelector('[data-m]').value = v || ''; minStore(); minErr = ''; minFoot(); clearTimeout(minT); minT = setTimeout(minFlush, 1200); }
function minFoot() {
    $('sfoot').hidden = !edits.size && !minBusy;
    $('sfn').innerHTML = minBusy ? '<i class="fa-solid fa-spinner fa-spin"></i> بيتحفظ…' : minErr ? `<span style="color:#dc2626">✕ ما اتحفظش (${edits.size}): ${esc(minErr)}</span>` : `${edits.size} صنف هيتحفظ لوحده`;
    $('sfs').innerHTML = minErr ? '<i class="fa-solid fa-rotate"></i> إعادة' : '<i class="fa-solid fa-floppy-disk"></i> حفظ الآن';
}
async function minFlush() {
    clearTimeout(minT); if (minBusy || !edits.size) return;
    minBusy = true; minFoot();
    const snap = new Map(edits);
    try {
        const r = await api('/cloud/api/minstock', { store: STORES.length > 1 ? store : (STORES[0] || {}).id, items: [...snap].map(([i, m]) => ({ i, m })) });
        snap.forEach((m, i) => { const x = minRows.find(y => y.i === i); if (x) x.m = m; if (edits.get(i) === m) edits.delete(i); }); // اللي اتعدّل تاني وهو بيتحفظ يفضل مستني
        minErr = ''; minStore(); toast('اتحفظ الحد الأدنى لـ ' + r.saved + ' صنف ✔');
    } catch (x) { minErr = x.message; toast('الحد الأدنى ما اتحفظش: ' + x.message, 1); }
    minBusy = false; minFoot(); if (edits.size && !minErr) minT = setTimeout(minFlush, 800);
}
window.addEventListener('online', () => { if (edits.size) minFlush(); });
window.addEventListener('beforeunload', e => { if (edits.size) { minStore(); e.preventDefault(); e.returnValue = ''; } });
$('slist').addEventListener('click', e => { const b = e.target.closest('[data-d]'); if (!b || smode !== 'min') return; const k = +b.closest('[data-k]').dataset.k, r = minRows[k]; minSet(k, (edits.has(r.i) ? edits.get(r.i) : r.m) + +b.dataset.d); });
$('slist').addEventListener('change', e => { if (smode === 'min' && e.target.matches('[data-m]')) minSet(+e.target.closest('[data-k]').dataset.k, e.target.value); });
// ===== تسوية رصيد لحظية أو حذف صنف (للمالك/المعتمد): من غير جرد ولا قفل، والفرع بيطبّقها بالفرق عن اللي شافه فالبيع/الشراء اللي في الأثناء ما بيضيعش =====
$('slist').addEventListener('click', e => { const r = e.target.closest('[data-ia]'); if (!r || !(CAN_ADJ || CAN_ITEMS) || smode === 'min' || smode === 'rep') return; itemSheet(sRows[+r.dataset.ia]); });
async function adjustCall(body, url = '/cloud/api/item-adjust') {
    let s = await api(url, { ...body, request_id: crypto.randomUUID() });
    for (let i = 0; i < 60 && ['pending', 'sent'].includes(s.status); i++) { await new Promise(r => setTimeout(r, i < 10 ? 800 : 2500)); s = await api('/cloud/api/orders/' + s.id).catch(() => s); }
    return s;
}
function itemSheet(r) {
    if (r && !r.i && r.locs && r.locs.length > 1) { // الصنف في أكتر من فرع: اختار الفرع اللي هتعدّل فيه
        sheet(`<div>${head(esc(r.n))}<small style="display:block;margin:6px 0 10px;color:var(--muted);font-weight:700">الصنف ده موجود في أكتر من فرع، اختار الفرع:</small><div class="cl-list">${r.locs.map((l, k) => `<div class="cl-row tap" data-loc="${k}"><div><b>${esc(l.b)}</b></div><span class="v">${n(l.q)}</span></div>`).join('')}</div></div>`);
        $('sheetBody').onclick = e => { const x = e.target.closest('[data-loc]'); if (x) { const l = r.locs[+x.dataset.loc]; itemSheet({ i: l.i, store: l.store, n: r.n + ' — ' + l.b, q: l.q }); } };
        return;
    }
    if (!r || !r.i) return toast('اختر الفرع من فوق الأول', 1);
    if (!CAN_ADJ) return itemForm(r);
    sheet(`<form id="af">${head(esc(r.n))}${CAN_ITEMS ? '<button type="button" class="btn-w" id="aedit">تعديل بيانات الصنف (الاسم/الباركود/السعر)</button>' : ''}<div style="text-align:center"><small style="color:var(--muted);font-weight:700">الرصيد دلوقتي</small><div class="num" style="font:900 34px Arial;color:${r.q <= 0 ? '#dc2626' : '#119744'}">${n(r.q)}</div></div>
        <label>الرصيد الفعلي (اللي على الرف)<input id="aq" class="ct-qty" type="number" inputmode="decimal" min="0" step="any" value="${r.q > 0 ? r.q : 0}"></label>
        <div style="display:flex;gap:8px"><button type="button" class="btn-w" id="az" style="flex:1">صفّر الرصيد</button><button class="btn-g" style="flex:2"><i class="fa-solid fa-scale-balanced"></i> تسوية الرصيد</button></div>
        <small style="color:var(--muted);text-align:center">بتتسجل زيادة أو عجز بالتكلفة في تقارير الجرد، وبتتطبق على الرصيد الحالي في الفرع من غير جرد ولا قفل بيع.</small>
        <button type="button" class="btn-w" id="adel" style="color:#b91c1c;border-color:#fecaca" ${r.q != 0 ? 'disabled' : ''}><i class="fa-solid fa-trash"></i> حذف الصنف${r.q != 0 ? ' (سوّي الرصيد لصفر الأول)' : ''}</button></form>`);
    setTimeout(() => $('aq').select(), 30);
    const run = async (body, ask) => { if (ask && !confirm(ask)) return; const b = $('af').querySelectorAll('button'); b.forEach(x => x.disabled = true);
        try { const s = await adjustCall({ store: r.store, item: r.i, ...body }), m = (s.result || {}).message;
            if (s.status === 'done') { closeSheet(); toast((m || 'تم') + ' ✔'); loadStock(); } else { toast(s.status === 'failed' ? (m || 'الفرع رفض العملية') : 'الأمر وصل وهيتنفذ أول ما الفرع يتصل', s.status === 'failed'); b.forEach(x => x.disabled = false); } }
        catch (x) { toast(x.message, 1); b.forEach(y => y.disabled = false); } };
    $('az').onclick = () => { $('aq').value = 0; };
    if ($('aedit')) $('aedit').onclick = () => itemForm(r);
    $('af').onsubmit = e => { e.preventDefault(); const v = +$('aq').value; if (!(v >= 0)) return toast('اكتب الرصيد', 1); run({ action: 'set', qty: v, seen: r.q }, v === r.q ? null : `تسوية رصيد "${r.n}" من ${n(r.q)} إلى ${n(v)}؟`); };
    $('adel').onclick = () => run({ action: 'delete' }, `حذف الصنف "${r.n}" نهائياً من المخزن؟`);
}
// ===== إدارة الفرع من الموبايل (للمالك/المعتمد): صنف جديد/تعديل، الخزائن، قفل الوردية ← الفرع بينفذها بكود البرنامج =====
async function branchOp(body, form) {
    const b = form ? form.querySelectorAll('button') : []; b.forEach(x => x.disabled = true);
    try { const s = await adjustCall({ store: body.store || curStore(), ...body }, '/cloud/api/branch-op'), m = (s.result || {}).message;
        if (s.status === 'done') { closeSheet(); toast((m || 'تم') + ' ✔'); return true; }
        toast(s.status === 'failed' ? (m || 'الفرع رفض العملية') : 'الأمر وصل وهيتنفذ أول ما الفرع يتصل', s.status === 'failed');
    } catch (x) { toast(x.message, 1); }
    b.forEach(x => x.disabled = false); return false;
}
const UNITS = ['قطعة', 'كيلو', 'لتر', 'علبة', 'كرتونة', 'باكت'];
function itemForm(r) {
    r = r || {}; const st = r.store || curStore();
    if (!st) return toast('اختر الفرع من فوق الأول', 1);
    sheet(`<form id="itf">${head(r.i ? 'تعديل صنف' : 'صنف جديد')}
        <label>اسم الصنف<input id="itn" required maxlength="200" value="${esc(r.n || '')}"></label>
        <label>الباركود<input id="itb" class="num" inputmode="numeric" maxlength="60" value="${esc(r.b || '')}" placeholder="اختياري"></label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px"><label>الوحدة<select id="itu">${[...new Set([...(r.u ? [r.u] : []), ...UNITS])].map(u => `<option ${u === (r.u || 'قطعة') ? 'selected' : ''}>${u}</option>`).join('')}</select></label>
        <label>سعر البيع<input id="itp" class="num" inputmode="decimal" required value="${r.p ?? ''}"></label>
        <label>سعر الشراء<input id="itc" class="num" inputmode="decimal" placeholder="${r.i ? 'زي ما هو' : '0'}"></label>
        <label>الحد الأدنى<input id="itm" class="num" inputmode="decimal" placeholder="${r.i ? 'زي ما هو' : '0'}"></label></div>
        <button class="btn-g">${r.i ? 'حفظ التعديل' : 'تسجيل الصنف'}</button>
        <small style="color:var(--muted);text-align:center">بيتسجل في مخزن الفرع خلال ثوانٍ${r.i ? '، والكمية والعبوات زي ما هي' : ' برصيد صفر (الكمية بتدخل بفاتورة شراء أو تسوية)'}.</small></form>`);
    setTimeout(() => $('itn').focus(), 30);
    $('itf').onsubmit = async e => { e.preventDefault();
        const num = id => $(id).value.trim() === '' ? undefined : +$(id).value, body = { kind: 'item', store: st, name: $('itn').value.trim(), barcode: $('itb').value.trim(), unit: $('itu').value, price: num('itp'), cost: num('itc'), min: num('itm') };
        if (r.i) body.item = r.i;
        if (!(body.price >= 0)) return toast('اكتب سعر البيع', 1);
        if (await branchOp(body, $('itf'))) loadStock(); };
}
$('newItem').onclick = () => itemForm();
async function safesSheet() {
    const st = curStore(); if (!st) return toast('اختر الفرع من فوق الأول', 1);
    sheet(`<div>${head('الخزائن')}${empty('<i class="fa-solid fa-spinner fa-spin"></i>')}</div>`);
    let d; try { d = await api('/cloud/api/safes' + q({ store: st })); } catch (x) { return toast(x.message, 1); }
    const act = d.safes.filter(x => x.status !== 'موقوف'), T = { deposit: 'إيداع', withdraw: 'سحب', transfer: 'تحويل' };
    sheet(`<div>${head('الخزائن')}<div class="cl-list">${d.drawer !== null && d.shift ? `<div class="cl-row"><div><b>درج الكاشير</b><small>الوردية المفتوحة (المفروض في الدرج)</small></div><span class="v">${n(d.drawer)}</span></div>` : ''}
        ${act.map((x, k) => `<div class="cl-row tap" data-sf="${k}"><div><b>${esc(x.name)}</b><small>${esc(x.type || '')}</small></div><span class="v" ${x.balance < 0 ? 'style="color:#dc2626"' : ''}>${n(x.balance)}</span></div>`).join('') || empty('لا توجد خزائن')}</div>
        ${can('safes') ? '<button class="btn-w" id="sfAdd" style="width:100%;margin-top:10px">خزنة جديدة</button>' : ''}
        <small style="display:block;margin-top:8px;color:var(--muted);text-align:center">الأرصدة لحد آخر رفع من الفرع${d.synced ? ' (' + esc(String(d.synced).slice(0, 16)) + ')' : ''}${can('safes') ? '، دوس على خزنة للإيداع أو السحب أو التحويل' : ''}.</small></div>`);
    if (!can('safes')) return;
    $('sfAdd').onclick = () => { sheet(`<form id="sfa">${head('خزنة جديدة')}<label>الاسم<input id="sfn2" required maxlength="80"></label><label>النوع<select id="sft"><option>خزينة</option><option>بنك</option><option>محفظة</option></select></label><button class="btn-g">إضافة</button></form>`);
        $('sfa').onsubmit = async e => { e.preventDefault(); if (await branchOp({ kind: 'safe', action: 'add', name: $('sfn2').value.trim(), type: $('sft').value }, $('sfa'))) setTimeout(safesSheet, 300); }; };
    $('sheetBody').onclick = e => { const row = e.target.closest('[data-sf]'); if (!row) return; const x = act[+row.dataset.sf];
        sheet(`<form id="stx">${head(esc(x.name) + ' <span class="num" style="font-weight:500">' + n(x.balance) + '</span>')}<div class="cl-seg" id="stt">${Object.entries(T).map(([k, t], i) => `<button type="button" data-t="${k}" class="${i ? '' : 'on'}">${t}</button>`).join('')}</div>
            <label id="sttoL" hidden>إلى خزنة<select id="stto">${act.filter(y => y.id !== x.id).map(y => `<option value="${y.id}">${esc(y.name)}</option>`).join('')}</select></label>
            <label>المبلغ<input id="sta" class="num ct-qty" inputmode="decimal" required></label><label>البيان<input id="stn" maxlength="200" placeholder="اختياري"></label><button class="btn-g">تسجيل</button></form>`);
        let t = 'deposit'; setTimeout(() => $('sta').focus(), 30);
        $('stt').onclick = ev => { const b = ev.target.closest('[data-t]'); if (!b) return; t = b.dataset.t; $('stt').querySelectorAll('button').forEach(y => y.classList.toggle('on', y === b)); $('sttoL').hidden = t !== 'transfer'; };
        $('stx').onsubmit = async ev => { ev.preventDefault(); const a = +$('sta').value; if (!(a > 0)) return toast('اكتب المبلغ', 1);
            if (t === 'transfer' && !$('stto').value) return toast('مفيش خزنة تانية تحوّل لها', 1);
            if (!confirm(`${T[t]} ${n(a)} ${t === 'deposit' ? 'في' : 'من'} "${x.name}"؟`)) return;
            if (await branchOp({ kind: 'safe', action: 'tx', type: t, safe: x.id, to: t === 'transfer' ? +$('stto').value : undefined, amount: a, note: $('stn').value.trim() }, $('stx'))) setTimeout(safesSheet, 300); }; };
}
async function shiftSheet() {
    const st = curStore(); if (!st) return toast('اختر الفرع من فوق الأول', 1);
    let d; try { d = await api('/cloud/api/safes' + q({ store: st })); } catch (x) { return toast(x.message, 1); }
    if (!d.shift) return sheet(`<div>${head('قفل الوردية')}${empty('مفيش وردية مفتوحة في الفرع دلوقتي')}</div>`);
    sheet(`<form id="shf">${head('قفل الوردية ' + d.shift.no)}<div class="cl-list"><div class="cl-row"><div><b>اتفتحت</b><small>${esc(d.shift.started_by || '')}</small></div><span class="v num" style="font-size:13px">${esc(String(d.shift.started_at || '').slice(0, 16))}</span></div>
        ${d.drawer !== null ? `<div class="cl-row"><div><b>المفروض في الدرج</b><small>لحد آخر رفع، والفرع بيحسبه تاني وقت القفل</small></div><span class="v">${n(d.drawer)}</span></div>` : ''}</div>
        <label>اللي في الدرج فعلاً<input id="shc" class="num ct-qty" inputmode="decimal" placeholder="فاضي = زي المفروض"></label><label>ملاحظة<input id="shn" maxlength="200" placeholder="اختياري"></label>
        <button class="btn-g" style="background:#dc2626;border-color:#dc2626">قفل الوردية</button><small style="color:var(--muted);text-align:center">الكاشير اللي فاتح في الفرع هيطلع ويدخل تاني فتتفتح وردية جديدة.</small></form>`);
    $('shf').onsubmit = async e => { e.preventDefault(); const c = $('shc').value.trim();
        if (!confirm('قفل الوردية ' + d.shift.no + ' في الفرع دلوقتي؟')) return;
        await branchOp({ kind: 'shift', shift: d.shift.id, counted: c === '' ? undefined : +c, note: $('shn').value.trim() }, $('shf')); };
}
if (CAN_ITEMS) $('newItem').hidden = false;
if (APPROVER && can('safes')) { $('moreMenu').hidden = false; $('goSafes').hidden = false; $('goSafes').onclick = safesSheet; }
if (APPROVER && can('shift')) { $('moreMenu').hidden = false; $('goShift').hidden = false; $('goShift').onclick = shiftSheet; }
$('sfc').onclick = () => { if (!confirm('تلغي التعديلات اللي ما اتحفظتش؟')) return; edits.clear(); minErr = ''; minStore(); drawMin(); };
$('sfs').onclick = () => minFlush();
function stockReport(d) {
    const C = d.count, ok = C.total - C.out - C.low, k = (ic, c, t, v) => `<div class="kpi ${c}"><i class="fa-solid fa-${ic}"></i><div><span>${t}</span><b>${n(v)}</b></div></div>`;
    $('slist').innerHTML = `<div class="kpis" style="margin-bottom:12px">${k('battery-full', 'g', 'تمام', ok)}${k('battery-quarter', '', 'قرّب يخلص', C.low)}${k('battery-empty', 'r', 'خلص', C.out)}${k('circle-question', '', 'من غير حد أدنى', C.nomin)}</div>`
        + (d.rows.length ? `<div class="lc-card"><h2><i class="fa-solid fa-triangle-exclamation"></i> النواقص (${n(d.total)})</h2>` + d.rows.slice(0, 40).map(r => `<div class="cl-row"><div><b>${esc(r.n)}</b><small>${r.m ? 'الحد الأدنى <span class="num">' + n(r.m) + '</span>' : 'من غير حد أدنى'}</small></div><span class="v" style="display:flex;gap:8px;align-items:center">${n(r.q)}${bat(r.s)}</span></div>`).join('') + '</div>' : empty('مفيش نواقص ✔'))
        + (C.nomin && can('minstock') ? `<button class="btn-w" style="width:100%;margin-top:12px" id="goMin"><i class="fa-solid fa-sliders"></i> حدد الحد الأدنى لـ ${n(C.nomin)} صنف</button>` : '');
    $('goMin') && ($('goMin').onclick = () => $('mbtn').click());
}
// ===== الحسابات والتحصيل =====
let kind = 'customer', pT, parties = [];
$('kind').onclick = e => { const b = e.target.closest('button'); if (!b) return; kind = b.dataset.k; document.querySelectorAll('#kind button').forEach(x => x.classList.toggle('on', x === b)); loadParties(); };
$('pq').oninput = () => { clearTimeout(pT); pT = setTimeout(loadParties, 250); };
const VS = { review: ['y', 'بانتظار موافقة المدير'], pending: ['y', 'في انتظار الفرع'], sent: ['b', 'وصل للفرع'], approved: ['g', 'سُجِّل في الفرع'], rejected: ['r', 'مرفوض'] };
async function loadParties() {
    const old = turn('parties'), d = await api('/cloud/api/parties' + q({ kind, q: $('pq').value.trim() }));
    if (old()) return;
    parties = d.rows;
    const tot = d.rows.reduce((s, p) => s + (p.balance > 0 ? p.balance : 0), 0);
    $('pk').innerHTML = `<div class="kpi ${kind === 'customer' ? 'b' : 'r'}"><i class="fa-solid fa-${kind === 'customer' ? 'hand-holding-dollar' : 'truck'}"></i><div><span>${kind === 'customer' ? 'مستحق لنا' : 'مستحق علينا'} (الظاهرين)</span><b>${n(tot)}</b></div></div>`;
    $('plist').innerHTML = d.rows.map((p, i) => `<div class="cl-row ${can('collect') ? 'tap' : ''}" data-i="${i}"><div><b>${esc(p.name)}</b><small>${STORES.length > 1 ? esc(p.branch) + ' · ' : ''}<span class="num">${esc(p.phone || '')}</span></small></div>
        <span class="v ${p.balance > 0 ? (kind === 'customer' ? 'g' : 'r') : ''}" style="text-align:center">${n(Math.abs(p.balance))}<small style="display:block;font:700 11px Cairo">${side(p)}</small></span>${can('collect') ? '<i class="fa-solid fa-chevron-left" style="color:#94a3b8"></i>' : ''}</div>`).join('') || empty('لا توجد أرصدة');
    $('newExp').hidden = !can('expense');
    if (can('expense')) { $('moreMenu').hidden = false; $('goExp').hidden = false; $('goExp').onclick = () => $('newExp').click(); }
    $('vlist').innerHTML = d.vouchers.map(v => `<div class="cl-row"><div><b>${VT[v.type] || ''} ${esc(v.party_name)}</b><small>${esc(v.created_by || '')}${v.approved_by && v.approved_by !== v.created_by ? ' · موافقة ' + esc(v.approved_by) : ''}${v.reject_reason ? ' · <span class="txt-r">' + esc(v.reject_reason) + '</span>' : ''} · <span class="num">${esc(String(v.created_at).slice(0, 16))}</span></small></div>
        <span class="v">${n(v.amount)}</span><span class="pill ${(VS[v.status] || [''])[0]}">${(VS[v.status] || [, v.status])[1]}</span></div>`).join('') || empty('لا توجد سندات بعد');
}
// عميل: موجب = عليه (لينا عنده)، سالب = ليه. مورد: موجب = علينا، سالب = لينا
const side = p => !p.balance ? '' : p.kind === 'customer' ? (p.balance > 0 ? 'عليه' : 'له') : (p.balance > 0 ? 'علينا' : 'لنا');
// الرصيد بعد السند: قبض من عميل بيقلل اللي عليه، وصرف لعميل بيزوّده؛ صرف لمورد بيقلل اللي علينا، وقبض منه بيزوّده
const after = (p, type, amt) => p.balance + (p.kind === 'customer' ? (type === 'receipt' ? -amt : amt) : (type === 'payment' ? -amt : amt));
$('plist').onclick = e => {
    const r = e.target.closest('[data-i]'); if (!r || !can('collect')) return;
    const p = parties[r.dataset.i], cust = p.kind === 'customer';
    // الاختيار الافتراضي حسب الرصيد: عميل عليه ← تحصيل، عميل ليه ← صرف له، مورد علينا ← دفع، مورد لينا ← قبض منه
    const def = cust ? (p.balance < 0 ? 'payment' : 'receipt') : (p.balance < 0 ? 'receipt' : 'payment');
    const lbl = { receipt: cust ? 'تحصيل منه (قبض)' : 'قبض منه', payment: cust ? 'صرف له' : 'دفع له (صرف)' };
    sheet(`<form id="vf">${head(esc(p.name))}<div class="ct-exp"><div><span>${side(p) || 'الرصيد'}</span><b>${n(Math.abs(p.balance))}</b></div><div><span>بعد السند</span><b id="vAfter">—</b></div></div>
        <div class="cl-seg" id="vt">${[def, def === 'receipt' ? 'payment' : 'receipt'].map((t, k) => `<button type="button" data-v="${t}" class="${k ? '' : 'on'}">${lbl[t]}</button>`).join('')}</div>
        <div id="vWarn" class="lc-msg err" style="font-size:13px" hidden></div>
        <label>المبلغ<input name="amount" type="number" step="0.01" min="0.01" required inputmode="decimal" class="ct-qty" style="height:56px!important;font-size:26px!important"></label>
        <label>ملاحظة<input name="note" maxlength="500"></label>
        <button class="btn-g"><i class="fa-solid fa-paper-plane"></i> ${APPROVER ? 'تسجيل في الفرع' : 'إرسال للمدير'}</button><small style="color:var(--muted);text-align:center">${APPROVER ? 'يُسجَّل في الفرع خلال ثوانٍ باسمك (من الموقع)، خارج درج الكاشير.' : 'يُرسل للمدير للموافقة، ثم يُسجَّل في الفرع باسمك.'}</small></form>`);
    let type = def;
    const preview = () => {
        const amt = +$('vf').amount.value || 0, a = after(p, type, amt);
        $('vAfter').textContent = amt ? `${n(Math.abs(a))} ${side({ ...p, balance: a })}` : '—';
        const wrong = amt && Math.abs(a) > Math.abs(p.balance) && Math.sign(a || 1) === Math.sign(p.balance || 1) && p.balance !== 0; // السند بيزوّد الرصيد بدل ما يقلله
        $('vWarn').hidden = !wrong;
        $('vWarn').textContent = wrong ? `تنبيه: ${cust ? 'هذا العميل' : 'هذا المورد'} ${side(p)} ${n(Math.abs(p.balance))}، وهذا السند سيزيدها إلى ${n(Math.abs(a))} ولن يقللها.` : '';
    };
    $('vt').onclick = e => { const b = e.target.closest('button'); if (!b) return; type = b.dataset.v; $('vt').querySelectorAll('button').forEach(x => x.classList.toggle('on', x === b)); preview(); };
    $('vf').amount.oninput = preview;
    $('vf').onsubmit = async e => {
        e.preventDefault(); const f = e.target, btn = f.querySelector('.btn-g'); btn.disabled = true;
        try { const r = await api('/cloud/api/voucher', { store: p.store, type, party_kind: p.kind, party_id: p.id, amount: f.amount.value, note: f.note.value }); closeSheet(); toast(r.message + ' ✔'); loadParties(); }
        catch (x) { toast(x.message, 1); btn.disabled = false; }
    };
    setTimeout(() => $('vf').amount.focus(), 50);
};

// ===== الجرد =====
const LS = { waiting: ['y', 'في انتظار قفل البيع في الفرع'], locked: ['r', 'البيع مقفول'], overridden: ['y', 'تم فتح البيع'] };
const CS = { open: ['g', 'مفتوح'], approved: ['b', 'معتمد، في انتظار الفرع'], applied: ['', 'طُبّق في الفرع'], cancelled: ['r', 'ملغي'] };
async function loadCounts() {
    const d = await api('/cloud/api/counts' + q());
    $('newCount').hidden = !d.manage;
    $('clist').innerHTML = d.rows.map(c => `<div class="cl-row tap" data-id="${c.id}" data-st="${c.status}"><div><b>${esc(c.name)} ${c.blind ? '<span class="pill">أعمى</span>' : ''}</b>
        <small>${esc(c.branch)} · تم عدّ <span class="num">${c.done}/${c.total}</span>${c.result ? ` · عجز <span class="num txt-r">${n(Math.abs(c.result.short))}</span> · زيادة <span class="num">${n(c.result.over)}</span>` : ''}</small></div>
        <span class="pill ${CS[c.status][0]}">${CS[c.status][1]}</span>${c.status === 'open' && c.lock && LS[c.lock] ? `<span class="pill ${LS[c.lock][0]}">${LS[c.lock][1]}</span>` : ''}<i class="fa-solid fa-chevron-left" style="color:#94a3b8"></i></div>`).join('') || empty(d.manage ? 'لا يوجد جرد، أنشئ جرداً جديداً' : 'لا يوجد جرد مفتوح حالياً');
    $('lockCard').hidden = !d.manage || !d.locks.length;
    $('locks').innerHTML = d.locks.map(s => `<div class="cl-row"><div><b>${esc(s.name)}</b><small>${s.locked ? 'البيع مقفول بسبب جرد' : 'البيع يعمل'}${s.seen ? ' · آخر اتصال <span class="num">' + esc(String(s.seen).slice(11, 16)) + '</span>' : ''}</small></div>
        ${s.locked ? `<span class="pill r">مقفول</span><button class="btn-w sm" data-unlock="${s.id}">فتح البيع</button>` : '<span class="pill g">يعمل</span>'}</div>`).join('');
    $('locks').onclick = async e => {
        const b = e.target.closest('[data-unlock]'); if (!b || !confirm('فتح البيع في كل أجهزة هذا الفرع؟ لن يُقفل البيع مرة أخرى بسبب الجرد المفتوح.')) return;
        try { await api(`/cloud/api/stores/${b.dataset.unlock}/unlock`, {}); toast('سيُفتح البيع فور اتصال الأجهزة ✔'); loadCounts(); } catch (x) { toast(x.message, 1); }
    };
    $('clist').onclick = e => { const r = e.target.closest('[data-id]'); if (!r) return; r.dataset.st === 'open' && !d.manage ? location.href = '/cloud/count/' + r.dataset.id : countMenu(r.dataset.id, r.dataset.st); };
}
$('newCount').onclick = () => {
    const today = new Date().toLocaleDateString('en-GB');
    sheet(`<form id="nc">${head('جرد جديد')}
        <label>الفرع<select name="store" required>${STORES.map(s => `<option value="${s.id}" ${s.id === store ? 'selected' : ''}>${esc(s.name)}</option>`).join('')}</select></label>
        <label>اسم الجرد<input name="name" value="جرد ${today}" maxlength="120"></label>
        <div class="cl-checks" style="grid-template-columns:1fr"><label><input type="checkbox" name="blind"> جرد أعمى (لا يظهر الرصيد المسجل لمن يقوم بالعدّ)</label>
            <label><input type="checkbox" name="lock" checked> قفل البيع في الفرع حتى اعتماد الجرد</label></div>
        <button class="btn-g"><i class="fa-solid fa-plus"></i> إنشاء الجرد</button></form>`);
    $('nc').onsubmit = async e => {
        e.preventDefault(); const f = e.target, b = f.querySelector('.btn-g');
        if (f.lock.checked && !confirm('سيتوقف البيع وكل العمليات في أجهزة الفرع حتى تعتمد الجرد أو تلغيه.\nيجب أن تكون أجهزة الفرع متصلة بالإنترنت. موافق؟')) return;
        b.disabled = true;
        try { const r = await api('/cloud/api/counts', { store: +f.store.value, name: f.name.value, blind: f.blind.checked, lock: f.lock.checked }); location.href = '/cloud/count/' + r.id; }
        catch (x) { toast(x.message, 1); b.disabled = false; }
    };
};
async function countMenu(id, st) {
    const d = await api(`/cloud/api/counts/${id}/report`);
    const hist = h => h.length > 1 ? `<small>${h.map(x => `${esc(x.by)}: ${x.from === null ? '' : n(x.from) + ' ← '}${n(x.to)}`).join(' · ')}</small>` : '';
    sheet(`${head(esc(d.name))}
        <div class="kpis"><div class="kpi"><i class="fa-solid fa-list-check"></i><div><span>تم عدّه</span><b>${d.counted}/${d.total}</b></div></div>
        <div class="kpi r"><i class="fa-solid fa-arrow-down"></i><div><span>عجز</span><b>${n(Math.abs(d.short))}</b></div></div><div class="kpi g"><i class="fa-solid fa-arrow-up"></i><div><span>زيادة</span><b>${n(d.over)}</b></div></div>
        <div class="kpi ${d.short + d.over < 0 ? 'r' : 'g'}"><i class="fa-solid fa-scale-balanced"></i><div><span>${d.short + d.over < 0 ? 'خسارة' : 'مكسب'}</span><b>${n(Math.abs(d.short + d.over))}</b></div></div></div>
        ${st === 'open' ? `<div class="cl-bar"><a class="btn-w" style="flex:1;height:46px" href="/cloud/count/${id}"><i class="fa-solid fa-barcode"></i> فتح الجرد</a></div>` : ''}
        <div class="cl-list">${d.rows.map(r => `<div class="cl-row"><div><b>${esc(r.name)}</b><small>المسجل <span class="num">${n(r.expected)}</span> · المعدود <span class="num">${n(r.counted)}</span> · ${esc(r.by || '')}</small>${hist(r.h)}</div>
            <span class="v ${r.diff < 0 ? 'r' : 'g'}">${r.diff > 0 ? '+' : ''}${n(r.diff)}</span></div>`).join('') || empty('لا توجد فروقات')}</div>
        ${st === 'open' ? `<small style="color:var(--muted);text-align:center">الأصناف التي لم تُعدّ لن يتغير رصيدها. يُحسب الفرق في الفرع على الرصيد وقت العدّ، فلا يتأثر بالبيع أثناء الجرد.</small>
        <button class="btn-g" id="ap"><i class="fa-solid fa-check-double"></i> اعتماد الجرد</button><button class="btn-w" id="cn" style="color:var(--red)">إلغاء الجرد</button>` : ''}`);
    const act = async (doIt, msg) => { if (!confirm(msg)) return; try { await api(`/cloud/api/counts/${id}/action`, { do: doIt }); closeSheet(); toast('تم ✔'); loadCounts(); } catch (x) { toast(x.message, 1); } };
    $('ap') && ($('ap').onclick = () => act('approve', 'اعتماد الجرد؟ ستُطبَّق التسوية على جهاز الفرع ولا يمكن التعديل بعدها.'));
    $('cn') && ($('cn').onclick = () => act('cancel', 'إلغاء هذا الجرد؟ لن يتغير أي رصيد.'));
}

// ===== المستخدمين =====
let users = [];
async function loadUsers() {
    if (!OWNER) return;
    $('usersCard').hidden = false;
    const d = await api('/cloud/api/users'); users = d.rows; CASH = d.cashiers || {};
    $('ulist').innerHTML = users.map((x, i) => `<div class="cl-row ${x.role === 'owner' ? '' : 'tap'}" data-i="${i}"><div><b>${esc(x.name)} ${x.role === 'owner' ? '<span class="pill b">صاحب الحساب</span>' : x.active ? '' : '<span class="pill r">موقوف</span>'}</b>
        <small><span class="num">${esc(x.username)}</span> · ${x.role === 'owner' ? 'كل الصلاحيات' : x.perms.map(p => PNAMES[p]).join('، ') || 'بدون صلاحيات'}</small></div>${x.role === 'owner' ? '' : '<i class="fa-solid fa-pen" style="color:#94a3b8"></i>'}</div>`).join('');
}
let CASH = {};
function userForm(x) {
    x = x || { id: 0, name: '', username: '', perms: ['counts'], stores: null, active: true };
    sheet(`<form id="uf">${head(x.id ? 'تعديل مستخدم' : 'مستخدم جديد')}
        <label>الاسم<input name="name" value="${esc(x.name)}" required maxlength="120"></label>
        <label>اسم المستخدم (للدخول)<input name="username" value="${esc(x.username)}" required minlength="3" class="num" autocapitalize="off" autocomplete="off"></label>
        <label>${x.id ? 'كلمة مرور جديدة (اختياري)' : 'كلمة المرور'}<input name="password" type="text" minlength="6" ${x.id ? '' : 'required'} class="num" autocomplete="off"></label>
        <b style="font-size:13px">الصلاحيات</b><div class="cl-checks">${Object.entries(PNAMES).map(([k, v]) => `<label><input type="checkbox" name="p" value="${k}" ${x.perms.includes(k) ? 'checked' : ''}>${v}</label>`).join('')}</div>
        ${STORES.length > 1 ? `<b style="font-size:13px">الفروع</b><div class="cl-checks">${STORES.map(s => `<label><input type="checkbox" name="s" value="${s.id}" ${!x.stores || x.stores.includes(s.id) ? 'checked' : ''}>${esc(s.name)}</label>`).join('')}</div>` : ''}
        <b style="font-size:13px">ربطه بكاشير في الفرع <small style="color:var(--muted)">(فواتيره وتحصيله من التليفون تتسجل على حسابه في الوردية)</small></b>
        ${STORES.map(s => `<label>${STORES.length > 1 ? esc(s.name) : 'الكاشير'}<select name="k" data-s="${s.id}"><option value="">من غير ربط (باسم "الموقع")</option>${(CASH[s.id] || []).map(c => `<option value="${c.id}" ${(x.links || {})[s.id] == c.id ? 'selected' : ''}>${esc(c.name)}</option>`).join('')}</select></label>`).join('')}
        ${x.id ? `<div class="cl-checks" style="grid-template-columns:1fr"><label><input type="checkbox" name="active" ${x.active ? 'checked' : ''}> الحساب مفعّل</label></div>` : ''}
        <button class="btn-g">حفظ</button></form>`);
    $('uf').onsubmit = async e => {
        e.preventDefault(); const f = e.target, all = [...f.querySelectorAll('[name=s]')], b = f.querySelector('.btn-g'); b.disabled = true;
        const body = { name: f.name.value, username: f.username.value.trim(), password: f.password.value || null, perms: [...f.querySelectorAll('[name=p]:checked')].map(i => i.value),
            stores: all.length && all.some(i => !i.checked) ? all.filter(i => i.checked).map(i => +i.value) : null, active: f.active ? f.active.checked : true,
            links: Object.fromEntries([...f.querySelectorAll('[name=k]')].map(k => [k.dataset.s, k.value ? +k.value : null])) };
        try { await api('/cloud/api/users/' + (x.id || ''), body); closeSheet(); toast('تم الحفظ ✔'); loadUsers(); } catch (er) { toast(er.message, 1); b.disabled = false; }
    };
}
$('addUser').onclick = () => userForm();
$('ulist').onclick = e => { const r = e.target.closest('.tap'); if (r) userForm(users[r.dataset.i]); };
$('pwForm').onsubmit = async e => {
    e.preventDefault(); const f = e.target;
    try { await api('/cloud/api/password', { username: f.username.value.trim(), password: f.password.value || null, current: f.current.value }); f.password.value = f.current.value = ''; toast('تم الحفظ ✔'); }
    catch (x) { toast(x.message, 1); }
};

let start = 'home';
try { start = localStorage.getItem('ns.cloudTab') || start; } catch (e) {}
go(TABS.some(t => t[0] === start) || (start === 'counts' && can('counts')) ? start : TABS[0][0]);
setInterval(() => { if (!document.hidden && tab === 'home') loadHome().catch(() => {}); }, 30000);
</script>
@endif
</body></html>
