@extends('layouts.master')
@section('title', 'الطيارين | NextStore')
@section('content')
<style>
    .workspace:has(.rd-page) { display: flex; min-height: 0; padding: 10px 12px; overflow: hidden; }
    .rd-page { --b: #cbd5e1; --mut: #64748b; --nv: #17283d; --gr: #119744; width: 100%; height: 100%; display: grid; grid-template-columns: 420px 1fr; gap: 10px; min-height: 0; }
    .rd-card { background: #fff; border: 1px solid var(--b); border-radius: 8px; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    .rd-head { background: var(--nv); color: #fff; padding: 9px 12px; font-weight: 800; display: flex; align-items: center; gap: 8px; }
    .rd-head .ms-auto { font-size: 13px; font-weight: 700; color: #cbd5e1; }
    .rd-form { padding: 10px 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 8px; border-bottom: 1px solid var(--b); background: #f8fafc; }
    .rd-form label { font-size: 12px; font-weight: 700; color: var(--mut); display: flex; flex-direction: column; gap: 3px; }
    .rd-form input { height: 36px; border: 1px solid var(--b); border-radius: 6px; padding: 0 9px; font-weight: 700; }
    .rd-form .full { grid-column: 1 / -1; }
    .rd-btn { height: 36px; border: 0; border-radius: 6px; padding: 0 14px; font-weight: 800; background: var(--gr); color: #fff; }
    .rd-btn.sec { background: #e2e8f0; color: #334155; }
    .rd-scroll { overflow: auto; flex: 1; min-height: 0; }
    .rd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .rd-table th { position: sticky; top: 0; background: #e9edf2; color: #334155; font-weight: 800; padding: 7px 8px; border-bottom: 1px solid var(--b); text-align: right; white-space: nowrap; }
    .rd-table td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; font-weight: 600; vertical-align: top; }
    .rd-table tr.rider { cursor: pointer; }
    .rd-table tr.rider:hover td { background: #f1f5f9; }
    .rd-table tr.rider.active td { background: #dcfce7; }
    .rd-table tr.off td { color: #94a3b8; }
    .num { font-family: Arial, sans-serif; direction: ltr; unicode-bidi: isolate; font-variant-numeric: tabular-nums; }
    .rd-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; padding: 10px 12px; border-bottom: 1px solid var(--b); }
    .rd-stat { border: 1px solid var(--b); border-radius: 6px; padding: 6px 10px; }
    .rd-stat span { display: block; font-size: 12px; color: var(--mut); font-weight: 700; }
    .rd-stat b { font-size: 18px; }
    .rd-orders { margin: 4px 0 0; padding: 0; list-style: none; font-size: 12px; color: #475569; }
    .rd-orders li { display: flex; gap: 8px; border-top: 1px dashed #e2e8f0; padding: 3px 0; }
    .rd-orders li.hit { background: #f0fdf4; color: #0f172a; font-weight: 500; } .rd-x { cursor: pointer; } .rd-x.open i { transform: rotate(180deg); } .rd-xd td { background: #f8fafc; } .rd-trip { margin-top: 8px; font-size: 13px; } .rd-trip:first-child { margin-top: 0; }
    .rd-empty { padding: 30px; text-align: center; color: var(--mut); font-weight: 700; }
    .rd-link { border: 0; background: none; color: #0369a1; font-weight: 800; padding: 0; }
    .rd-day { display: flex; align-items: center; gap: 6px; padding: 8px 12px; border-bottom: 1px solid var(--b); background: #f8fafc; flex-wrap: wrap; font-weight: 700; font-size: 13px; color: var(--mut); }
    .rd-day select, .rd-day input[data-nsdp], .rd-day input[type=date] { height: 32px; border: 1px solid var(--b); border-radius: 6px; padding: 0 8px; font-weight: 700; background: #fff; color: #17283d; }
    .rd-day input[data-nsdp], .rd-day input[type=date] { width: 118px; }
    .rd-arrow { width: 32px; height: 32px; border: 1px solid var(--b); border-radius: 6px; background: #fff; color: var(--nv); }
    #rdSum th:not(:first-child), #rdSum td:not(:first-child) { text-align: center; }
    .rd-tabs { display: flex; border-bottom: 1px solid var(--b); }
    .rd-tabs button { flex: 1; height: 36px; border: 0; background: #fff; font-weight: 800; color: var(--mut); border-bottom: 2px solid transparent; }
    .rd-tabs button.on { color: var(--nv); border-color: var(--gr); background: #f8fafc; }
    .rd-table tfoot td { position: sticky; bottom: 0; background: #e9edf2; font-weight: 800; border-top: 1px solid var(--b); }
    .rd-more { padding: 6px 12px; background: #fef9c3; font-weight: 700; font-size: 13px; color: #713f12; }
</style>

<div class="rd-page">
    <section class="rd-card">
        <div class="rd-head"><i class="fas fa-motorcycle"></i> الطيارين <span class="ms-auto" id="rdCount"></span></div>
        <form class="rd-form" id="rdForm" autocomplete="off">
            <input type="hidden" name="id">
            <label>الاسم<input name="name" required maxlength="120"></label>
            <label>رقم التليفون<input name="phone" class="num" maxlength="30"></label>
            <label>الرقم القومي<input name="national_id" class="num" maxlength="20"></label>
            <label>العمولة المعتادة للطلب<input name="default_commission" class="num" inputmode="decimal" placeholder="0"></label>
            <label class="full">ملاحظات<input name="notes" maxlength="500"></label>
            <div class="full d-flex gap-2 align-items-center">
                <button class="rd-btn" type="submit"><i class="fas fa-floppy-disk"></i> <span id="rdSaveText">إضافة طيار</span></button>
                <button class="rd-btn sec d-none" type="button" id="rdCancel">إلغاء التعديل</button>
                <label class="ms-auto flex-row align-items-center gap-1"><input type="checkbox" name="is_active" checked style="height:auto"> نشط</label>
            </div>
        </form>
        <div class="rd-scroll">
            <table class="rd-table">
                <thead><tr><th>الطيار</th><th>التليفون</th><th>تسليمات</th><th>طلبات</th><th>عمولات</th><th></th></tr></thead>
                <tbody id="rdRiders"></tbody>
            </table>
        </div>
    </section>

    <section class="rd-card">
        <div class="rd-head"><i class="fas fa-route"></i> <span id="rdRunsTitle">سجل التسليمات</span>
            <button class="rd-btn ms-auto" style="height:30px" type="button" onclick="NextStoreDispatch.open()"><i class="fas fa-motorcycle"></i> تسليم طلبات لطيار</button>
            <button class="rd-btn sec" style="height:30px" id="rdPrint" type="button"><i class="fas fa-print"></i> طباعة تقرير</button>
            <button class="rd-btn sec" style="height:30px" id="rdExcel" type="button"><i class="fas fa-file-excel"></i> Excel</button></div>
        <div class="rd-day">
            <select id="rdRider" title="الطيار"></select>
            <select id="rdPeriod" title="الفترة">
                <option value="day">يوم</option><option value="shift">الوردية المفتوحة</option><option value="week">آخر 7 أيام</option>
                <option value="month">الشهر ده</option><option value="range">فترة من / إلى</option><option value="all">كل الأيام</option>
            </select>
            <button type="button" class="rd-arrow" data-day="-1" title="اللي فات"><i class="fas fa-chevron-right"></i></button>
            <input type="date" id="rdFrom" class="num"><span data-to>إلى</span><span data-to><input type="date" id="rdTo" class="num"></span>
            <button type="button" class="rd-arrow" data-day="1" title="اللي بعده"><i class="fas fa-chevron-left"></i></button>
            <button type="button" class="rd-btn sec" id="rdToday" style="height:32px">النهارده</button>
            <input type="search" id="rdOrder" class="num" placeholder="بحث برقم الطلب" style="width:150px" autocomplete="off">
        </div>
        <div class="rd-stats">
            <div class="rd-stat"><span>عدد الطلبات</span><b class="num" id="stOrders">0</b></div>
            <div class="rd-stat"><span>إجمالي التحصيل</span><b class="num" id="stCollect">0</b></div>
            <div class="rd-stat"><span>العمولات (مصروف)</span><b class="num text-danger" id="stComm">0</b></div>
            <div class="rd-stat"><span>الصافي للمحل</span><b class="num text-success" id="stNet">0</b></div>
        </div>
        <div class="rd-tabs"><button type="button" class="on" data-tab="sum">الملخص</button><button type="button" data-tab="runs">التسليمات بالطلبات</button></div>
        <div class="rd-more d-none" id="rdMore">معروض آخر 500 تسليم بس (الملخص والأرقام فوق لكل الفترة).</div>
        <div class="rd-scroll" data-pane="sum"><table class="rd-table" id="rdSum"></table></div>
        <div class="rd-scroll d-none" data-pane="runs">
            <table class="rd-table">
                <thead><tr><th>الطلعة</th><th>التاريخ</th><th>الطيار</th><th>الطلبات</th><th>التحصيل</th><th>العمولة</th><th>الصافي</th><th>بواسطة</th><th></th></tr></thead>
                <tbody id="rdRuns"></tbody>
            </table>
        </div>
    </section>
</div>

<script src="/js/nextstore-excel.js"></script>
<script>
(() => {
    const $ = id => document.getElementById(id);
    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = v => Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
    const digits = v => String(v || '').replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const api = (url, body) => fetch(url, body ? { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(body) } : { headers: { Accept: 'application/json' } })
        .then(async r => { const d = await r.json().catch(() => ({})); if (!r.ok) throw new Error(d.message || 'حصل خطأ'); return d; });
    const form = $('rdForm');
    let riders = [], selected = null, lastRuns = [], data = { summary: [], days: [], more: false }, tab = 'sum', seq = 0;

    function renderRiders() {
        $('rdCount').textContent = `${riders.filter(r => r.isActive).length} نشط`;
        $('rdRiders').innerHTML = riders.map(r => `<tr class="rider ${r.isActive ? '' : 'off'} ${selected === r.id ? 'active' : ''}" data-id="${r.id}">
            <td><b>${esc(r.name)}</b>${r.nationalId ? `<div class="num small text-muted">${esc(r.nationalId)}</div>` : ''}</td>
            <td class="num">${esc(r.phone || '—')}</td><td class="num">${r.runs}</td><td class="num">${r.orders}</td><td class="num">${money(r.commission)}</td>
            <td><button class="rd-link" data-edit="${r.id}" type="button">تعديل</button></td></tr>`).join('') || '<tr><td colspan="6" class="rd-empty">لسه مفيش طيارين، ضيف أول واحد من فوق.</td></tr>';
    }

    const KEYS = ['runs', 'orders', 'total', 'collect', 'commission', 'net'];
    const total = (rows, k) => rows.reduce((s, x) => s + Number(x[k] || 0), 0);
    // صفوف الملخص: كل الطيارين = سطر لكل طيار، طيار واحد = سطر لكل يوم (أو لكل تسليم لو يوم واحد)
    function sumRows() {
        if (!selected) return data.summary.map(x => ({ ...x, label: x.name, id: x.riderId }));
        if (data.days.length > 1) return data.days.map(x => ({ ...x, label: x.day.replaceAll('-', '/') }));
        return [...lastRuns].reverse().map(x => ({ label: `طلعة ${x.trip} · ${String(x.createdAt).slice(11, 16)}`, run: x, runs: 1, orders: x.ordersCount, total: x.ordersTotal, collect: x.collectTotal, commission: x.commission, net: x.net }));
    }
    const hit = () => digits($('rdOrder').value).replace(/\D/g, '').replace(/^99(\d{8})$/, (m, n) => String(+n));
    const ul = x => `<ul class="rd-orders">${x.orders.map(o => `<li class="${hit() && String(o.orderNo) === hit() ? 'hit' : ''}"><span class="num">#${esc(o.orderNo)}</span><span>${esc(o.customerName)}</span><span class="text-muted">${esc(o.customerAddress || '')}</span><span class="num ms-auto">${money(o.amount)}</span>${o.commission ? `<span class="num text-danger">-${money(o.commission)}</span>` : ''}</li>`).join('')}</ul>`;
    /* تفاصيل سطر الملخص: يوم ← طلعاته بطلباتها، طلعة ← طلباتها */
    const detail = x => x.run ? ul(x.run) : lastRuns.filter(r => String(r.createdAt).startsWith(x.day)).reverse()
        .map(r => `<div class="rd-trip"><b>طلعة ${r.trip}</b> <span class="num">${String(r.createdAt).slice(11, 16)}</span> · ${r.ordersCount} طلب · <span class="num">${money(r.ordersTotal)}</span></div>${ul(r)}`).join('') || '<div class="text-muted">التفاصيل مش معروضة (الفترة فيها أكتر من 500 تسليم)</div>';
    function renderSum() {
        const rows = sumRows(), cells = x => `${KEYS.slice(0, 5).map(k => `<td class="num ${k === 'commission' ? 'text-danger' : ''}">${money(x[k])}</td>`).join('')}<td class="num text-success fw-bold">${money(x.net)}</td>`;
        $('rdSum').innerHTML = `<thead><tr><th>${!selected ? 'الطيار' : data.days.length > 1 ? 'اليوم' : 'التسليم'}</th><th>تسليمات</th><th>طلبات</th><th>الفواتير</th><th>التحصيل</th><th>العمولة</th><th>الصافي</th></tr></thead>
            <tbody>${rows.map((x, i) => x.id ? `<tr class="rider" data-id="${x.id}" title="عرض الطيار ده بس"><td><b>${esc(x.label)}</b></td>${cells(x)}</tr>`
                : `<tr class="rd-x" data-x="${i}" title="اضغط تشوف ${x.run ? 'الطلبات' : 'الطلعات'}"><td><b>${esc(x.label)}</b> <i class="fas fa-chevron-down small text-muted"></i></td>${cells(x)}</tr><tr class="rd-xd d-none"><td colspan="7">${detail(x)}</td></tr>`).join('') || '<tr><td colspan="7" class="rd-empty">مفيش تسليمات في الفترة دي.</td></tr>'}</tbody>
            ${rows.length > 1 ? `<tfoot><tr><td>الإجمالي</td>${cells(Object.fromEntries(KEYS.map(k => [k, total(data.summary, k)])))}</tr></tfoot>` : ''}`;
    }
    const period = () => ({ shift: 'الوردية المفتوحة', all: 'كل الأيام' })[$('rdPeriod').value] || ($('rdFrom').value === $('rdTo').value ? $('rdFrom').value : `${$('rdFrom').value} إلى ${$('rdTo').value}`).replaceAll('-', '/');
    const riderName = () => riders.find(x => x.id === selected)?.name || 'كل الطيارين';

    async function loadRuns() {
        const p = $('rdPeriod').value, fixed = p === 'shift' || p === 'all';
        if (p === 'day') $('rdTo').value = $('rdFrom').value;
        if (!fixed && $('rdFrom').value > $('rdTo').value) $('rdTo').value = $('rdFrom').value;
        $('rdFrom').disabled = $('rdTo').disabled = fixed;
        document.querySelectorAll('[data-day]').forEach(b => b.disabled = fixed);
        document.querySelectorAll('[data-to]').forEach(b => b.classList.toggle('d-none', p === 'day' || fixed));
        $('rdRider').value = selected || '';
        $('rdRunsTitle').textContent = riderName();
        const q = new URLSearchParams(p === 'shift' ? { shift: 'open' } : p === 'all' ? {} : { from: $('rdFrom').value, to: $('rdTo').value });
        if (selected) q.set('rider_id', selected);
        if (hit()) q.set('order', hit());
        const n = ++seq, d = await api('/api/pos/dispatch/runs?' + q);
        if (n !== seq) return; // فلتر أحدث اتغيّر في الأثناء
        data = d; const runs = lastRuns = d.runs;
        $('stOrders').textContent = money(total(d.summary, 'orders')); $('stCollect').textContent = money(total(d.summary, 'collect'));
        $('stComm').textContent = money(total(d.summary, 'commission')); $('stNet').textContent = money(total(d.summary, 'net'));
        $('rdMore').classList.toggle('d-none', !d.more || tab !== 'runs');
        renderSum();
        $('rdRuns').innerHTML = runs.map(x => `<tr><td><b>طلعة ${x.trip}</b><div class="num small text-muted">#${x.runNo}</div></td><td class="num">${esc(String(x.createdAt).slice(0, 16))}</td>
            <td><b>${esc(x.riderName)}</b><div class="num small text-muted">${esc(x.riderPhone || '')}</div></td>
            <td>${x.ordersCount} طلب${ul(x)}</td>
            <td class="num">${money(x.collectTotal)}</td><td class="num text-danger">${money(x.commission)}</td><td class="num text-success fw-bold">${money(x.net)}</td><td>${esc(x.createdBy || '')}</td><td><button class="rd-link" data-print="${x.id}" type="button"><i class="fas fa-print"></i> طباعة</button></td></tr>`).join('')
            || '<tr><td colspan="9" class="rd-empty">مفيش تسليمات لسه.</td></tr>';
    }

    async function loadRiders() { riders = (await api('/api/pos/riders')).riders; renderRiders();
        $('rdRider').innerHTML = '<option value="">كل الطيارين</option>' + riders.map(r => `<option value="${r.id}">${esc(r.name)}</option>`).join(''); $('rdRider').value = selected || ''; }

    function fill(r) {
        form.id.value = r?.id || ''; form.name.value = r?.name || ''; form.phone.value = r?.phone || ''; form.national_id.value = r?.nationalId || '';
        form.default_commission.value = r?.defaultCommission || ''; form.notes.value = r?.notes || ''; form.is_active.checked = r ? r.isActive : true;
        $('rdSaveText').textContent = r ? 'حفظ التعديل' : 'إضافة طيار'; $('rdCancel').classList.toggle('d-none', !r);
        form.name.focus();
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        try {
            await api('/api/pos/riders/save', { id: form.id.value || null, name: form.name.value, phone: digits(form.phone.value), national_id: digits(form.national_id.value),
                default_commission: Number(digits(form.default_commission.value)) || 0, notes: form.notes.value, is_active: form.is_active.checked });
            Swal.fire({ toast: true, position: 'top-start', icon: 'success', title: 'تم حفظ الطيار', timer: 1600, showConfirmButton: false });
            fill(null); await loadRiders();
        } catch (err) { Swal.fire('تعذر الحفظ', err.message, 'error'); }
    });
    $('rdCancel').onclick = () => fill(null);
    const load = () => loadRuns().catch(err => Swal.fire('خطأ', err.message, 'error'));
    const pick = id => { selected = id; renderRiders(); load(); };
    $('rdRider').onchange = e => pick(Number(e.target.value) || null);
    $('rdSum').addEventListener('click', e => { const row = e.target.closest('[data-id]'); if (row) return pick(Number(row.dataset.id));
        const x = e.target.closest('[data-x]'); if (x) { x.classList.toggle('open'); x.nextElementSibling.classList.toggle('d-none'); } });
    let oT = 0; $('rdOrder').addEventListener('input', () => { clearTimeout(oT); oT = setTimeout(() => { if (hit()) document.querySelector('[data-tab="runs"]').click(); load(); }, 350); });
    document.querySelectorAll('[data-tab]').forEach(b => b.onclick = () => {
        tab = b.dataset.tab;
        document.querySelectorAll('[data-tab]').forEach(x => x.classList.toggle('on', x === b));
        document.querySelectorAll('[data-pane]').forEach(x => x.classList.toggle('d-none', x.dataset.pane !== tab));
        $('rdMore').classList.toggle('d-none', !data.more || tab !== 'runs');
    });
    $('rdRiders').addEventListener('click', e => {
        const edit = e.target.closest('[data-edit]');
        if (edit) return fill(riders.find(r => r.id === Number(edit.dataset.edit)));
        const row = e.target.closest('tr.rider');
        if (row) pick(Number(row.dataset.id) === selected ? null : Number(row.dataset.id));
    });

    // تقرير مطبوع موفّر للورق: ملخص (سطر لكل طيار/يوم) أو تفصيلي (سطر لكل طلب)
    const summaryReport = () => ({ title: `تقرير ${selected ? 'الطيار ' : ''}${riderName()}`, period: period(),
        cols: [{ t: !selected ? 'الطيار' : data.days.length > 1 ? 'اليوم' : 'التسليم' }, { t: 'تسليمات', min: 2 }, { t: 'طلبات' }, { t: 'الفواتير', min: 2 }, { t: 'تحصيل', min: 1 }, { t: 'عمولة' }, { t: 'الصافي' }],
        rows: sumRows().map(x => [x.label, ...KEYS.map(k => Number(x[k]))]), total: ['الإجمالي', ...KEYS.map(k => total(data.summary, k))] });
    function detailReport() {
        const byDay = selected && data.days.length > 1, groups = new Map();
        [...lastRuns].reverse().forEach(x => { const k = byDay ? String(x.createdAt).slice(0, 10).replaceAll('-', '/') : x.riderName; groups.set(k, [...(groups.get(k) || []), x]); });
        const line = o => [o.customerName || '', o.customerAddress || '', '#' + o.orderNo, Number(o.amount), Number(o.collect ?? o.amount), Number(o.commission) || 0];
        return { title: `تقرير ${selected ? 'الطيار ' : ''}${riderName()}`, period: `${period()} · تفصيلي`,
            cols: [{ t: 'العميل' }, { t: 'العنوان', min: 2 }, { t: 'طلب' }, { t: 'الفاتورة', min: 2 }, { t: 'تحصيل' }, { t: 'عمولة' }],
            rows: [...groups].flatMap(([k, xs]) => [...(groups.size > 1 ? [{ group: `${k}: ${total(xs, 'ordersCount')} طلب · عمولة ${money(total(xs, 'commission'))} · صافي ${money(total(xs, 'net'))}` }] : []), ...xs.flatMap(x => x.orders.map(line))]),
            total: ['الإجمالي', '', total(data.summary, 'orders'), total(data.summary, 'total'), total(data.summary, 'collect'), total(data.summary, 'commission')] };
    }
    $('rdPrint').onclick = async () => {
        if (!data.summary.length) return Swal.fire('مفيش تسليمات', 'مفيش تسليمات في الفترة دي.', 'info');
        const ask = await Swal.fire({ title: `${riderName()} · ${period()}`, html: `ملخص: <b>${sumRows().length}</b> سطر${data.more ? '<br>التفصيلي محتاج فترة أقصر (أكتر من 500 تسليم)' : ` &nbsp;|&nbsp; تفصيلي: <b>${total(data.summary, 'orders')}</b> سطر`}`,
            showDenyButton: !data.more, showCancelButton: true, confirmButtonText: 'طباعة ملخص', denyButtonText: 'طباعة تفصيلي', cancelButtonText: 'إلغاء', confirmButtonColor: '#119744', denyButtonColor: '#17283d' });
        if (ask.isConfirmed || ask.isDenied) NextStoreDispatch.printReport(ask.isConfirmed ? summaryReport() : detailReport());
    };
    $('rdExcel').onclick = () => {
        if (!data.summary.length) return Swal.fire('مفيش تسليمات', 'مفيش حاجة للتصدير في الفترة دي.', 'info');
        if (tab === 'runs' && data.more) return Swal.fire('الفترة كبيرة', 'اختار فترة أقصر للتصدير التفصيلي، أو صدّر من تبويب الملخص.', 'info');
        const rep = summaryReport(), rows = lastRuns.flatMap(x => x.orders.map(o => [x.runNo, String(x.createdAt).slice(0, 16), x.riderName, o.orderNo, o.customerName, o.customerAddress || '', Number(o.amount) || 0, Number(o.collect ?? o.amount) || 0, Number(o.commission) || 0]));
        const sum = i => rows.reduce((s, r) => s + r[i], 0);
        rows.push(['', '', 'الإجمالي', '', '', '', sum(6), sum(7), sum(8)]);
        NSExcel.save('الطيارين ' + `${riderName()} ${period()}`.replace(/[\\/:*?"<>|]/g, '-'), ...(tab === 'sum' ? [rep.cols.map(c => c.t), [...rep.rows, rep.total]]
            : [['التسليم', 'الوقت', 'الطيار', 'رقم الطلب', 'العميل', 'العنوان', 'الفاتورة', 'التحصيل', 'العمولة'], rows])).catch(err => Swal.fire('خطأ', err.message, 'error'));
    };
    $('rdRuns').addEventListener('click', e => { const b = e.target.closest('[data-print]'); if (b) NextStoreDispatch.printRun(lastRuns.find(r => r.id === Number(b.dataset.print))); });
    document.addEventListener('ns:dispatched', () => loadRiders().then(loadRuns));
    // التاريخ: السهم اليمين = اللي فات (يوم/أسبوع/شهر حسب الفترة)، والشمال = اللي بعده
    const today = () => new Date().toLocaleDateString('en-CA', { timeZone: 'Africa/Cairo' });
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const add = (v, n) => { const d = new Date(v + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); };
    const setRange = (a, b) => { $('rdFrom').value = a; $('rdTo').value = b; load(); };
    const month = (v, n) => { const d = new Date(v + 'T12:00:00'); return [iso(new Date(d.getFullYear(), d.getMonth() + n, 1, 12)), iso(new Date(d.getFullYear(), d.getMonth() + n + 1, 0, 12))]; };
    document.querySelectorAll('[data-day]').forEach(b => b.onclick = () => {
        const n = Number(b.dataset.day), [a, z] = [$('rdFrom').value, $('rdTo').value];
        if ($('rdPeriod').value === 'month') return setRange(...month(a, n));
        const len = Math.round((new Date(z) - new Date(a)) / 864e5) + 1;
        setRange(add(a, n * len), add(z, n * len));
    });
    $('rdPeriod').onchange = e => { const t = today(), p = e.target.value;
        p === 'week' ? setRange(add(t, -6), t) : p === 'month' ? setRange(...month(t, 0)) : p === 'day' ? setRange(t, t) : load(); };
    $('rdToday').onclick = () => { $('rdPeriod').value = 'day'; setRange(today(), today()); };
    // تعديل تاريخ بإيدك وانت على أسبوع/شهر = فترة حرة
    $('rdFrom').onchange = $('rdTo').onchange = () => { if (['week', 'month'].includes($('rdPeriod').value)) $('rdPeriod').value = 'range'; load(); };
    $('rdFrom').value = $('rdTo').value = today();
    loadRiders().then(loadRuns).catch(err => Swal.fire('خطأ', err.message, 'error'));
})();
</script>
@endsection
