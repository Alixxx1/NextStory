<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
<title>العروض | NextStore</title>
<link href="/vendor/fonts/fonts.css" rel="stylesheet"><link rel="stylesheet" href="/vendor/bootstrap/bootstrap.rtl.min.css"><link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css">
<link rel="stylesheet" href="/vendor/sweetalert2/sweetalert2.min.css"><link rel="stylesheet" href="/css/nextstore-erp.css"><script src="/vendor/sweetalert2/sweetalert2.all.min.js"></script>
<style>
    html, body { height: 100%; } body { margin: 0; display: flex; flex-direction: column; background: #e9edf2; font-family: Cairo, sans-serif; overflow: hidden; }
    .of-top { display: flex; align-items: center; gap: 10px; background: #fff; border-bottom: 1px solid #cbd5e1; padding: 8px 14px; flex: none; }
    .of-top h1 { margin: 0; font-size: 18px; font-weight: 800; color: #17283d; } .of-top h1 i { color: #119744; }
    .of-top .exit-btn { margin-inline-start: auto; height: 34px; border: 1px solid #fecaca; background: #fff; color: #b91c1c; border-radius: 6px; padding: 0 14px; font-weight: 800; }
    .of-page { flex: 1; min-height: 0; padding: 10px 12px; box-sizing: border-box; --b: #cbd5e1; --mut: #64748b; --nv: #17283d; --gr: #119744; width: 100%; display: grid; grid-template-columns: 400px 1fr; gap: 10px; min-height: 0; }
    .of-card { background: #fff; border: 1px solid var(--b); border-radius: 8px; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    .of-head { background: var(--nv); color: #fff; padding: 9px 12px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .of-btn { height: 34px; border: 0; border-radius: 6px; padding: 0 14px; font-weight: 800; background: var(--gr); color: #fff; }
    .of-btn.sec { background: #fff; color: #334155; border: 1px solid var(--b); }
    .of-btn.red { background: #fff; color: #b91c1c; border: 1px solid #fecaca; }
    .of-btn.sm { height: 28px; padding: 0 10px; font-size: 12.5px; }
    .of-tools { padding: 8px 10px; display: flex; gap: 6px; flex-wrap: wrap; border-bottom: 1px solid var(--b); background: #f8fafc; }
    .of-tools input { flex: 1; min-width: 140px; height: 32px; border: 1px solid var(--b); border-radius: 6px; padding: 0 9px; font-weight: 700; }
    .of-chip { height: 28px; border: 1px solid var(--b); background: #fff; border-radius: 14px; padding: 0 10px; font-weight: 700; font-size: 12.5px; color: #475569; }
    .of-chip.on { background: var(--nv); color: #fff; border-color: var(--nv); }
    .of-list { overflow: auto; flex: 1; min-height: 0; padding: 8px; display: flex; flex-direction: column; gap: 8px; }
    .of-item { border: 1px solid var(--b); border-radius: 8px; padding: 8px 10px; }
    .of-item.sel { border-color: var(--gr); background: #f3fbf6; }
    .of-item .t { display: flex; align-items: center; gap: 8px; font-weight: 800; }
    .of-item .m { font-size: 12.5px; color: var(--mut); font-weight: 700; margin-top: 3px; }
    .of-item .a { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 7px; }
    .of-st { margin-inline-start: auto; font-size: 11.5px; border-radius: 10px; padding: 1px 8px; }
    .of-st.active { background: #dcfce7; color: #166534; } .of-st.scheduled { background: #e0f2fe; color: #075985; }
    .of-st.ended { background: #f1f5f9; color: #475569; } .of-st.stopped { background: #fee2e2; color: #991b1b; }
    .of-form { padding: 10px 12px; display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 8px; border-bottom: 1px solid var(--b); background: #f8fafc; }
    .of-form label { font-size: 12px; font-weight: 700; color: var(--mut); display: flex; flex-direction: column; gap: 3px; }
    .of-form input, .of-form select { height: 36px; border: 1px solid var(--b); border-radius: 6px; padding: 0 9px; font-weight: 700; }
    .of-mode { grid-column: 1 / -1; display: flex; gap: 14px; align-items: center; flex-wrap: wrap; font-weight: 700; font-size: 13.5px; }
    .of-mode input[type=number] { width: 90px; height: 32px; }
    .of-add { position: relative; padding: 8px 12px; border-bottom: 1px solid var(--b); }
    .of-add input { width: 100%; height: 38px; border: 1px solid var(--b); border-radius: 6px; padding: 0 10px; font-weight: 700; }
    .of-hits { position: absolute; z-index: 10; inset-inline: 12px; top: 48px; max-height: 280px; overflow: auto; background: #fff; border: 1px solid #94a3b8; border-radius: 6px; display: none; }
    .of-hits div { padding: 6px 10px; cursor: pointer; display: flex; justify-content: space-between; font-weight: 700; border-bottom: 1px solid #f1f5f9; }
    .of-hits div.on, .of-hits div:hover { background: #dcfce7; }
    .of-scroll { overflow: auto; flex: 1; min-height: 0; }
    .of-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
    .of-table th { position: sticky; top: 0; background: #e9edf2; color: #334155; font-weight: 800; padding: 7px 8px; border-bottom: 1px solid var(--b); text-align: right; }
    .of-table td { padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: 600; }
    .of-table input { width: 110px; height: 30px; border: 1px solid var(--b); border-radius: 6px; text-align: center; font-weight: 700; }
    .num { font-family: Arial, sans-serif; direction: ltr; unicode-bidi: isolate; }
    .of-foot .of-btn { white-space: nowrap; flex: none; }
    .of-foot { padding: 8px 12px; display: flex; gap: 8px; align-items: center; border-top: 1px solid var(--b); }
    .of-empty { padding: 30px; text-align: center; color: var(--mut); font-weight: 700; }
    .of-tabs { display: flex; gap: 4px; margin-inline-start: 14px; } .of-tabs button { height: 32px; border: 1px solid #cbd5e1; background: #fff; border-radius: 6px; padding: 0 14px; font-weight: 800; color: #475569; }
    .of-tabs button.on { background: #17283d; border-color: #17283d; color: #fff; }
    .cp-form { padding: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; flex: none; }
    .cp-form label { font-size: 12px; font-weight: 700; color: var(--mut); display: flex; flex-direction: column; gap: 3px; min-width: 0; }
    .cp-form input { min-width: 0; height: 36px; border: 1px solid var(--b); border-radius: 6px; padding: 0 9px; font-weight: 700; }
    .cp-form .full { grid-column: 1 / -1; }
    .cp-types { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
    .cp-types label { flex-direction: row; align-items: center; justify-content: center; gap: 6px; height: 38px; border: 1px solid var(--b); border-radius: 6px; color: #334155; cursor: pointer; font-size: 13px; }
    .cp-types label:has(input:checked) { border-color: var(--gr); background: #f3fbf6; color: #166534; }
    .cp-note { font-size: 12px; color: var(--mut); font-weight: 700; line-height: 1.6; }
    .cp-prev { border-top: 1px solid var(--b); background: #f8fafc; padding: 10px; display: flex; justify-content: center; align-items: flex-start; overflow: auto; flex: 1; min-height: 0; }
    .cp-prev > div { flex: none; background: #fff; width: 76mm; padding: 2mm; box-shadow: 0 0 0 1px #e2e8f0; }
    .of-table td .of-btn { margin-inline-end: 4px; }
    .of-table .neg { color: #b91c1c; font-weight: 700; } .of-table .sub { display: block; font-size: 11.5px; color: var(--mut); }
    .of-table tfoot td { position: sticky; bottom: 0; background: #f3f5f8; font-weight: 700; border-top: 1px solid var(--b); }
    .of-warn { color: #b91c1c; font-weight: 700; font-size: 12.5px; }
    .cp-k { font-family: Arial, sans-serif; font-weight: 800; } .cp-k.g { color: #166534; } .cp-k.r { color: #991b1b; } .cp-k.m { color: #64748b; }
</style>    <link rel="stylesheet" href="/css/nextstore-identity.css?v={{ @filemtime(public_path('css/nextstore-identity.css')) }}">
</head>
<body class="ns-erp">
<header class="of-top"><h1><i class="fas fa-tags"></i> العروض</h1>
    <div class="of-tabs" id="ofTabs"><button type="button" class="on" data-tab="offers">العروض</button><button type="button" data-tab="coupons"><i class="fas fa-ticket"></i> كوبونات الخصم</button></div>
    <button type="button" class="exit-btn" id="btn-exit-offers" title="خروج (Esc)"><i class="fas fa-xmark"></i> خروج (<span class="num">Esc</span>)</button></header>
<div class="of-page" id="ofPage">
    <section class="of-card">
        <div class="of-head"><i class="fas fa-tags"></i> العروض <span class="ms-auto" style="font-size:13px;color:#cbd5e1" id="ofCount"></span></div>
        <div class="of-tools">
            <input id="ofSearch" placeholder="بحث باسم العرض أو الصنف...">
            <div class="d-flex gap-1 flex-wrap" id="ofChips"></div>
        </div>
        <div class="of-list" id="ofList"></div>
    </section>

    <section class="of-card">
        <div class="of-head"><i class="fas fa-pen"></i> <span id="ofTitle">إنشاء عرض</span>
            <button class="of-btn sec ms-auto" style="height:30px" type="button" id="ofNew"><i class="fas fa-plus"></i> عرض جديد</button></div>
        <div class="of-form">
            <label>اسم العرض<input id="fName" maxlength="150" placeholder="مثال: عرض البهارات"></label>
            <label>من<input type="date" id="fFrom" class="num"></label>
            <label>لحد<input type="date" id="fTo" class="num"></label>
            <div class="of-mode">
                <label class="d-flex flex-row align-items-center gap-2"><input type="radio" name="fMode" value="percent" checked> خصم بنسبة على كل الأصناف</label>
                <span class="d-flex align-items-center gap-1"><input type="number" id="fPercent" class="num" min="0" max="100" step="0.5" placeholder="%"> %</span>
                <label class="d-flex flex-row align-items-center gap-2"><input type="radio" name="fMode" value="price"> سعر خاص لكل صنف</label>
            </div>
        </div>
        <div class="of-add">
            <input id="fItem" placeholder="ضيف صنف: ابحث بالاسم أو الباركود واضغط Enter" autocomplete="off">
            <div class="of-hits" id="fHits"></div>
        </div>
        <div class="of-scroll">
            <table class="of-table"><thead><tr><th>#</th><th>الصنف</th><th>سعر الشراء</th><th>سعر البيع</th><th>سعر العرض</th><th>الخصم</th><th>الربح في العرض</th><th></th></tr></thead><tbody id="fRows"></tbody><tfoot id="fFoot"></tfoot></table>
        </div>
        <div class="of-foot">
            <span class="text-muted fw-bold" style="font-size:12.5px">العرض بيتطبق لوحده في شاشة البيع طول مدته وبيخلص لوحده. الصنف ما يدخلش في عرضين في نفس المدة.</span>
            <span class="of-warn" id="fWarn"></span>
            <button class="of-btn sec ms-auto" type="button" id="ofPrint">طباعة العرض</button>
            <button class="of-btn" type="button" id="ofSave"><i class="fas fa-save"></i> حفظ العرض</button>
        </div>
    </section>
</div>

<div class="of-page d-none" id="cpPage">
    <section class="of-card">
        <div class="of-head"><i class="fas fa-ticket"></i> دفعة كوبونات جديدة</div>
        <div class="cp-form">
            <label class="full">اسم الدفعة<input id="cName" maxlength="150" placeholder="مثال: كوبونات العيد"></label>
            <div class="cp-types full">
                <label><input type="radio" name="cType" value="percent" checked> نسبة %</label>
                <label><input type="radio" name="cType" value="amount"> مبلغ ج.م</label>
                <label><input type="radio" name="cType" value="open"> يتحدد في المحل</label>
            </div>
            <label id="cValueL">قيمة الخصم<input id="cValue" class="num" inputmode="decimal" placeholder="10"></label>
            <label id="cMaxL">أقصى خصم ج.م (اختياري)<input id="cMax" class="num" inputmode="decimal" placeholder="من غير حد"></label>
            <label>أقل إجمالي فاتورة (اختياري)<input id="cMin" class="num" inputmode="decimal" placeholder="0"></label>
            <label>صالح لحد<input type="date" id="cExp" class="num"></label>
            <label>عدد الكوبونات<input id="cQty" class="num" inputmode="numeric" value="10"></label>
            <div class="cp-note full" id="cHint"></div>
            <button class="of-btn full" type="button" id="cSave"><i class="fas fa-ticket"></i> إنشاء الكوبونات وطباعتها</button>
        </div>
        <div class="cp-prev"><div id="cPrev"></div></div>
    </section>
    <section class="of-card">
        <div class="of-head"><i class="fas fa-list"></i> دفعات الكوبونات <span class="ms-auto" style="font-size:13px;color:#cbd5e1" id="cCount"></span></div>
        <div class="of-scroll">
            <table class="of-table"><thead><tr><th>الدفعة</th><th>الخصم</th><th>صالح لحد</th><th>العدد</th><th>اتستخدم</th><th>متاح</th><th>انتهى</th><th>إجمالي الخصم</th><th></th></tr></thead><tbody id="cRows"></tbody></table>
        </div>
        <div class="of-foot"><span class="text-muted fw-bold" style="font-size:12.5px">الكاشير بيمسح QR الكوبون في خانة البحث في شاشة البيع، والخصم بيتحسب لوحده. كل كوبون بيتستخدم مرة واحدة بس.</span></div>
    </section>
</div>

@include('partials.receipt-kit')
<script src="/js/nextstore-coupons.js"></script>
<script src="/js/nextstore-search.js"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
    const digits = v => String(v ?? '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    const num = v => parseFloat(digits(v)) || 0;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const api = (url, body) => fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) } : { headers: { Accept: 'application/json' } })
        .then(async r => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || Object.values(d.errors || {}).flat().join(' - ') || 'حصل خطأ'); return d; });
    const ST = { active: 'شغال', scheduled: 'لسه ما بدأش', ended: 'انتهى', stopped: 'اتوقف' };
    const isoDay = (d, add = 0) => { const x = new Date(d + 'T12:00:00'); x.setDate(x.getDate() + add); return x.toISOString().slice(0, 10); };
    let offers = [], today = new Date().toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' }), filter = '', catalog = [], hits = [], hitIdx = 0;
    let form = { id: null, renewedFrom: null, items: [] };

    // ===== القايمة =====
    function drawList() {
        const q = $('ofSearch').value.trim();
        const list = offers.filter(o => (!filter || o.status === filter) && (!q || (o.name + ' ' + o.items.map(i => i.name).join(' ')).includes(q)));
        const c = s => offers.filter(o => !s || o.status === s).length;
        $('ofChips').innerHTML = [['', 'الكل'], ['active', 'شغال'], ['scheduled', 'لسه ما بدأش'], ['ended', 'انتهى'], ['stopped', 'اتوقف']]
            .map(([k, t]) => `<button type="button" class="of-chip ${k === filter ? 'on' : ''}" data-f="${k}">${t} <b class="num">${c(k)}</b></button>`).join('');
        $('ofCount').textContent = `${c('active')} شغال`;
        $('ofList').innerHTML = list.map(o => `<div class="of-item ${form.id === o.id ? 'sel' : ''}">
            <div class="t">${esc(o.name)}<span class="of-st ${o.status}">${ST[o.status]}</span></div>
            <div class="m">${o.mode === 'percent' ? `خصم <span class="num">${o.percent}%</span>` : 'سعر خاص لكل صنف'} · <span class="num">${o.items.length}</span> صنف · من <span class="num">${o.startsAt}</span> لحد <span class="num">${o.endsAt}</span></div>
            <div class="a"><button class="of-btn sec sm" data-print="${o.id}">طباعة</button>
                ${o.status === 'active' || o.status === 'scheduled' ? `<button class="of-btn sec sm" data-edit="${o.id}">تعديل</button><button class="of-btn red sm" data-stop="${o.id}">إيقاف</button>` : `<button class="of-btn sm" data-renew="${o.id}"><i class="fas fa-rotate"></i> تجديد</button><button class="of-btn sec sm" data-editrenew="${o.id}">تعديل وتجديد</button>`}
            </div></div>`).join('') || '<div class="of-empty">مفيش عروض. اعمل أول عرض من الناحية التانية.</div>';
    }
    async function load() { const d = await api('/api/offers'); offers = d.offers; today = d.today; drawList(); }

    // ===== الفورم =====
    const mode = () => document.querySelector('[name="fMode"]:checked').value;
    // سعر العرض والخصم والربح لكل صنف (الربح = سعر العرض − سعر الشراء)
    const r2 = v => Math.round(v * 100) / 100, pc = (a, b) => b > 0 ? Math.round(a / b * 1000) / 10 : 0;
    function calc(i, f = { byPrice: mode() === 'price', pct: num($('fPercent').value) }) {
        const op = f.byPrice ? (i.price || 0) : f.pct > 0 ? r2(i.retail * (1 - Math.min(100, f.pct) / 100)) : 0;
        return { op, disc: op ? r2(i.retail - op) : 0, discP: op ? pc(i.retail - op, i.retail) : 0, profit: op && i.cost != null ? r2(op - i.cost) : null, profitP: op && i.cost != null ? pc(op - i.cost, op) : null };
    }
    const cells = c => `<td class="num">${c.op ? `${money(c.disc)}<span class="sub">${c.discP}%</span>` : '—'}</td>
        <td class="num ${c.profit < 0 ? 'neg' : ''}">${c.profit == null ? '—' : `${money(c.profit)}<span class="sub ${c.profit < 0 ? 'neg' : ''}">${c.profit < 0 ? 'خسارة' : c.profitP + '%'}</span>`}</td>`;
    function drawRows() {
        const pct = num($('fPercent').value), byPrice = mode() === 'price';
        $('fPercent').disabled = byPrice;
        $('fRows').innerHTML = form.items.map((i, k) => `<tr><td class="num">${k + 1}</td><td>${esc(i.name)}<span class="sub num">${esc(i.barcode || '')}</span></td>
            <td class="num">${i.cost == null ? '—' : money(i.cost)}</td><td class="num">${money(i.retail)}</td>
            <td>${byPrice ? `<input class="num" data-price="${k}" value="${i.price ?? ''}" inputmode="decimal" placeholder="السعر">` : `<span class="num fw-bold">${pct > 0 ? money(calc(i).op) : '—'}</span>`}</td>
            ${cells(calc(i))}
            <td><button class="of-btn red sm" data-del="${k}">حذف</button></td></tr>`).join('') || '<tr><td colspan="8" class="of-empty">ابحث عن الأصناف اللي عليها العرض وضيفها.</td></tr>';
        totals();
    }
    function totals() {
        const cs = form.items.map(i => calc(i)), loss = form.items.filter((i, k) => cs[k].profit < 0);
        const sum = k => r2(cs.reduce((s, c) => s + (c[k] || 0), 0)), sell = r2(cs.reduce((s, c) => s + c.op, 0)), cost = r2(form.items.reduce((s, i, k) => s + (cs[k].op && i.cost != null ? i.cost : 0), 0)), sellC = r2(cs.reduce((s, c) => s + (c.profit != null ? c.op : 0), 0));
        $('fFoot').innerHTML = form.items.length ? `<tr><td colspan="4">الإجمالي (قطعة من كل صنف)</td><td class="num">${money(sell)}</td><td class="num">${money(sum('disc'))}</td>
            <td class="num ${sum('profit') < 0 ? 'neg' : ''}">${cost ? `${money(sum('profit'))}<span class="sub">${pc(sum('profit'), sellC)}%</span>` : '—'}</td><td></td></tr>` : '';
        $('fWarn').textContent = loss.length ? `${loss.length} صنف سعر العرض فيه أقل من سعر الشراء` : '';
    }
    function setForm(o, asNew) {
        form = { id: asNew ? null : (o?.id ?? null), renewedFrom: asNew && o ? o.id : null, items: o ? o.items.map(i => ({ ...i })) : [] };
        const days = o ? Math.max(0, Math.round((new Date(o.endsAt) - new Date(o.startsAt)) / 864e5)) : 7;
        $('fName').value = o?.name || '';
        $('fFrom').value = asNew || !o ? today : o.startsAt;
        $('fTo').value = asNew || !o ? isoDay(today, days) : o.endsAt;
        document.querySelector(`[name="fMode"][value="${o?.mode || 'percent'}"]`).checked = true;
        $('fPercent').value = o && o.mode === 'percent' ? o.percent : '';
        $('ofTitle').textContent = !o ? 'إنشاء عرض' : asNew ? `تجديد: ${o.name}` : `تعديل: ${o.name}`;
        drawRows(); drawList(); $('fName').focus();
    }
    async function save(payload) {
        try {
            await api('/api/offers/save', payload);
            Swal.fire({ toast: true, position: 'top-start', icon: 'success', title: 'اتحفظ العرض', timer: 1500, showConfirmButton: false });
            setForm(null); await load();
        } catch (e) { Swal.fire('تعذر الحفظ', e.message, 'error'); }
    }
    const payloadOf = (f, o = {}) => ({ id: f.id, renewed_from: f.renewedFrom, name: o.name ?? $('fName').value, mode: o.mode ?? mode(), percent: o.percent ?? num($('fPercent').value),
        starts_at: o.from ?? $('fFrom').value, ends_at: o.to ?? $('fTo').value, items: f.items.map(i => ({ id: i.id, price: i.price })) });

    // ===== إضافة الأصناف =====
    function drawHits() {
        const q = digits($('fItem').value).trim();
        if (!q) { $('fHits').style.display = 'none'; return; }
        hits = NSSearch.sort(catalog.filter(p => (p.name + ' ' + (p.barcode || '')).includes(q)), q, p => ({ name: p.name, phones: [p.barcode] })).slice(0, 40); hitIdx = 0;
        $('fHits').style.display = 'block';
        $('fHits').innerHTML = hits.map((p, i) => `<div class="${i ? '' : 'on'}" data-i="${i}"><span>${esc(p.name)}</span><span class="num text-muted">${esc(p.barcode || '')} · ${money(p.retailPrice)}</span></div>`).join('') || '<div class="text-muted">مفيش صنف بالاسم ده</div>';
    }
    function addHit(p) {
        if (!p) return;
        if (!form.items.some(i => i.id === p.id)) form.items.push({ id: p.id, name: p.name, barcode: p.barcode, unit: p.unit, retail: Number(p.retailPrice) || 0, cost: +p.buyPrice > 0 ? +p.buyPrice : null, price: null });
        $('fItem').value = ''; $('fHits').style.display = 'none'; drawRows();
        if (mode() === 'price') document.querySelector(`[data-price="${form.items.findIndex(i => i.id === p.id)}"]`)?.focus(); else $('fItem').focus();
    }
    $('fItem').addEventListener('input', drawHits);
    $('fItem').addEventListener('keydown', e => {
        const el = $('fHits').children;
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); if (!hits.length) return; el[hitIdx]?.classList.remove('on'); hitIdx = (hitIdx + (e.key === 'ArrowDown' ? 1 : -1) + hits.length) % hits.length; el[hitIdx].classList.add('on'); el[hitIdx].scrollIntoView({ block: 'nearest' }); }
        else if (e.key === 'Enter') { e.preventDefault(); addHit(hits[hitIdx]); }
    });
    $('fHits').addEventListener('click', e => { const d = e.target.closest('[data-i]'); if (d) addHit(hits[+d.dataset.i]); });
    $('fRows').addEventListener('input', e => {
        const k = e.target.dataset.price; if (k === undefined) return;
        const i = form.items[+k], tr = e.target.closest('tr'); i.price = num(e.target.value) || null;
        tr.querySelectorAll('td:nth-last-child(-n+3):not(:last-child)').forEach(td => td.remove());
        tr.lastElementChild.insertAdjacentHTML('beforebegin', cells(calc(i))); totals();
    });
    $('fRows').addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.dataset.price !== undefined) { e.preventDefault(); $('fItem').focus(); } });
    $('fRows').addEventListener('click', e => { const b = e.target.closest('[data-del]'); if (b) { form.items.splice(+b.dataset.del, 1); drawRows(); } });
    document.querySelectorAll('[name="fMode"]').forEach(r => r.addEventListener('change', drawRows));
    $('fPercent').addEventListener('input', drawRows);

    // ===== طباعة العرض: للعملاء (قبل/بعد/وفّر) أو نسخة داخلية بسعر الشراء والربح =====
    async function printOffer(o) {
        if (!o.items.length) return Swal.fire('العرض فاضي', 'ضيف أصناف الأول.', 'info');
        const r = await Swal.fire({ title: `طباعة: ${esc(o.name || 'العرض')}`, confirmButtonText: 'طباعة', confirmButtonColor: '#119744', showCancelButton: true, cancelButtonText: 'رجوع',
            html: `<div class="text-start d-grid gap-2"><label>الورق<select id="opPaper" class="form-select mt-1">${[['a4', 'ورقة A4'], ['80mm', 'رول 80'], ['58mm', 'رول 58']].map(([v, t]) => `<option value="${v}" ${v === (localStorage.getItem('ns.offerPaper') || 'a4') ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
                <label class="d-flex gap-2 align-items-center"><input type="checkbox" id="opIn"> نسخة داخلية (سعر الشراء والربح)</label></div>`,
            preConfirm: () => ({ paper: document.getElementById('opPaper').value, inner: document.getElementById('opIn').checked }) });
        if (!r.isConfirmed) return;
        const { paper, inner } = r.value, roll = paper !== 'a4', st = (window.NextStoreReceiptConfig || {}).settings || {};
        localStorage.setItem('ns.offerPaper', paper);
        const f = { byPrice: o.mode === 'price', pct: o.percent }, rows = o.items.map(i => ({ i, c: calc(i, f) })).filter(x => x.c.op);
        const td = 'border-bottom:1px solid #999;padding:' + (roll ? '1.2mm .5mm' : '2mm 1.5mm'), n = v => `<span dir="ltr">${money(v)}</span>`;
        const head = ['الصنف', 'قبل', 'العرض', 'وفّر', ...(inner ? ['شراء', 'ربح'] : [])];
        const html = `<div dir="rtl" style="font-family:${esc(st.print_font_family || 'Tahoma')},Arial,sans-serif;color:#000;font-size:${roll ? 11 : 13}px;${roll ? '' : 'width:190mm;margin:0 auto;padding-top:8mm'}">
            <div style="text-align:center;font-weight:800;font-size:${roll ? 15 : 20}px">${esc(st.shop_name || '')}</div>
            <div style="text-align:center;font-weight:800;font-size:${roll ? 14 : 18}px;margin:1mm 0">${esc(o.name || 'عرض')}${o.mode === 'percent' ? ` · خصم ${n(o.percent)}%` : ''}</div>
            <div style="text-align:center;margin-bottom:2mm">من <span dir="ltr">${esc(o.startsAt).replaceAll('-', '/')}</span> لحد <span dir="ltr">${esc(o.endsAt).replaceAll('-', '/')}</span>${inner ? ' · نسخة داخلية' : ''}</div>
            <table style="width:100%;border-collapse:collapse;table-layout:fixed"><thead><tr>${head.map((h, k) => `<th style="${td};border-bottom:1.5px solid #000;text-align:${k ? 'center' : 'right'};${k ? '' : `width:${roll ? (inner ? 30 : 42) : 45}%`}">${h}</th>`).join('')}</tr></thead>
            <tbody>${rows.map(({ i, c }) => `<tr><td style="${td}">${esc(i.name)}</td><td style="${td};text-align:center;text-decoration:line-through">${n(i.retail)}</td><td style="${td};text-align:center;font-weight:800">${n(c.op)}</td><td style="${td};text-align:center">${n(c.disc)}</td>
                ${inner ? `<td style="${td};text-align:center">${i.cost == null ? '-' : n(i.cost)}</td><td style="${td};text-align:center;font-weight:700">${c.profit == null ? '-' : (c.profit < 0 ? 'خسارة ' : '') + n(c.profit)}</td>` : ''}</tr>`).join('')}</tbody></table>
            <div style="text-align:center;margin-top:2mm;font-size:.9em">${rows.length} صنف · الأسعار سارية طول مدة العرض</div></div>`;
        const base = roll ? { paper, fontFamily: st.print_font_family, fontSize: st.print_font_size, printerName: st.printer_primary, backupPrinterName: st.printer_backup, useBackupOnFailure: st.printer_backup_auto,
            pageWidth: st.page_width_px, margins: { left: st.margin_left, right: st.margin_right, top: st.margin_top, bottom: st.margin_bottom }, settings: st } : { paper, printerName: '', margins: {}, fontFamily: st.print_font_family };
        window.NextStorePrinter.silentPrint({ ...base, html }).catch(e => Swal.fire('تعذرت الطباعة', e.message || '', 'error'));
    }
    const formOffer = () => ({ name: $('fName').value, mode: mode(), percent: num($('fPercent').value), startsAt: $('fFrom').value, endsAt: $('fTo').value, items: form.items });

    // ===== الأزرار =====
    $('ofPrint').onclick = () => printOffer(formOffer());
    $('ofNew').onclick = () => setForm(null);
    $('ofSave').onclick = () => save(payloadOf(form));
    $('ofSearch').addEventListener('input', drawList);
    $('ofChips').addEventListener('click', e => { const b = e.target.closest('[data-f]'); if (b) { filter = b.dataset.f; drawList(); } });
    $('ofList').addEventListener('click', async e => {
        const b = e.target.closest('button'); if (!b) return;
        const o = offers.find(x => x.id === +(b.dataset.edit || b.dataset.stop || b.dataset.renew || b.dataset.editrenew || b.dataset.print));
        if (b.dataset.print) printOffer(o);
        else if (b.dataset.edit) setForm(o, false);
        else if (b.dataset.editrenew) setForm(o, true);
        else if (b.dataset.renew) {
            const days = Math.max(0, Math.round((new Date(o.endsAt) - new Date(o.startsAt)) / 864e5));
            const ok = await Swal.fire({ title: 'تجديد العرض؟', html: `<b>${esc(o.name)}</b> هيتعمل من جديد بنفس الأصناف والأسعار<br>من <span class="num">${today}</span> لحد <span class="num">${isoDay(today, days)}</span>`, icon: 'question', showCancelButton: true, confirmButtonText: 'تجديد', cancelButtonText: 'رجوع', confirmButtonColor: '#119744' });
            if (ok.isConfirmed) save(payloadOf({ id: null, renewedFrom: o.id, items: o.items }, { name: o.name, mode: o.mode, percent: o.percent, from: today, to: isoDay(today, days) }));
        } else if (b.dataset.stop) {
            const ok = await Swal.fire({ title: 'إيقاف العرض؟', text: 'الأسعار هترجع لطبيعتها في شاشة البيع حالاً، والعرض هيفضل في السجل.', icon: 'warning', showCancelButton: true, confirmButtonText: 'إيقاف', cancelButtonText: 'رجوع', confirmButtonColor: '#dc2626' });
            if (ok.isConfirmed) { await api(`/api/offers/${o.id}/stop`, {}); load(); }
        }
    });

    // ===== كوبونات الخصم =====
    const CST = { active: 'شغال', ended: 'انتهى', stopped: 'اتوقف' }, rs = () => (window.NextStoreReceiptConfig || {}).settings || {};
    const store = (k, v) => { try { return v === undefined ? localStorage.getItem(k) : localStorage.setItem(k, v); } catch (e) { return null; } };
    let batches = [], printers = [], cpLoaded = false;
    const cType = () => document.querySelector('[name="cType"]:checked').value;
    const cForm = () => ({ name: $('cName').value.trim(), type: cType(), value: num($('cValue').value), maxDiscount: num($('cMax').value), minTotal: num($('cMin').value), expiresAt: $('cExp').value, qty: Math.round(num($('cQty').value)) });
    function drawCForm() {
        const t = cType();
        $('cValueL').classList.toggle('d-none', t === 'open');
        $('cMaxL').classList.toggle('d-none', t === 'amount');
        $('cValueL').firstChild.textContent = t === 'percent' ? 'نسبة الخصم %' : 'مبلغ الخصم ج.م';
        $('cHint').textContent = { percent: 'النسبة على أصناف المحل في الفاتورة (الخوارج والتوصيل برّه الخصم).', amount: 'مبلغ ثابت، ولو الفاتورة أقل منه الخصم بيبقى قد الفاتورة.', open: 'الكاشير بيكتب قيمة الخصم وقت البيع، والمدير بيوصله إشعار بكل كوبون اتستخدم.' }[t];
        $('cPrev').innerHTML = NSCoupons.roll(cForm(), '7700000000000000', rs(), '80mm');
    }
    function drawBatches() {
        $('cCount').textContent = `${batches.reduce((a, b) => a + b.unused, 0)} كوبون متاح`;
        const sm = t => `<div class="text-muted" style="font-size:11.5px">${t}</div>`;
        $('cRows').innerHTML = batches.map(b => `<tr><td><b>${esc(b.name)}</b>${sm(`<span class="num">${esc(b.createdAt)}</span> · ${esc(b.createdBy || '')}`)}</td>
            <td>${esc(b.label)}${b.minTotal > 0 ? sm(`فاتورة <span class="num">${money(b.minTotal)}</span> أو أكتر`) : ''}</td>
            <td><span class="num">${b.expiresAt}</span> <span class="of-st ${b.status}">${CST[b.status]}</span></td>
            <td class="cp-k">${b.qty}</td><td class="cp-k g">${b.used}</td><td class="cp-k">${b.unused}</td><td class="cp-k m">${b.expired}</td><td class="cp-k">${money(b.discountTotal)}</td>
            <td style="white-space:nowrap">${b.unused ? `<button class="of-btn sm" data-print="${b.id}"><i class="fas fa-print"></i> طباعة</button>` : ''}<button class="of-btn sec sm" data-codes="${b.id}">الأكواد</button>${b.status === 'active' ? `<button class="of-btn red sm" data-cstop="${b.id}">إيقاف</button>` : ''}</td></tr>`).join('')
            || '<tr><td colspan="9" class="of-empty">مفيش كوبونات لسه. اعمل أول دفعة من الناحية التانية.</td></tr>';
    }
    async function loadBatches() { batches = (await api('/api/coupons')).batches; drawBatches(); }
    async function printBatch(id) {
        const d = await api(`/api/coupons/${id}/codes`), free = d.codes.filter(c => !c.used_at).map(c => c.code);
        if (!free.length) return Swal.fire('مفيش كوبونات متاحة للطباعة', '', 'info');
        const opt = (v, t, cur) => `<option value="${esc(v)}" ${v === cur ? 'selected' : ''}>${esc(t)}</option>`, paper0 = store('ns.couponPaper') || '80mm', pr0 = store('ns.couponPrinter') || '';
        const r = await Swal.fire({ title: `طباعة كوبونات: ${esc(d.batch.name)}`, confirmButtonText: '<i class="fas fa-print"></i> طباعة', confirmButtonColor: '#119744', showCancelButton: true, cancelButtonText: 'رجوع', focusConfirm: true,
            html: `<div style="display:grid;gap:10px;text-align:right;font-weight:700;font-size:14px">
                <label>الورق<select id="pPaper" class="form-select mt-1">${[['80mm', 'رول 80 مم (كل كوبون قصّة)'], ['58mm', 'رول 58 مم'], ['a4', 'شيت A4 — 10 كروت'], ['a5', 'شيت A5 — 8 كروت']].map(([v, t]) => opt(v, t, paper0)).join('')}</select></label>
                <label>الطابعة<select id="pPrinter" class="form-select mt-1">${opt('', 'الافتراضية (الرول على طابعة الفواتير)', pr0)}${printers.map(p => opt(p, p, pr0)).join('')}</select></label>
                <label>عدد الكوبونات (من <span class="num">${free.length}</span> متاح)<input id="pCount" class="form-control num mt-1" inputmode="numeric" value="${free.length}"></label></div>`,
            preConfirm: () => ({ paper: document.getElementById('pPaper').value, printer: document.getElementById('pPrinter').value, count: Math.max(1, Math.min(free.length, Math.round(num(document.getElementById('pCount').value)) || free.length)) }) });
        if (!r.isConfirmed) return;
        store('ns.couponPaper', r.value.paper); store('ns.couponPrinter', r.value.printer);
        Swal.fire({ toast: true, position: 'top-start', icon: 'info', title: `بيطبع ${r.value.count} كوبون...`, timer: 2000, showConfirmButton: false });
        NSCoupons.print(d.batch, free.slice(0, r.value.count), r.value.paper, r.value.printer).catch(e => Swal.fire('تعذرت الطباعة', e.message || '', 'error'));
    }
    async function showCodes(id) {
        const d = await api(`/api/coupons/${id}/codes`), dead = batches.find(b => b.id === id)?.status !== 'active';
        Swal.fire({ title: esc(d.batch.name), width: 720, confirmButtonText: 'إغلاق', confirmButtonColor: '#17283d',
            html: `<div style="max-height:60vh;overflow:auto"><table class="of-table"><thead><tr><th>#</th><th>الكود</th><th>الحالة</th></tr></thead><tbody>${d.codes.map((c, i) => `<tr><td class="num">${i + 1}</td><td class="num fw-bold">${NSCoupons.group(c.code)}</td>
                <td>${c.used_at ? `<span class="cp-k g">اتستخدم</span> فاتورة <span class="num">#${esc(c.order_no || '')}</span> · خصم <span class="num">${money(c.discount)}</span> · ${esc(c.used_by || '')}` : dead ? '<span class="cp-k m">انتهى</span>' : 'متاح'}</td></tr>`).join('')}</tbody></table></div>` });
    }
    $('cSave').onclick = async () => {
        const f = cForm();
        if (!f.name || !f.expiresAt || f.qty < 1 || (f.type !== 'open' && !(f.value > 0))) return Swal.fire('ناقص بيانات', 'اكتب اسم الدفعة وقيمة الخصم وتاريخ الانتهاء والعدد.', 'warning');
        $('cSave').disabled = true;
        try {
            const d = await api('/api/coupons/save', { name: f.name, type: f.type, value: f.value, max_discount: f.maxDiscount, min_total: f.minTotal, expires_at: f.expiresAt, qty: f.qty });
            $('cName').value = ''; await loadBatches(); printBatch(d.id);
        } catch (e) { Swal.fire('تعذر الحفظ', e.message, 'error'); } finally { $('cSave').disabled = false; }
    };
    $('cRows').addEventListener('click', async e => {
        const b = e.target.closest('button'); if (!b) return;
        if (b.dataset.print) printBatch(+b.dataset.print).catch(x => Swal.fire('خطأ', x.message, 'error'));
        else if (b.dataset.codes) showCodes(+b.dataset.codes).catch(x => Swal.fire('خطأ', x.message, 'error'));
        else if (b.dataset.cstop && (await Swal.fire({ title: 'إيقاف الكوبونات؟', text: 'أي كوبون من الدفعة دي لسه ما اتستخدمش هيترفض في البيع.', icon: 'warning', showCancelButton: true, confirmButtonText: 'إيقاف', cancelButtonText: 'رجوع', confirmButtonColor: '#dc2626' })).isConfirmed) {
            await api(`/api/coupons/${b.dataset.cstop}/stop`, {}); loadBatches();
        }
    });
    document.querySelectorAll('#cpPage input').forEach(i => i.addEventListener('input', drawCForm));
    $('ofTabs').addEventListener('click', e => {
        const t = e.target.closest('[data-tab]')?.dataset.tab; if (!t) return;
        document.querySelectorAll('#ofTabs button').forEach(b => b.classList.toggle('on', b.dataset.tab === t));
        $('ofPage').classList.toggle('d-none', t !== 'offers'); $('cpPage').classList.toggle('d-none', t !== 'coupons');
        history.replaceState(null, '', t === 'coupons' ? '#coupons' : location.pathname);
        if (t === 'coupons' && !cpLoaded) { cpLoaded = true; $('cExp').value = isoDay(today, 30); drawCForm(); loadBatches().catch(x => Swal.fire('خطأ', x.message, 'error')); }
    });
    window.NextStorePrinter.getPrinters().then(l => { printers = l || []; }).catch(() => {});
    if (location.hash === '#coupons') document.querySelector('[data-tab="coupons"]').click();

    fetch('/api/inventory/pos-items', { headers: { Accept: 'application/json' } }).then(r => r.json()).then(d => { catalog = Array.isArray(d) ? d : []; });
    setForm(null);
    load().catch(e => Swal.fire('خطأ', e.message, 'error'));
})();
</script>
<script src="/js/nextstore-nav.js"></script><script src="/js/nextstore-alerts.js"></script>
</body></html>
