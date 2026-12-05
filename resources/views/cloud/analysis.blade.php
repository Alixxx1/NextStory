<!doctype html><html lang="ar" dir="rtl"><head>@include('license._head')<link rel="stylesheet" href="/css/nextstore-cloud.css?v={{ filemtime(public_path('css/nextstore-cloud.css')) }}">
<title>تحليل الفرع | NextStore</title><meta name="robots" content="noindex"><meta name="theme-color" content="#17283d"><meta name="csrf-token" content="{{ csrf_token() }}">
<style>
    .an-hero { display: grid; grid-template-columns: 150px 1fr; gap: 16px; align-items: center; background: #17283d; color: #fff; border-radius: 14px; padding: 16px; }
    .an-hero h1 { margin: 0 0 4px; font-size: 20px; } .an-hero p { margin: 0; color: #cbd5e1; font-weight: 600; font-size: 13.5px; line-height: 1.7; }
    .an-ring text { font: 900 34px Arial; fill: #fff; } .an-ring small { display: block; }
    .an-sec { margin-top: 14px; } .an-sec > h2 { font-size: 16px; margin: 0 0 8px; color: #17283d; display: flex; gap: 8px; align-items: center; }
    .an-axis { display: grid; grid-template-columns: 130px 1fr 64px; gap: 8px; align-items: center; padding: 7px 0; border-bottom: 1px solid #eef2f6; font-weight: 700; font-size: 13.5px; }
    .an-axis small { color: #64748b; font-weight: 600; grid-column: 1 / -1; margin-top: -4px; }
    .an-bar { height: 10px; background: #eef2f6; border-radius: 99px; overflow: hidden; } .an-bar i { display: block; height: 100%; border-radius: 99px; }
    .an-mix { display: flex; height: 26px; border-radius: 8px; overflow: hidden; font: 800 11.5px Cairo; color: #fff; }
    .an-mix span { display: flex; align-items: center; justify-content: center; min-width: 0; white-space: nowrap; overflow: hidden; }
    .an-rec { border: 1px solid #e2e8f0; border-inline-start: 5px solid #119744; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; background: #fff; }
    .an-rec.p1 { border-inline-start-color: #dc2626; } .an-rec.p2 { border-inline-start-color: #d97706; }
    .an-rec b { display: block; font-size: 15px; color: #17283d; } .an-rec p { margin: 6px 0 0; font-size: 13.5px; color: #475569; font-weight: 600; line-height: 1.7; }
    .an-rec .do { color: #0d7a36; font-weight: 800; } .an-rec .imp { float: left; background: #f0faf4; color: #0d7a36; border-radius: 99px; padding: 2px 10px; font: 800 12px Arial; }
    .an-task { display: flex; gap: 10px; align-items: center; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 8px; background: #fff; font-weight: 700; font-size: 14px; cursor: pointer; }
    .an-task i.fa-solid:first-child { color: #119744; width: 18px; text-align: center; } .an-task.ok { opacity: .55; text-decoration: line-through; }
    .an-task .chk { margin-inline-start: auto; width: 24px; height: 24px; border-radius: 7px; border: 2px solid #cbd5e1; display: grid; place-items: center; color: #fff; }
    .an-task.ok .chk { background: #119744; border-color: #119744; }
    .an-chg { display: flex; flex-wrap: wrap; gap: 8px; } .an-chg span { border-radius: 99px; padding: 4px 12px; font-weight: 800; font-size: 13px; }
    .an-chg .g { background: #ecfdf3; color: #0d7a36; } .an-chg .r { background: #fef2f2; color: #b91c1c; }
    .an-tabs { display: flex; gap: 6px; overflow-x: auto; margin-bottom: 8px; }
    @media (max-width: 560px) { .an-hero { grid-template-columns: 1fr; text-align: center; } .an-axis { grid-template-columns: 110px 1fr 52px; } }
</style></head>
<body class="lc cl">
<header class="lc-top sp-top">
    <a class="sp-back" href="/cloud" aria-label="رجوع"><i class="fa-solid fa-arrow-right"></i></a>
    <b style="flex:1;text-align:center;font-size:17px"><i class="fa-solid fa-chart-pie"></i> تحليل الفرع</b>
    <select id="store" class="sl-store"></select>
</header>
<main class="lc-wrap" id="main"><div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i> بنحلل الفرع…</div></main>
<script>
const STORES = @json($stores), $ = id => document.getElementById(id);
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const n = v => (Math.round((+v || 0))).toLocaleString('en'), pc = v => v === null || v === undefined ? '—' : (+v).toLocaleString('en', { maximumFractionDigits: 1 }) + '%';
let store = +(new URLSearchParams(location.search).get('store') || 0) || (STORES[0] || {}).id;
$('store').innerHTML = STORES.map(s => `<option value="${s.id}">${esc(s.name)}</option>`).join(''); $('store').value = store; $('store').style.display = STORES.length > 1 ? '' : 'none';
$('store').onchange = () => { store = +$('store').value; load(); };
const color = s => s >= 75 ? '#22c55e' : s >= 55 ? '#eab308' : s >= 35 ? '#f97316' : '#ef4444';
const label = s => s >= 75 ? 'الفرع في حالة ممتازة' : s >= 55 ? 'كويس، وفيه فرص تتحسن' : s >= 35 ? 'محتاج شغل في كام حاجة' : 'محتاج تدخل سريع';
const ring = s => { const r = 58, c = 2 * Math.PI * r; return `<svg class="an-ring" viewBox="0 0 150 150" width="150" height="150"><circle cx="75" cy="75" r="${r}" fill="none" stroke="rgba(255,255,255,.14)" stroke-width="14"/>
    <circle cx="75" cy="75" r="${r}" fill="none" stroke="${color(s)}" stroke-width="14" stroke-linecap="round" stroke-dasharray="${c * s / 100} ${c}" transform="rotate(-90 75 75)"><animate attributeName="stroke-dasharray" from="0 ${c}" to="${c * s / 100} ${c}" dur="1s"/></circle>
    <text x="75" y="84" text-anchor="middle">${s}</text><text x="75" y="106" text-anchor="middle" style="font:700 12px Cairo;fill:#cbd5e1">من 100</text></svg>`; };
const taskKey = () => 'ns.an.' + store + '.' + new Date().toISOString().slice(0, 10);
const doneTasks = () => { try { return JSON.parse(localStorage.getItem(taskKey()) || '[]'); } catch (e) { return []; } };
let lists = {};

async function load() {
    $('main').innerHTML = '<div class="lc-empty"><i class="fa-solid fa-spinner fa-spin"></i> بنحلل الفرع…</div>';
    let d;
    try { const r = await fetch('/cloud/api/analysis?store=' + store, { headers: { Accept: 'application/json' } }); if (r.status === 401) return location.href = '/cloud'; d = await r.json(); if (!r.ok) throw new Error(d.message || 'تعذر التحليل'); }
    catch (e) { return $('main').innerHTML = `<div class="lc-empty">${esc(e.message || 'تعذر التحميل، جرّب تاني')}</div>`; }
    const K = d.kpi, P = d.progress, done = doneTasks(), mixT = (d.mix.stock + d.mix.cash + d.mix.receivable) || 1;
    lists = { debtors: d.debtors, reorder: d.reorder, dead: d.dead, low: d.low_margin };
    $('main').innerHTML = `
    <section class="an-hero">${ring(d.score)}<div><h1>${label(d.score)}</h1>
        <p>رأس مال الفرع <b class="num">${n(K.capital)}</b> ج: بضاعة <b class="num">${n(K.stock)}</b> + نقدية <b class="num">${n(K.cash)}</b> + ليك عند العملاء <b class="num">${n(K.receivable)}</b> − عليك للموردين <b class="num">${n(K.payable)}</b>.
        ${d.store.synced_until ? `<br><small>محسوب من داتا الفرع لحد <span class="num">${esc(String(d.store.synced_until).slice(0, 16))}</span></small>` : ''}</p></div></section>

    ${P.since ? `<section class="an-sec lc-card" style="padding:12px 14px"><h2><i class="fa-solid fa-clock-rotate-left"></i> اتغير إيه من آخر مرة (<span class="num">${esc(P.since)}</span>)</h2>
        <div class="an-chg">${P.changes.filter(c => c.delta).map(c => `<span class="${c.good ? 'g' : 'r'}">${esc(c.n)} ${c.delta > 0 ? '▲' : '▼'} <span class="num">${n(Math.abs(c.delta))}</span></span>`).join('') || '<span class="g">مفيش تغيير كبير لسه</span>'}</div>
        ${P.done.length ? `<div style="margin-top:10px">${P.done.map(t => `<div class="an-task ok" style="text-decoration:none;opacity:1"><i class="fa-solid fa-circle-check"></i><span>${esc(t.text)} <small style="color:#0d7a36">← ${esc(t.result)}</small></span></div>`).join('')}</div>` : ''}</section>` : ''}

    <section class="an-sec"><h2><i class="fa-solid fa-list-check"></i> خطة النهارده</h2>
        ${d.today.map((t, i) => `<div class="an-task ${done.includes(t.k) ? 'ok' : ''}" data-t="${esc(t.k)}"><i class="fa-solid fa-${t.icon}"></i><span>${esc(t.text)}</span><span class="chk"><i class="fa-solid fa-check"></i></span></div>`).join('') || '<div class="lc-empty">مفيش حاجة عاجلة النهارده ✔</div>'}</section>

    <section class="an-sec lc-card" style="padding:12px 14px"><h2><i class="fa-solid fa-heart-pulse"></i> صحة الفرع بالتفصيل</h2>
        ${d.axes.map(a => `<div class="an-axis"><span>${esc(a.n)}</span><div class="an-bar"><i style="width:${a.s}%;background:${color(a.s)}"></i></div><b class="num">${a.s}%</b><small>${esc(a.v)}</small></div>`).join('')}</section>

    <section class="an-sec lc-card" style="padding:12px 14px"><h2><i class="fa-solid fa-coins"></i> فلوسك فين؟</h2>
        <div class="an-mix"><span style="width:${d.mix.stock / mixT * 100}%;background:#2563eb">بضاعة ${pc(d.mix.stock / mixT * 100)}</span><span style="width:${d.mix.receivable / mixT * 100}%;background:#dc2626">عند العملاء ${pc(d.mix.receivable / mixT * 100)}</span><span style="width:${d.mix.cash / mixT * 100}%;background:#119744">نقدية ${pc(d.mix.cash / mixT * 100)}</span></div>
        <div class="kpis" style="margin-top:12px">
            <div class="kpi b"><i class="fa-solid fa-cart-shopping"></i><div><span>مبيعات 30 يوم (${n(K.orders30)} فاتورة)</span><b>${n(K.sales30)}</b></div></div>
            <div class="kpi g"><i class="fa-solid fa-sack-dollar"></i><div><span>ربح المبيعات · هامش ${pc(K.margin)}</span><b>${n(K.profit30)}</b></div></div>
            <div class="kpi r"><i class="fa-solid fa-receipt"></i><div><span>مصروفات 30 يوم · ${pc(K.exp_pct)} من البيع</span><b>${n(K.expenses30)}</b></div></div>
            <div class="kpi"><i class="fa-solid fa-warehouse"></i><div><span>المخزون بيكفي</span><b>${K.stock_days === null ? '—' : n(K.stock_days) + ' يوم'}</b></div></div>
            <div class="kpi"><i class="fa-solid fa-hourglass-half"></i><div><span>التحصيل بياخد (تقريباً)</span><b>${K.dso === null ? '—' : n(K.dso) + ' يوم'}</b></div></div>
            <div class="kpi"><i class="fa-solid fa-star"></i><div><span>أصناف بتعمل 80% من البيع</span><b>${n(K.a_items)} من ${n(K.items)}</b></div></div>
        </div></section>

    <section class="an-sec"><h2><i class="fa-solid fa-lightbulb"></i> توصيات المحلل</h2>
        ${d.recommendations.map(r => `<div class="an-rec p${r.p}">${r.impact ? `<span class="imp">~${n(r.impact)} ج</span>` : ''}<b><i class="fa-solid fa-${r.icon}"></i> ${esc(r.title)}</b><p>${esc(r.why)}</p><p class="do"><i class="fa-solid fa-arrow-left"></i> ${esc(r.do)}</p></div>`).join('') || '<div class="lc-empty">الفرع ماشي كويس، كمّل كده ✔</div>'}</section>

    <section class="an-sec lc-card" style="padding:12px 14px"><h2><i class="fa-solid fa-flag-checkered"></i> أهداف الأسبوع</h2>
        ${d.week.map(w => { const gap = Math.abs(w.from - w.to); return `<div class="an-axis"><span>${esc(w.n)}</span><div class="an-bar"><i style="width:${gap ? 30 : 100}%;background:#2563eb"></i></div><b class="num">${n(w.to)}</b><small>دلوقتي <span class="num">${n(w.from)}</span> ← الهدف <span class="num">${n(w.to)}</span> ${w.good === 'down' ? '(أقل أحسن)' : '(أعلى أحسن)'}</small></div>`; }).join('')}
        <small style="color:#64748b;font-weight:600">ادخل الصفحة دي كل يوم: الأرقام والخطة بتتحدث على حسب اللي اتعمل في الفرع (تحصيل، شرا، بيع الراكد).</small></section>

    <section class="an-sec lc-card" style="padding:12px 14px"><h2><i class="fa-solid fa-table-list"></i> التفاصيل</h2>
        <div class="an-tabs" id="lt"><button class="chip on" data-l="debtors">أكبر المديونين (${d.debtors.length})</button><button class="chip" data-l="reorder">اشتري دول (${d.reorder.length})</button><button class="chip" data-l="dead">راكد (${d.dead.length})</button><button class="chip" data-l="low">هامش ضعيف (${d.low_margin.length})</button></div>
        <div class="cl-list" id="ll"></div></section>`;
    drawList('debtors');
}
function drawList(k) {
    document.querySelectorAll('#lt .chip').forEach(c => c.classList.toggle('on', c.dataset.l === k));
    const row = (a, b, v, cls = '') => `<div class="cl-row"><div><b>${a}</b><small>${b}</small></div><span class="v ${cls}">${v}</span></div>`;
    const R = { debtors: x => row(esc(x.n), x.ph ? `<a class="num" href="tel:${esc(x.ph)}">${esc(x.ph)} <i class="fa-solid fa-phone"></i></a>` : '', n(x.b), 'r'),
        reorder: x => row(esc(x.n), x.q <= 0 ? 'خلصان وبيتباع' : `يكفي <span class="num">${x.cover}</span> يوم`, `اطلب ${n(x.need)}${x.cost ? ` <small class="num">(${n(x.cost)} ج)</small>` : ''}`),
        dead: x => row(esc(x.n), `<span class="num">${x.q}</span> ${esc(x.u || '')} ما اتباعش منه شهرين`, n(x.v), 'r'),
        low: x => row(esc(x.n), `تكلفة <span class="num">${x.cost}</span> · بيع <span class="num">${x.price}</span>`, pc(x.m), 'r') };
    $('ll').innerHTML = (lists[k] || []).map(R[k]).join('') || '<div class="lc-empty">مفيش ✔</div>';
}
document.addEventListener('click', e => {
    const l = e.target.closest('#lt [data-l]'); if (l) return drawList(l.dataset.l);
    const t = e.target.closest('[data-t]'); if (!t) return;
    const d = doneTasks(), k = t.dataset.t, i = d.indexOf(k); i < 0 ? d.push(k) : d.splice(i, 1);
    try { localStorage.setItem(taskKey(), JSON.stringify(d)); } catch (x) {}
    t.classList.toggle('ok', i < 0);
});
load();
</script>
</body></html>
